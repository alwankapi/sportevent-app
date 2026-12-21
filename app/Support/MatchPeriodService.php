<?php

namespace App\Support;

use App\Models\MatchGame;
use App\Models\MatchPeriod;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MatchPeriodService
{
    public function startPeriod(MatchGame $match, int $periodNumber, int $actorId, ?CarbonInterface $startedAt = null): MatchPeriod
    {
        if ($periodNumber < 1 || $periodNumber > 6) {
            throw ValidationException::withMessages(['period_number' => 'Nomor babak harus antara 1 dan 6.']);
        }

        return DB::transaction(function () use ($match, $periodNumber, $actorId, $startedAt): MatchPeriod {
            $locked = MatchGame::with('competition')->whereKey($match->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_result_confirmed || $locked->status === 'finished') {
                throw ValidationException::withMessages(['period_number' => 'Pertandingan sudah selesai; babak baru tidak dapat dimulai.']);
            }

            $normalPeriods = (int) ($locked->ruleSet?->sport_config['periods'] ?? 2);
            if ($periodNumber > $normalPeriods) {
                if (! $locked->extraTimeMinutes() || $periodNumber > $normalPeriods + 2) {
                    throw ValidationException::withMessages(['period_number' => 'Babak tambahan tidak tersedia untuk pertandingan ini.']);
                }
                if ($periodNumber === $normalPeriods + 1 && $locked->home_score !== $locked->away_score) {
                    throw ValidationException::withMessages(['period_number' => 'Perpanjangan waktu hanya berlaku saat skor seri.']);
                }
                if ($locked->periods()->where('period_number', '<', $periodNumber)->whereNotNull('ended_at')->count() !== $periodNumber - 1) {
                    throw ValidationException::withMessages(['period_number' => 'Selesaikan semua babak sebelumnya terlebih dahulu.']);
                }
            }

            $openPeriod = MatchPeriod::where('match_id', $locked->id)
                ->whereNotNull('started_at')
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if ($openPeriod !== null) {
                throw ValidationException::withMessages([
                    'period_number' => 'Babak '.$openPeriod->period_number.' masih berjalan; akhiri terlebih dahulu sebelum memulai babak baru.',
                ]);
            }

            if (MatchPeriod::where('match_id', $locked->id)->where('period_number', $periodNumber)->exists()) {
                throw ValidationException::withMessages([
                    'period_number' => 'Babak '.$periodNumber.' sudah pernah dimulai.',
                ]);
            }

            $timestamp = $startedAt ?? now();

            $period = MatchPeriod::create([
                'match_id' => $locked->id,
                'period_number' => $periodNumber,
                'started_at' => $timestamp,
                'ended_at' => null,
            ]);

            $locked->update([
                'status' => 'live',
                'home_score' => $locked->home_score ?? 0,
                'away_score' => $locked->away_score ?? 0,
            ]);

            DB::table('activity_logs')->insert([
                'actor_user_id' => $actorId,
                'event_id' => $locked->competition->event_id,
                'action' => 'match.period.started',
                'subject_type' => 'match_period',
                'subject_id' => $period->id,
                'before_data' => null,
                'after_data' => json_encode([
                    'match_id' => $locked->id,
                    'period_number' => $periodNumber,
                    'started_at' => $timestamp->toIso8601String(),
                ], JSON_THROW_ON_ERROR),
                'ip_address' => null,
                'user_agent' => null,
                'occurred_at' => now(),
            ]);

            return $period;
        });
    }

    public function endPeriod(MatchGame $match, int $periodNumber, int $actorId, ?CarbonInterface $endedAt = null): MatchPeriod
    {
        return DB::transaction(function () use ($match, $periodNumber, $actorId, $endedAt): MatchPeriod {
            $locked = MatchGame::with('competition')->whereKey($match->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_result_confirmed) {
                throw ValidationException::withMessages(['period_number' => 'Hasil pertandingan sudah dikunci.']);
            }

            $period = MatchPeriod::where('match_id', $locked->id)
                ->where('period_number', $periodNumber)
                ->lockForUpdate()
                ->first();

            if ($period === null || $period->started_at === null) {
                throw ValidationException::withMessages(['period_number' => 'Babak '.$periodNumber.' belum dimulai.']);
            }

            if ($period->ended_at !== null) {
                throw ValidationException::withMessages(['period_number' => 'Babak '.$periodNumber.' sudah diakhiri.']);
            }

            $timestamp = $endedAt ?? now();
            if ($timestamp->lt($period->started_at)) {
                throw ValidationException::withMessages(['ended_at' => 'Waktu selesai babak tidak boleh lebih awal dari waktu mulai.']);
            }

            $period->update(['ended_at' => $timestamp]);
            $locked->update(['status' => 'break']);

            DB::table('activity_logs')->insert([
                'actor_user_id' => $actorId,
                'event_id' => $locked->competition->event_id,
                'action' => 'match.period.ended',
                'subject_type' => 'match_period',
                'subject_id' => $period->id,
                'before_data' => null,
                'after_data' => json_encode([
                    'match_id' => $locked->id,
                    'period_number' => $periodNumber,
                    'ended_at' => $timestamp->toIso8601String(),
                ], JSON_THROW_ON_ERROR),
                'ip_address' => null,
                'user_agent' => null,
                'occurred_at' => now(),
            ]);

            return $period->fresh();
        });
    }

    /**
     * Compute current match clock (period, regulation minute, and stoppage minute) from server time.
     *
     * @return array{period_number: ?int, clock_minute: ?int, stoppage_minute: ?int}
     */
    public function currentClock(MatchGame $match, ?CarbonInterface $at = null): array
    {
        $match->loadMissing('ruleSet');

        $activePeriod = MatchPeriod::where('match_id', $match->id)
            ->whereNotNull('started_at')
            ->whereNull('ended_at')
            ->orderByDesc('period_number')
            ->first();

        return $this->clockForPeriod($match, $activePeriod, $at);
    }

    /** @return array{period_number: ?int, clock_minute: ?int, stoppage_minute: ?int} */
    public function clockForPeriod(MatchGame $match, ?MatchPeriod $activePeriod, ?CarbonInterface $at = null): array
    {
        if ($activePeriod === null || $activePeriod->started_at === null) {
            return [
                'period_number' => null,
                'clock_minute' => null,
                'stoppage_minute' => null,
            ];
        }

        $now = $at ?? now();
        $config = $match->ruleSet?->sport_config ?? [];
        $periodMinutes = max(1, (int) ($config['period_minutes'] ?? 45));
        $periodNumber = (int) $activePeriod->period_number;

        $elapsedSeconds = max(0, $activePeriod->started_at->diffInSeconds($now, false));
        $elapsedMinutes = (int) floor($elapsedSeconds / 60) + 1;

        $normalPeriods = (int) ($config['periods'] ?? 2);
        $baseOffset = ($periodNumber - 1) * $periodMinutes;
        if ($periodNumber > $normalPeriods) {
            $extraMinutes = $match->extraTimeMinutes() ?? $periodMinutes;
            $baseOffset = $normalPeriods * $periodMinutes + ($periodNumber - $normalPeriods - 1) * $extraMinutes;
            $periodMinutes = $extraMinutes;
        }
        $periodCap = $baseOffset + $periodMinutes;

        if ($elapsedMinutes <= $periodMinutes) {
            return [
                'period_number' => $periodNumber,
                'clock_minute' => $baseOffset + $elapsedMinutes,
                'stoppage_minute' => null,
            ];
        }

        return [
            'period_number' => $periodNumber,
            'clock_minute' => $periodCap,
            'stoppage_minute' => $elapsedMinutes - $periodMinutes,
        ];
    }
}
