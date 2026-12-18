<?php

namespace App\Support;

use App\Models\MatchGame;
use App\Models\MatchSummary;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MatchSummaryService
{
    public function __construct(
        private MatchSummarySnapshotBuilder $snapshotBuilder,
        private MatchEventService $eventService,
    ) {}

    /**
     * Create or update a draft Match Summary snapshot without altering any finalized version.
     */
    public function refreshDraft(MatchGame $match): MatchSummary
    {
        return DB::transaction(function () use ($match): MatchSummary {
            $locked = MatchGame::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $snapshot = $this->snapshotBuilder->build($locked);

            $latest = MatchSummary::where('match_id', $locked->id)
                ->orderByDesc('version')
                ->lockForUpdate()
                ->first();

            if ($latest !== null && $latest->status === 'draft') {
                $latest->update(['snapshot' => $snapshot]);

                return $latest->fresh();
            }

            return MatchSummary::create([
                'match_id' => $locked->id,
                'version' => ($latest?->version ?? 0) + 1,
                'status' => 'draft',
                'snapshot' => $snapshot,
            ]);
        });
    }

    /**
     * Finalize the Match Summary for a finished match, locking an immutable snapshot version.
     */
    public function finalize(MatchGame $match, int $actorId): MatchSummary
    {
        return DB::transaction(function () use ($match, $actorId): MatchSummary {
            $locked = MatchGame::with('competition')->whereKey($match->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'finished' && ! $locked->is_result_confirmed) {
                throw ValidationException::withMessages(['summary' => 'Match Summary hanya dapat difinalkan setelah pertandingan selesai.']);
            }

            $existingFinal = MatchSummary::where('match_id', $locked->id)
                ->where('status', 'final')
                ->exists();

            if ($existingFinal) {
                throw ValidationException::withMessages(['summary' => 'Match Summary sudah final; gunakan prosedur revisi dengan alasan.']);
            }

            $this->assertScoreMatchesGoalEvents($locked);

            $snapshot = $this->snapshotBuilder->build($locked);

            $latestDraft = MatchSummary::where('match_id', $locked->id)
                ->where('status', 'draft')
                ->orderByDesc('version')
                ->lockForUpdate()
                ->first();

            if ($latestDraft !== null) {
                $latestDraft->forceFill([
                    'status' => 'final',
                    'snapshot' => $snapshot,
                    'finalized_by' => $actorId,
                    'finalized_at' => now(),
                ])->save();
                $summary = $latestDraft->fresh();
            } else {
                $nextVersion = ((int) MatchSummary::where('match_id', $locked->id)->max('version')) + 1;
                $summary = MatchSummary::create([
                    'match_id' => $locked->id,
                    'version' => $nextVersion,
                    'status' => 'final',
                    'snapshot' => $snapshot,
                    'finalized_by' => $actorId,
                    'finalized_at' => now(),
                ]);
            }

            DB::table('activity_logs')->insert([
                'actor_user_id' => $actorId,
                'event_id' => $locked->competition->event_id,
                'action' => 'match.summary.finalized',
                'subject_type' => 'match_summary',
                'subject_id' => $summary->id,
                'before_data' => null,
                'after_data' => json_encode([
                    'match_id' => $locked->id,
                    'version' => $summary->version,
                    'home_score' => $locked->home_score,
                    'away_score' => $locked->away_score,
                ], JSON_THROW_ON_ERROR),
                'ip_address' => null,
                'user_agent' => null,
                'occurred_at' => now(),
            ]);

            return $summary;
        });
    }

    /**
     * Create a new immutable final version after a match summary was already finalized.
     */
    public function revise(MatchGame $match, string $reason, int $actorId): MatchSummary
    {
        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 5 || mb_strlen($cleanReason) > 2000) {
            throw ValidationException::withMessages(['reason' => 'Alasan revisi Match Summary wajib diisi minimal 5 karakter.']);
        }

        return DB::transaction(function () use ($match, $cleanReason, $actorId): MatchSummary {
            $locked = MatchGame::with('competition')->whereKey($match->id)->lockForUpdate()->firstOrFail();

            $previousFinal = MatchSummary::where('match_id', $locked->id)
                ->where('status', 'final')
                ->orderByDesc('version')
                ->lockForUpdate()
                ->first();

            if ($previousFinal === null) {
                throw ValidationException::withMessages(['summary' => 'Belum ada Match Summary final untuk direvisi.']);
            }

            $this->assertScoreMatchesGoalEvents($locked);

            $snapshot = $this->snapshotBuilder->build($locked);
            $snapshot['revision_reason'] = $cleanReason;

            $nextVersion = ((int) MatchSummary::where('match_id', $locked->id)->max('version')) + 1;

            $revised = MatchSummary::create([
                'match_id' => $locked->id,
                'version' => $nextVersion,
                'status' => 'final',
                'snapshot' => $snapshot,
                'finalized_by' => $actorId,
                'finalized_at' => now(),
            ]);

            DB::table('activity_logs')->insert([
                'actor_user_id' => $actorId,
                'event_id' => $locked->competition->event_id,
                'action' => 'match.summary.revised',
                'subject_type' => 'match_summary',
                'subject_id' => $revised->id,
                'before_data' => json_encode([
                    'version' => $previousFinal->version,
                    'summary_id' => $previousFinal->id,
                ], JSON_THROW_ON_ERROR),
                'after_data' => json_encode([
                    'version' => $revised->version,
                    'summary_id' => $revised->id,
                    'reason' => $cleanReason,
                    'home_score' => $locked->home_score,
                    'away_score' => $locked->away_score,
                ], JSON_THROW_ON_ERROR),
                'ip_address' => null,
                'user_agent' => null,
                'occurred_at' => now(),
            ]);

            return $revised;
        });
    }

    private function assertScoreMatchesGoalEvents(MatchGame $match): void
    {
        if ($match->home_score === null || $match->away_score === null) {
            throw ValidationException::withMessages([
                'score' => 'Skor pertandingan belum ditetapkan sebelum finalisasi Match Summary.',
            ]);
        }

        $totals = $this->eventService->goalTotals($match);

        if ((int) $match->home_score !== $totals['home'] || (int) $match->away_score !== $totals['away']) {
            throw ValidationException::withMessages([
                'score' => "Skor pertandingan ({$match->home_score}-{$match->away_score}) tidak cocok dengan total gol sah ({$totals['home']}-{$totals['away']}).",
            ]);
        }
    }
}
