<?php

namespace App\Support;

use App\Models\MatchGame;
use App\Models\MatchResultRevision;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SportEngine
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function finalize(
        MatchGame $match,
        int $homeScore,
        int $awayScore,
        int $actorId,
        ?string $reason = null,
        ?int $homePenaltyScore = null,
        ?int $awayPenaltyScore = null,
    ): MatchGame {
        return DB::transaction(function () use ($match, $homeScore, $awayScore, $actorId, $homePenaltyScore, $awayPenaltyScore): MatchGame {
            $match = MatchGame::with(['competition.sport', 'stage'])->whereKey($match->id)->lockForUpdate()->firstOrFail();

            if ($match->is_result_confirmed) {
                throw ValidationException::withMessages(['result' => 'Hasil sudah dikunci dan hanya dapat dikoreksi melalui revisi berizin.']);
            }

            if ($homeScore < 0 || $awayScore < 0) {
                throw ValidationException::withMessages(['result' => 'Skor tidak boleh bernilai negatif.']);
            }

            $sportCode = $match->competition->sport->code;
            if ($sportCode === 'volleyball') {
                throw ValidationException::withMessages(['result' => 'Volleyball harus difinalisasi dari skor per set.']);
            }

            if (! in_array($sportCode, ['football', 'futsal'], true)) {
                throw ValidationException::withMessages(['result' => 'Sport engine belum mendukung cabang olahraga ini.']);
            }

            if ($match->requiresWinner() && $match->extraTimeMinutes() !== null) {
                $normalPeriods = (int) ($match->ruleSet->sport_config['periods'] ?? 2);
                $extraPeriods = $match->periods->where('period_number', '>', $normalPeriods);
                // Manual result entry has no period log; the submitted score includes extra time.
                if ($match->periods->isNotEmpty() && ($homeScore === $awayScore || $extraPeriods->isNotEmpty())
                    && $extraPeriods->whereNotNull('ended_at')->count() < 2) {
                    throw ValidationException::withMessages(['result' => 'Selesaikan kedua babak tambahan sebelum mengunci hasil.']);
                }
            }

            [$winnerId, $savedHomePenalty, $savedAwayPenalty] = $this->resolveGoalBasedOutcome(
                $match,
                $homeScore,
                $awayScore,
                $homePenaltyScore,
                $awayPenaltyScore,
            );

            $previous = $this->resultSnapshot($match);
            $match->forceFill([
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'home_penalty_score' => $savedHomePenalty,
                'away_penalty_score' => $savedAwayPenalty,
                'winner_team_competition_id' => $winnerId,
                'status' => 'finished',
                'is_result_confirmed' => true,
                'result_confirmed_at' => now(),
            ])->save();

            app(BracketEngine::class)->advance($match);

            DB::table('activity_logs')->insert([
                'actor_user_id' => $actorId,
                'event_id' => $match->competition->event_id,
                'action' => 'match.result.confirm',
                'subject_type' => 'match',
                'subject_id' => $match->id,
                'before_data' => json_encode($previous, JSON_THROW_ON_ERROR),
                'after_data' => json_encode($this->resultSnapshot($match), JSON_THROW_ON_ERROR),
                'ip_address' => null,
                'user_agent' => null,
                'occurred_at' => now(),
            ]);

            return $match->fresh();
        });
    }

    public function finalizeVolleyball(MatchGame $match, int $actorId): MatchGame
    {
        return DB::transaction(function () use ($match, $actorId): MatchGame {
            $match = MatchGame::with(['competition.sport', 'sets', 'ruleSet'])->whereKey($match->id)->lockForUpdate()->firstOrFail();

            if ($match->competition->sport->code !== 'volleyball') {
                throw ValidationException::withMessages(['result' => 'Cabang olahraga ini bukan volleyball.']);
            }

            if ($match->is_result_confirmed) {
                throw ValidationException::withMessages(['result' => 'Hasil sudah dikunci.']);
            }

            [$homeSets, $awaySets] = $this->volleyballScore($match);

            $winner = $homeSets > $awaySets ? $match->home_team_competition_id : $match->away_team_competition_id;
            $previous = $this->resultSnapshot($match);
            $match->forceFill([
                'home_score' => $homeSets,
                'away_score' => $awaySets,
                'winner_team_competition_id' => $winner,
                'status' => 'finished',
                'is_result_confirmed' => true,
                'result_confirmed_at' => now(),
            ])->save();

            app(BracketEngine::class)->advance($match);

            MatchResultRevision::create([
                'match_id' => $match->id,
                'corrected_by' => $actorId,
                'previous_result' => $previous,
                'new_result' => $this->resultSnapshot($match),
                'reason' => 'Finalisasi pertandingan volleyball dari set.',
                'occurred_at' => now(),
            ]);

            return $match->fresh();
        });
    }

    /** @return array{int, int} */
    private function volleyballScore(MatchGame $match): array
    {
        $config = $match->ruleSet->sport_config ?? [];
        $bestOf = $config['best_of'] ?? 5;
        $target = $config['points_per_set'] ?? 25;
        $decidingTarget = $config['deciding_set_points'] ?? 15;
        $margin = $config['minimum_point_difference'] ?? 2;
        if (! in_array($bestOf, [3, 5], true)
            || ! is_int($target) || $target < 1
            || ! is_int($decidingTarget) || $decidingTarget < 1
            || ! is_int($margin) || $margin < 1) {
            throw ValidationException::withMessages(['result' => 'Konfigurasi aturan volleyball tidak valid.']);
        }
        $requiredWins = intdiv($bestOf, 2) + 1;
        $homeSets = 0;
        $awaySets = 0;
        foreach ($match->sets as $index => $set) {
            if ($set->set_number !== $index + 1 || $set->set_number > $bestOf
                || $homeSets === $requiredWins || $awaySets === $requiredWins) {
                throw ValidationException::withMessages(['result' => 'Urutan atau jumlah set tidak valid.']);
            }
            if ($set->status !== 'finished') {
                throw ValidationException::withMessages(['result' => 'Semua set harus berstatus finished.']);
            }
            $pointsToWin = $set->set_number === $bestOf ? $decidingTarget : $target;
            $winnerPoints = max($set->home_points, $set->away_points);
            $loserPoints = min($set->home_points, $set->away_points);
            if ($loserPoints < 0 || $winnerPoints !== max($pointsToWin, $loserPoints + $margin)) {
                throw ValidationException::withMessages(['result' => 'Skor set tidak memenuhi target poin dan selisih kemenangan.']);
            }
            if ($set->home_points > $set->away_points) {
                $homeSets++;
            } else {
                $awaySets++;
            }
        }

        if ($homeSets !== $requiredWins && $awaySets !== $requiredWins) {
            throw ValidationException::withMessages(['result' => 'Pertandingan belum mencapai jumlah set kemenangan.']);
        }

        return [$homeSets, $awaySets];
    }

    public function correctVolleyball(MatchGame $match, array $sets, int $actorId, string $reason): MatchGame
    {
        $data = Validator::make(['sets' => $sets, 'reason' => trim($reason)], [
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'sets' => ['required', 'array', 'list', 'min:2', 'max:5'],
            'sets.*' => ['required', 'array:set_number,home_points,away_points'],
            'sets.*.set_number' => ['required', 'integer', 'between:1,5', 'distinct'],
            'sets.*.home_points' => ['required', 'integer', 'between:0,65535'],
            'sets.*.away_points' => ['required', 'integer', 'between:0,65535'],
        ])->validate();

        foreach ($data['sets'] as $index => $set) {
            if ((int) $set['set_number'] !== $index + 1) {
                throw ValidationException::withMessages(['sets' => 'Set harus berurutan mulai dari set 1.']);
            }
        }

        return DB::transaction(function () use ($match, $data, $actorId): MatchGame {
            $match = MatchGame::with(['competition.sport', 'sets', 'ruleSet'])->whereKey($match->id)->lockForUpdate()->firstOrFail();
            if (! $match->is_result_confirmed || $match->competition->sport->code !== 'volleyball') {
                throw ValidationException::withMessages(['result' => 'Koreksi set hanya untuk hasil volleyball yang sudah dikunci.']);
            }
            $previous = $this->resultSnapshot($match);
            $numbers = [];
            foreach ($data['sets'] as $set) {
                $number = (int) $set['set_number'];
                $numbers[] = $number;
                $home = (int) $set['home_points'];
                $away = (int) $set['away_points'];
                $match->sets()->updateOrCreate(['set_number' => $number], [
                    'home_points' => $home, 'away_points' => $away, 'status' => 'finished',
                    'winner_team_competition_id' => $home > $away ? $match->home_team_competition_id : $match->away_team_competition_id,
                ]);
            }
            $match->sets()->whereNotIn('set_number', $numbers)->delete();
            $match->load('sets');
            [$home, $away] = $this->volleyballScore($match);
            $match->forceFill([
                'home_score' => $home, 'away_score' => $away,
                'winner_team_competition_id' => $home > $away ? $match->home_team_competition_id : $match->away_team_competition_id,
            ])->save();
            app(BracketEngine::class)->rebuild($match);
            MatchResultRevision::create([
                'match_id' => $match->id, 'corrected_by' => $actorId,
                'previous_result' => $previous, 'new_result' => $this->resultSnapshot($match),
                'reason' => $data['reason'], 'occurred_at' => now(),
            ]);

            return $match->fresh();
        });
    }

    public function correct(
        MatchGame $match,
        int $homeScore,
        int $awayScore,
        int $actorId,
        string $reason,
        ?int $homePenaltyScore = null,
        ?int $awayPenaltyScore = null,
    ): MatchGame {
        return DB::transaction(function () use ($match, $homeScore, $awayScore, $actorId, $reason, $homePenaltyScore, $awayPenaltyScore): MatchGame {
            $match = MatchGame::with(['competition.sport', 'stage'])->whereKey($match->id)->lockForUpdate()->firstOrFail();

            if (! $match->is_result_confirmed) {
                throw ValidationException::withMessages(['result' => 'Hasil harus dikunci sebelum dikoreksi.']);
            }

            if (trim($reason) === '') {
                throw ValidationException::withMessages(['reason' => 'Alasan koreksi wajib diisi.']);
            }

            if ($homeScore < 0 || $awayScore < 0) {
                throw ValidationException::withMessages(['result' => 'Skor tidak boleh bernilai negatif.']);
            }
            if ($match->competition->sport->code === 'volleyball') {
                throw ValidationException::withMessages(['result' => 'Koreksi volleyball harus melalui revisi skor per set.']);
            }

            [$winnerId, $savedHomePenalty, $savedAwayPenalty] = $this->resolveGoalBasedOutcome(
                $match,
                $homeScore,
                $awayScore,
                $homePenaltyScore,
                $awayPenaltyScore,
            );

            $previous = $this->resultSnapshot($match);
            $match->forceFill([
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'home_penalty_score' => $savedHomePenalty,
                'away_penalty_score' => $savedAwayPenalty,
                'winner_team_competition_id' => $winnerId,
            ])->save();

            app(BracketEngine::class)->rebuild($match);

            MatchResultRevision::create([
                'match_id' => $match->id,
                'corrected_by' => $actorId,
                'previous_result' => $previous,
                'new_result' => $this->resultSnapshot($match),
                'reason' => trim($reason),
                'occurred_at' => now(),
            ]);

            return $match->fresh();
        });
    }

    /**
     * @return array{0: ?int, 1: ?int, 2: ?int}
     */
    private function resolveGoalBasedOutcome(
        MatchGame $match,
        int $homeScore,
        int $awayScore,
        ?int $homePenaltyScore,
        ?int $awayPenaltyScore,
    ): array {
        $hasHomePk = $homePenaltyScore !== null;
        $hasAwayPk = $awayPenaltyScore !== null;

        if (($hasHomePk || $hasAwayPk) && ! $match->requiresWinner()) {
            throw ValidationException::withMessages(['penalty' => 'Adu penalti hanya berlaku untuk pertandingan yang wajib memiliki pemenang.']);
        }

        if ($hasHomePk !== $hasAwayPk) {
            throw ValidationException::withMessages([
                'penalty' => 'Isi kedua skor adu penalti (PK) kandang dan tandang secara lengkap.',
            ]);
        }

        if ($hasHomePk && $hasAwayPk) {
            if ($homePenaltyScore < 0 || $awayPenaltyScore < 0) {
                throw ValidationException::withMessages([
                    'penalty' => 'Skor adu penalti (PK) tidak boleh bernilai negatif.',
                ]);
            }

            if ($homeScore !== $awayScore) {
                throw ValidationException::withMessages([
                    'penalty' => 'Skor adu penalti (PK) hanya diisi jika skor utama seri.',
                ]);
            }

            if ($homePenaltyScore === $awayPenaltyScore) {
                throw ValidationException::withMessages([
                    'penalty' => 'Skor adu penalti (PK) tidak boleh seri; harus ada pemenang.',
                ]);
            }

            $winnerId = $homePenaltyScore > $awayPenaltyScore
                ? $match->home_team_competition_id
                : $match->away_team_competition_id;

            return [$winnerId, $homePenaltyScore, $awayPenaltyScore];
        }

        if ($homeScore === $awayScore && $match->requiresWinner()) {
            throw ValidationException::withMessages([
                'penalty' => 'Skor utama seri pada babak gugur/final membutuhkan skor adu penalti (PK) untuk menentukan pemenang.',
            ]);
        }

        $winnerId = $homeScore === $awayScore
            ? null
            : ($homeScore > $awayScore ? $match->home_team_competition_id : $match->away_team_competition_id);

        return [$winnerId, null, null];
    }

    private function resultSnapshot(MatchGame $match): array
    {
        return [
            'status' => $match->status,
            'home_score' => $match->home_score,
            'away_score' => $match->away_score,
            'home_penalty_score' => $match->home_penalty_score,
            'away_penalty_score' => $match->away_penalty_score,
            'winner_team_competition_id' => $match->winner_team_competition_id,
            'is_result_confirmed' => $match->is_result_confirmed,
            ...($match->competition->sport->code === 'volleyball' ? [
                'sets' => $match->sets->map(fn ($set) => $set->only([
                    'set_number', 'home_points', 'away_points', 'status',
                    'winner_team_competition_id', 'started_at', 'ended_at',
                ]))->all(),
            ] : []),
        ];
    }
}
