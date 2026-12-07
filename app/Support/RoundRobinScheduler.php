<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class RoundRobinScheduler
{
    /**
     * Generate balanced round-robin pairings using the circle method.
     *
     * @param  array<int, int>  $teamIds
     * @return array<int, array{round: int, round_name: string, home_team_competition_id: int, away_team_competition_id: int}>
     */
    public function generatePairings(array $teamIds, bool $doubleRoundRobin = false): array
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $teamIds)));

        if (count($uniqueIds) < 2) {
            throw ValidationException::withMessages(['teams' => 'Jadwal round robin membutuhkan minimal 2 tim peserta.']);
        }

        /** @var array<int, ?int> $slots */
        $slots = $uniqueIds;
        if (count($slots) % 2 === 1) {
            $slots[] = null;
        }

        $count = count($slots);
        $roundsPerLeg = $count - 1;
        $firstLeg = [];

        for ($round = 1; $round <= $roundsPerLeg; $round++) {
            for ($i = 0; $i < $count / 2; $i++) {
                $first = $slots[$i];
                $second = $slots[$count - 1 - $i];

                if ($first === null || $second === null) {
                    continue;
                }

                $flip = ($i === 0 && $round % 2 === 0) || ($i > 0 && ($round + $i) % 2 === 0);
                $home = $flip ? $second : $first;
                $away = $flip ? $first : $second;

                $firstLeg[] = [
                    'round' => $round,
                    'round_name' => 'Pekan '.$round,
                    'home_team_competition_id' => $home,
                    'away_team_competition_id' => $away,
                ];
            }

            // Rotate slots[1..n-1] clockwise keeping slots[0] fixed.
            $last = array_pop($slots);
            array_splice($slots, 1, 0, [$last]);
        }

        if (! $doubleRoundRobin) {
            return $firstLeg;
        }

        $secondLeg = array_map(
            fn (array $pairing): array => [
                'round' => $pairing['round'] + $roundsPerLeg,
                'round_name' => 'Pekan '.($pairing['round'] + $roundsPerLeg),
                'home_team_competition_id' => $pairing['away_team_competition_id'],
                'away_team_competition_id' => $pairing['home_team_competition_id'],
            ],
            $firstLeg,
        );

        return [...$firstLeg, ...$secondLeg];
    }
}
