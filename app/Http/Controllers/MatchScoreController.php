<?php

namespace App\Http\Controllers;

use App\Models\CompetitionRoster;
use App\Models\MatchEvent;
use App\Models\MatchGame;
use App\Models\MatchSet;
use App\Models\MatchSummary;
use App\Support\AdminEventContext;
use App\Support\MatchSummaryPdfExporter;
use App\Support\MatchSummaryService;
use App\Support\MatchSummarySnapshotBuilder;
use App\Support\SportEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MatchScoreController extends Controller
{
    public function finalize(
        Request $request,
        MatchGame $match,
        SportEngine $engine,
        MatchSummaryService $summaryService,
    ): JsonResponse|RedirectResponse {
        $this->authorizeScore($request, $match, 'matches.result.confirm');
        $data = $request->validate([
            'home_score' => ['required', 'integer', 'min:0'],
            'away_score' => ['required', 'integer', 'min:0'],
            'home_penalty_score' => ['nullable', 'integer', 'min:0'],
            'away_penalty_score' => ['nullable', 'integer', 'min:0'],
        ]);

        $homePenalty = isset($data['home_penalty_score']) && $data['home_penalty_score'] !== '' ? (int) $data['home_penalty_score'] : null;
        $awayPenalty = isset($data['away_penalty_score']) && $data['away_penalty_score'] !== '' ? (int) $data['away_penalty_score'] : null;

        $finalizedMatch = $engine->finalize(
            $match,
            (int) $data['home_score'],
            (int) $data['away_score'],
            $request->user()->id,
            null,
            $homePenalty,
            $awayPenalty,
        );

        $draftSummary = null;
        if ($finalizedMatch->summaries()->where('status', 'final')->doesntExist()) {
            $draftSummary = $summaryService->refreshDraft($finalizedMatch);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Hasil pertandingan telah dikunci dan draft Match Summary dibentuk.',
                'match' => [
                    'id' => $finalizedMatch->id,
                    'status' => $finalizedMatch->status,
                    'is_result_confirmed' => $finalizedMatch->is_result_confirmed,
                    'home_score' => $finalizedMatch->home_score,
                    'away_score' => $finalizedMatch->away_score,
                    'home_penalty_score' => $finalizedMatch->home_penalty_score,
                    'away_penalty_score' => $finalizedMatch->away_penalty_score,
                ],
                'summary' => $draftSummary !== null ? [
                    'id' => $draftSummary->id,
                    'version' => $draftSummary->version,
                    'status' => $draftSummary->status,
                ] : null,
            ], 200, [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return back()->with('status', 'Hasil pertandingan telah dikunci.');
    }

    public function finalizeVolleyball(Request $request, MatchGame $match, SportEngine $engine): RedirectResponse
    {
        $this->authorizeScore($request, $match, 'matches.result.confirm');
        $engine->finalizeVolleyball($match, $request->user()->id);

        return back()->with('status', 'Hasil volleyball telah dikunci dari skor set.');
    }

    public function correct(Request $request, MatchGame $match, SportEngine $engine): RedirectResponse
    {
        $this->authorizeScore($request, $match, 'matches.result.correct');
        if ($match->competition->sport->code === 'volleyball') {
            $data = $request->validate([
                'reason' => ['required', 'string', 'min:5', 'max:2000'],
                'sets' => ['required', 'array', 'list', 'min:2', 'max:5'],
                'sets.*' => ['required', 'array:set_number,home_points,away_points'],
                'sets.*.set_number' => ['required', 'integer', 'between:1,5', 'distinct'],
                'sets.*.home_points' => ['nullable', 'integer', 'between:0,65535'],
                'sets.*.away_points' => ['nullable', 'integer', 'between:0,65535'],
            ]);
            $sets = [];
            foreach ($data['sets'] as $set) {
                if (($set['home_points'] ?? null) === null && ($set['away_points'] ?? null) === null) {
                    continue;
                }
                $sets[] = $set;
            }
            $engine->correctVolleyball($match, $sets, $request->user()->id, $data['reason']);

            return back()->with('status', 'Skor set dikoreksi dan dicatat pada revisi.');
        }
        $data = $request->validate([
            'home_score' => ['required', 'integer', 'min:0'],
            'away_score' => ['required', 'integer', 'min:0'],
            'home_penalty_score' => ['nullable', 'integer', 'min:0'],
            'away_penalty_score' => ['nullable', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $homePenalty = isset($data['home_penalty_score']) && $data['home_penalty_score'] !== '' ? (int) $data['home_penalty_score'] : null;
        $awayPenalty = isset($data['away_penalty_score']) && $data['away_penalty_score'] !== '' ? (int) $data['away_penalty_score'] : null;

        $engine->correct(
            $match,
            (int) $data['home_score'],
            (int) $data['away_score'],
            $request->user()->id,
            $data['reason'],
            $homePenalty,
            $awayPenalty,
        );

        return back()->with('status', 'Hasil berhasil dikoreksi dan dicatat pada revisi.');
    }

    public function show(Request $request, MatchGame $match): View
    {
        $this->authorizeScore($request, $match, 'matches.score.update');
        $match->load([
            'competition.event', 'competition.sport', 'homeTeam.team', 'awayTeam.team',
            'venue.venue', 'sets', 'events.teamCompetition.team', 'events.competitionRoster.player',
            'events.relatedRoster.player', 'resultRevisions.correctedBy', 'ruleSet',
        ]);

        return view('admin.matches.score', [
            'title' => 'Konsol Skor',
            'match' => $match,
            'canExportSummary' => AdminEventContext::allowsMatchPermission($request->user(), $match, 'match_summaries.export_pdf'),
        ]);
    }

    public function updateSet(Request $request, MatchGame $match): RedirectResponse
    {
        $this->authorizeScore($request, $match, 'matches.score.update');

        $data = $request->validate([
            'set_number' => ['required', 'integer', 'between:1,5'],
            'home_points' => ['required', 'integer', 'min:0'],
            'away_points' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:pending,live,finished'],
        ]);

        DB::transaction(function () use ($match, $data): void {
            $match = MatchGame::with('competition.sport')->whereKey($match->id)->lockForUpdate()->firstOrFail();
            abort_if($match->is_result_confirmed, 422, 'Hasil sudah dikunci; skor set tidak dapat diubah.');

            if ($match->competition->sport->code !== 'volleyball') {
                throw ValidationException::withMessages(['sport' => 'Skor set hanya digunakan untuk volleyball.']);
            }

            MatchSet::updateOrCreate(
                ['match_id' => $match->id, 'set_number' => $data['set_number']],
                [
                    'home_points' => $data['home_points'],
                    'away_points' => $data['away_points'],
                    'status' => $data['status'],
                    'winner_team_competition_id' => $data['status'] === 'finished'
                        ? ($data['home_points'] === $data['away_points'] ? null : ($data['home_points'] > $data['away_points'] ? $match->home_team_competition_id : $match->away_team_competition_id))
                        : null,
                    'ended_at' => $data['status'] === 'finished' ? now() : null,
                ],
            );
        });

        return back()->with('status', 'Skor set berhasil diperbarui.');
    }

    public function storeEvent(Request $request, MatchGame $match): RedirectResponse
    {
        $this->authorizeScore($request, $match, 'matches.score.update');

        $data = $request->validate([
            'team_competition_id' => ['required', 'integer'],
            'event_type' => ['required', 'string', 'max:40', 'in:goal,yellow_card,red_card,substitution,point,timeout,other'],
            'period_number' => ['nullable', 'integer', 'min:1', 'max:99'],
            'clock_minute' => ['nullable', 'integer', 'min:0', 'max:999'],
            'competition_roster_id' => ['nullable', 'integer'],
            'related_roster_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $match, $data): void {
            $match = MatchGame::with('competition')->whereKey($match->id)->lockForUpdate()->firstOrFail();
            abort_unless(! $match->is_result_confirmed, 422);

            $teamId = (int) $data['team_competition_id'];
            abort_unless(in_array($teamId, [$match->home_team_competition_id, $match->away_team_competition_id], true), 422);

            $rosterId = isset($data['competition_roster_id']) ? (int) $data['competition_roster_id'] : null;
            $relatedRosterId = isset($data['related_roster_id']) ? (int) $data['related_roster_id'] : null;

            foreach ([$rosterId, $relatedRosterId] as $candidate) {
                if ($candidate === null) {
                    continue;
                }

                $exists = CompetitionRoster::whereKey($candidate)
                    ->where('competition_id', $match->competition_id)
                    ->where('team_competition_id', $teamId)
                    ->whereIn('status', ['approved', 'active'])
                    ->exists();
                abort_unless($exists, 422);
            }

            MatchEvent::create([
                'match_id' => $match->id,
                'competition_id' => $match->competition_id,
                'competition_roster_id' => $rosterId,
                'related_roster_id' => $relatedRosterId,
                'team_competition_id' => $teamId,
                'event_type' => $data['event_type'],
                'period_number' => $data['period_number'] ?? null,
                'clock_minute' => $data['clock_minute'] ?? null,
                'occurred_at' => now(),
                'event_data' => ['note' => trim((string) ($data['note'] ?? ''))],
                'created_by' => $request->user()->id,
            ]);
        });

        return back()->with('status', 'Event pertandingan berhasil dicatat.');
    }

    public function updateStatus(Request $request, MatchGame $match): RedirectResponse
    {
        $this->authorizeScore($request, $match, 'matches.score.update');

        $data = $request->validate([
            'status' => ['required', 'in:scheduled,live,break,postponed,cancelled'],
        ]);

        DB::transaction(function () use ($match, $data): void {
            $match = MatchGame::whereKey($match->id)->lockForUpdate()->firstOrFail();
            abort_unless(! $match->is_result_confirmed, 422);
            $match->update(['status' => $data['status']]);
        });

        return back()->with('status', 'Status pertandingan berhasil diperbarui.');
    }

    public function exportSummaryPdf(
        Request $request,
        MatchGame $match,
        MatchSummarySnapshotBuilder $builder,
        MatchSummaryPdfExporter $exporter,
    ): Response {
        abort_unless(
            AdminEventContext::allowsMatchPermission($request->user(), $match, 'match_summaries.export_pdf'),
            403,
        );

        $match->loadMissing('competition.event');

        $summary = $match->summaries()
            ->where('status', 'final')
            ->orderByDesc('version')
            ->first();

        if ($summary === null) {
            $summary = new MatchSummary([
                'status' => 'draft',
                'version' => 1,
                'snapshot' => $builder->build($match),
            ]);
        }

        $summary->setRelation('match', $match);

        $pdf = $exporter->render($summary, sys_get_temp_dir());

        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($pdf === null) {
            return response($exporter->html($summary, printPreview: true), 200, $headers);
        }

        return response($pdf, 200, $headers + [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="match-summary-'.$match->id.'.pdf"',
        ]);
    }

    private function authorizeScore(Request $request, MatchGame $match, string $permission): void
    {
        abort_unless(AdminEventContext::allowsMatch($request->user(), $match, $permission), 403);
    }
}
