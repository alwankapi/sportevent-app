<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\CompetitionStage;
use App\Models\MatchGame;
use App\Models\TeamCompetition;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BracketEngine
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function generate(Competition $competition, CompetitionStage $stage, array $teamIds): array
    {
        $teamIds = array_values(array_unique(array_map('intval', $teamIds)));
        $count = count($teamIds);

        if ($count < 2 || ($count & ($count - 1)) !== 0) {
            throw ValidationException::withMessages(['teams' => 'Bracket single elimination membutuhkan 2, 4, 8, 16, atau jumlah tim berbasis pangkat dua.']);
        }

        $validTeamIds = TeamCompetition::where('competition_id', $competition->id)
            ->whereIn('id', $teamIds)
            ->where('status', 'active')
            ->pluck('id')
            ->all();

        if (count($validTeamIds) !== $count) {
            throw ValidationException::withMessages(['teams' => 'Semua tim harus aktif dan terdaftar pada kompetisi yang sama.']);
        }

        $ruleSet = $competition->ruleSets()->where('status', 'active')->latest('version')->first();
        if (! $ruleSet) {
            throw ValidationException::withMessages(['rule_set' => 'Kompetisi membutuhkan aturan aktif untuk membentuk bracket.']);
        }

        return DB::transaction(function () use ($competition, $stage, $teamIds, $count, $ruleSet): array {
            $existing = MatchGame::where('competition_id', $competition->id)
                ->where('stage_id', $stage->id)
                ->whereNotNull('bracket_round')
                ->lockForUpdate()
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages(['bracket' => 'Bracket tahap ini sudah dibuat; gunakan rebuild untuk menghasilkan ulang.']);
            }

            $ordered = $this->seedOrder($teamIds);
            $roundCount = (int) log($count, 2);
            $firstRoundMatches = [];

            for ($position = 0; $position < $count / 2; $position++) {
                $homeId = $ordered[$position * 2];
                $awayId = $ordered[$position * 2 + 1];
                $match = MatchGame::create([
                    'competition_id' => $competition->id,
                    'stage_id' => $stage->id,
                    'rule_set_id' => $ruleSet->id,
                    'home_team_competition_id' => $homeId,
                    'away_team_competition_id' => $awayId,
                    'round_name' => $this->roundName($roundCount, 1),
                    'match_number' => 'R'.$roundCount.'-M'.($position + 1),
                    'bracket_round' => 1,
                    'bracket_position' => $position + 1,
                    'status' => 'scheduled',
                ]);
                $firstRoundMatches[] = $match;
            }

            $previousRound = $firstRoundMatches;
            for ($round = 2; $round <= $roundCount; $round++) {
                $currentRound = [];
                for ($position = 0; $position < count($previousRound); $position += 2) {
                    $match = MatchGame::create([
                        'competition_id' => $competition->id,
                        'stage_id' => $stage->id,
                        'rule_set_id' => $ruleSet->id,
                        'source_home_match_id' => $previousRound[$position]->id,
                        'source_away_match_id' => $previousRound[$position + 1]->id,
                        'round_name' => $this->roundName($roundCount, $round),
                        'match_number' => 'R'.($roundCount - $round + 1).'-M'.(int) ($position / 2 + 1),
                        'bracket_round' => $round,
                        'bracket_position' => (int) ($position / 2 + 1),
                        'status' => 'scheduled',
                    ]);
                    $currentRound[] = $match;
                }
                $previousRound = $currentRound;
            }

            return $firstRoundMatches;
        });
    }

    public function advance(MatchGame $match): void
    {
        if (! $match->is_result_confirmed || $match->winner_team_competition_id === null) {
            return;
        }

        $downstreamMatches = MatchGame::where('source_home_match_id', $match->id)
            ->orWhere('source_away_match_id', $match->id)
            ->get();

        foreach ($downstreamMatches as $downstream) {
            if ($downstream->is_result_confirmed) {
                continue;
            }

            if ($downstream->source_home_match_id === $match->id) {
                $downstream->home_team_competition_id = $match->winner_team_competition_id;
            }

            if ($downstream->source_away_match_id === $match->id) {
                $downstream->away_team_competition_id = $match->winner_team_competition_id;
            }

            $downstream->save();
        }
    }

    public function rebuild(MatchGame $match): void
    {
        $downstreamMatches = MatchGame::where('source_home_match_id', $match->id)
            ->orWhere('source_away_match_id', $match->id)
            ->lockForUpdate()->get();

        foreach ($downstreamMatches as $downstream) {
            $homeWinner = $downstream->source_home_match_id
                ? $downstream->sourceHomeMatch()->first()?->winner_team_competition_id
                : $downstream->home_team_competition_id;
            $awayWinner = $downstream->source_away_match_id
                ? $downstream->sourceAwayMatch()->first()?->winner_team_competition_id
                : $downstream->away_team_competition_id;
            if ($homeWinner === $downstream->home_team_competition_id
                && $awayWinner === $downstream->away_team_competition_id) {
                continue;
            }
            if ($downstream->is_result_confirmed
                || in_array($downstream->status, ['live', 'finished'], true)
                || $downstream->events()->exists() || $downstream->sets()->exists()) {
                throw ValidationException::withMessages(['result' => 'Koreksi mengubah peserta pertandingan lanjutan yang sudah dimainkan.']);
            }
            $downstream->forceFill([
                'home_team_competition_id' => $homeWinner,
                'away_team_competition_id' => $awayWinner,
            ])->save();

            $this->rebuild($downstream);
        }
    }

    private function seedOrder(array $teamIds): array
    {
        $count = count($teamIds);
        $sortBySeed = TeamCompetition::whereIn('id', $teamIds)
            ->orderByRaw('seed_number IS NULL')
            ->orderBy('seed_number')
            ->pluck('id')
            ->all();

        $seeds = $sortBySeed ?: $teamIds;
        $result = $this->standardSeedPositions($count);

        return array_map(fn (int $position) => $seeds[$position - 1] ?? null, $result);
    }

    private function standardSeedPositions(int $count): array
    {
        return match ($count) {
            2 => [1, 2],
            4 => [1, 4, 2, 3],
            8 => [1, 8, 4, 5, 2, 7, 3, 6],
            16 => [1, 16, 8, 9, 4, 13, 5, 12, 2, 15, 7, 10, 3, 14, 6, 11],
            default => range(1, $count),
        };
    }

    private function roundName(int $roundCount, int $round): string
    {
        $remaining = $roundCount - $round + 1;

        return match ($remaining) {
            1 => 'Final',
            2 => 'Semi Final',
            3 => 'Quarter Final',
            default => 'Babak '.$remaining,
        };
    }
}
