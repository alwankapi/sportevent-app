<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\CompetitionRuleSet;
use App\Models\GroupTeam;
use App\Models\MatchGame;
use App\Models\MatchSet;
use Illuminate\Support\Collection;

class StandingEngine
{
    public function isVolleyball(Competition $competition): bool
    {
        $competition->loadMissing('sport');

        return $competition->sport?->code === 'volleyball'
            || $competition->sport?->scoring_model === 'set_based';
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    public function columnsFor(Competition $competition): array
    {
        if ($this->isVolleyball($competition)) {
            return [
                ['played', 'P'],
                ['won', 'W'],
                ['lost', 'L'],
                ['sets_for', 'SF'],
                ['sets_against', 'SA'],
                ['set_ratio_display', 'SR'],
                ['points_for', 'PF'],
                ['points_against', 'PA'],
                ['point_ratio_display', 'PR'],
                ['points', 'Pts'],
            ];
        }

        return [
            ['played', 'P'],
            ['won', 'W'],
            ['drawn', 'D'],
            ['lost', 'L'],
            ['goals_for', 'GF'],
            ['goals_against', 'GA'],
            ['goal_difference', 'GD'],
            ['points', 'Pts'],
        ];
    }

    public function legendFor(Competition $competition): string
    {
        if ($this->isVolleyball($competition)) {
            return 'P main · W menang · L kalah · SF set menang · SA set kalah · SR rasio set · PF poin masuk · PA poin kemasukan · PR rasio poin · Pts poin';
        }

        return 'P main · W menang · D seri · L kalah · GF gol masuk · GA gol kemasukan · GD selisih gol · Pts poin';
    }

    /**
     * @return array<int, string>
     */
    public function resolveTiebreakerOrder(Competition $competition, ?CompetitionRuleSet $activeRule = null): array
    {
        if (is_array($activeRule?->tiebreaker_order) && $activeRule->tiebreaker_order !== []) {
            return array_values(array_map('strval', $activeRule->tiebreaker_order));
        }

        return $this->isVolleyball($competition)
            ? ['points', 'won', 'set_ratio', 'point_ratio']
            : ['points', 'goal_difference', 'goals_for'];
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     * @param  array<int, string>  $tiebreakerOrder
     */
    public function compareRows(array $a, array $b, array $tiebreakerOrder): int
    {
        foreach ($tiebreakerOrder as $field) {
            $comparison = $this->compareTiebreaker((string) $field, $a, $b);
            if ($comparison !== 0) {
                return $comparison;
            }
        }

        $nameComparison = strcasecmp((string) ($a['team']?->name ?? ''), (string) ($b['team']?->name ?? ''));

        return $nameComparison !== 0
            ? $nameComparison
            : ((int) $a['team_competition_id'] <=> (int) $b['team_competition_id']);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function calculate(Competition $competition, ?int $groupId = null, ?int $stageId = null): Collection
    {
        $competition->loadMissing(['teamCompetitions.team', 'sport']);
        $isVolleyball = $this->isVolleyball($competition);
        $teamIds = $competition->teamCompetitions->pluck('id')->all();

        if ($groupId !== null) {
            $teamIds = GroupTeam::where('competition_id', $competition->id)
                ->where('competition_group_id', $groupId)
                ->pluck('team_competition_id')
                ->all();
        }

        $activeRule = CompetitionRuleSet::where('competition_id', $competition->id)
            ->where('status', 'active')
            ->latest('version')
            ->first();

        $rows = collect($teamIds)->mapWithKeys(fn (int $teamId) => [$teamId => [
            'team_competition_id' => $teamId,
            'team' => $competition->teamCompetitions->firstWhere('id', $teamId)?->team,
            'played' => 0,
            'won' => 0,
            'drawn' => 0,
            'lost' => 0,
            'goals_for' => 0,
            'goals_against' => 0,
            'goal_difference' => 0,
            'sets_for' => 0,
            'sets_against' => 0,
            'set_difference' => 0,
            'set_ratio' => 0.0,
            'set_ratio_display' => '0.000',
            'points_for' => 0,
            'points_against' => 0,
            'point_difference' => 0,
            'point_ratio' => 0.0,
            'point_ratio_display' => '0.000',
            'points' => 0,
        ]]);

        $matches = MatchGame::with(['ruleSet', 'sets'])
            ->where('competition_id', $competition->id)
            ->where('is_result_confirmed', true)
            ->when(
                $groupId !== null,
                fn ($query) => $query->where('group_id', $groupId),
                fn ($query) => $stageId !== null
                    ? $query->where('stage_id', $stageId)
                    : $query->whereHas('stage', fn ($stageQuery) => $stageQuery->where('stage_type', '!=', 'knockout')),
            )
            ->get();

        foreach ($matches as $match) {
            $homeId = $match->home_team_competition_id;
            $awayId = $match->away_team_competition_id;
            if (! isset($rows[$homeId]) || ! isset($rows[$awayId])) {
                continue;
            }

            $rule = $match->ruleSet ?: $activeRule;
            $homeRow = $rows[$homeId];
            $awayRow = $rows[$awayId];

            if ($isVolleyball) {
                [$homeRow, $awayRow] = $this->applyVolleyballMatch($match, $rule, $homeRow, $awayRow);
            } else {
                [$homeRow, $awayRow] = $this->applyGoalBasedMatch($match, $rule, $homeRow, $awayRow);
            }

            $rows->put($homeId, $homeRow);
            $rows->put($awayId, $awayRow);
        }

        $tiebreakerOrder = $this->resolveTiebreakerOrder($competition, $activeRule);

        return $rows->map(function (array $row): array {
            $row['goal_difference'] = $row['goals_for'] - $row['goals_against'];
            $row['set_difference'] = $row['sets_for'] - $row['sets_against'];
            $row['point_difference'] = $row['points_for'] - $row['points_against'];
            $row['set_ratio'] = $this->ratioMetric($row['sets_for'], $row['sets_against']);
            $row['set_ratio_display'] = $this->formatRatio($row['sets_for'], $row['sets_against']);
            $row['point_ratio'] = $this->ratioMetric($row['points_for'], $row['points_against']);
            $row['point_ratio_display'] = $this->formatRatio($row['points_for'], $row['points_against']);

            return $row;
        })->sort(fn (array $a, array $b): int => $this->compareRows($a, $b, $tiebreakerOrder))->values();
    }

    /**
     * Format standing rows ready for UI display components.
     *
     * @return array<int, array<string, int|string|float|null>>
     */
    public function tableRows(Competition $competition, ?int $groupId = null, ?int $limit = null): array
    {
        $calculated = $this->calculate($competition, $groupId);
        if ($limit !== null) {
            $calculated = $calculated->take($limit);
        }

        $eligibleTeams = $competition->teamCompetitions->whereIn('status', ['approved', 'active'])->keyBy('id');

        return $calculated
            ->values()
            ->map(fn (array $row, int $index): array => [
                'position' => $index + 1,
                'team' => $row['team']?->name ?? 'Tim',
                'logo' => $row['team']?->logo_path && $eligibleTeams->has($row['team_competition_id'])
                    ? route('public.teams.logo', $row['team_competition_id']) : null,
                'played' => (int) $row['played'],
                'won' => (int) $row['won'],
                'drawn' => (int) $row['drawn'],
                'lost' => (int) $row['lost'],
                'goals_for' => (int) $row['goals_for'],
                'goals_against' => (int) $row['goals_against'],
                'goal_difference' => (int) $row['goal_difference'],
                'sets_for' => (int) $row['sets_for'],
                'sets_against' => (int) $row['sets_against'],
                'set_ratio_display' => (string) $row['set_ratio_display'],
                'points_for' => (int) $row['points_for'],
                'points_against' => (int) $row['points_against'],
                'point_ratio_display' => (string) $row['point_ratio_display'],
                'points' => (int) $row['points'],
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $homeRow
     * @param  array<string, mixed>  $awayRow
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function applyGoalBasedMatch(MatchGame $match, ?CompetitionRuleSet $rule, array $homeRow, array $awayRow): array
    {
        $winPoints = (int) ($rule?->points_for_win ?? 3);
        $drawPoints = (int) ($rule?->points_for_draw ?? 1);
        $lossPoints = (int) ($rule?->points_for_loss ?? 0);

        $home = (int) $match->home_score;
        $away = (int) $match->away_score;

        $homeRow['played']++;
        $awayRow['played']++;
        $homeRow['goals_for'] += $home;
        $homeRow['goals_against'] += $away;
        $awayRow['goals_for'] += $away;
        $awayRow['goals_against'] += $home;

        if ($home === $away) {
            $homeRow['drawn']++;
            $awayRow['drawn']++;
            $homeRow['points'] += $drawPoints;
            $awayRow['points'] += $drawPoints;
        } elseif ($home > $away) {
            $homeRow['won']++;
            $awayRow['lost']++;
            $homeRow['points'] += $winPoints;
            $awayRow['points'] += $lossPoints;
        } else {
            $awayRow['won']++;
            $homeRow['lost']++;
            $awayRow['points'] += $winPoints;
            $homeRow['points'] += $lossPoints;
        }

        return [$homeRow, $awayRow];
    }

    /**
     * @param  array<string, mixed>  $homeRow
     * @param  array<string, mixed>  $awayRow
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function applyVolleyballMatch(MatchGame $match, ?CompetitionRuleSet $rule, array $homeRow, array $awayRow): array
    {
        $config = $rule?->sport_config ?? [];
        $bestOf = in_array($config['best_of'] ?? 5, [3, 5], true) ? (int) ($config['best_of'] ?? 5) : 5;
        $requiredWins = intdiv($bestOf, 2) + 1;

        $winStraight = (int) ($config['points_for_win_straight'] ?? $config['points_for_win'] ?? $rule?->points_for_win ?? 3);
        $lossStraight = (int) ($config['points_for_loss_straight'] ?? $config['points_for_loss'] ?? $rule?->points_for_loss ?? 0);
        $winDecider = (int) ($config['points_for_win_decider'] ?? 2);
        $lossDecider = (int) ($config['points_for_loss_decider'] ?? 1);

        $finishedSets = $match->sets->where('status', 'finished');
        if ($finishedSets->isNotEmpty()) {
            $homeSets = $finishedSets->filter(fn (MatchSet $set): bool => $set->home_points > $set->away_points)->count();
            $awaySets = $finishedSets->filter(fn (MatchSet $set): bool => $set->away_points > $set->home_points)->count();
            $homeRallyPoints = (int) $finishedSets->sum('home_points');
            $awayRallyPoints = (int) $finishedSets->sum('away_points');
        } else {
            $homeSets = (int) ($match->home_score ?? 0);
            $awaySets = (int) ($match->away_score ?? 0);
            $homeRallyPoints = 0;
            $awayRallyPoints = 0;
        }

        $homeRow['played']++;
        $awayRow['played']++;
        $homeRow['sets_for'] += $homeSets;
        $homeRow['sets_against'] += $awaySets;
        $awayRow['sets_for'] += $awaySets;
        $awayRow['sets_against'] += $homeSets;
        $homeRow['points_for'] += $homeRallyPoints;
        $homeRow['points_against'] += $awayRallyPoints;
        $awayRow['points_for'] += $awayRallyPoints;
        $awayRow['points_against'] += $homeRallyPoints;

        if ($homeSets > $awaySets) {
            $isDecider = $awaySets === ($requiredWins - 1);
            $homeRow['won']++;
            $awayRow['lost']++;
            $homeRow['points'] += $isDecider ? $winDecider : $winStraight;
            $awayRow['points'] += $isDecider ? $lossDecider : $lossStraight;
        } elseif ($awaySets > $homeSets) {
            $isDecider = $homeSets === ($requiredWins - 1);
            $awayRow['won']++;
            $homeRow['lost']++;
            $awayRow['points'] += $isDecider ? $winDecider : $winStraight;
            $homeRow['points'] += $isDecider ? $lossDecider : $lossStraight;
        } else {
            $homeRow['drawn']++;
            $awayRow['drawn']++;
        }

        return [$homeRow, $awayRow];
    }

    private function ratioMetric(int $for, int $against): ?float
    {
        if ($against === 0) {
            return $for > 0 ? null : 0.0;
        }

        return round($for / $against, 3);
    }

    private function formatRatio(int $for, int $against): string
    {
        if ($against === 0) {
            return $for > 0 ? '∞' : '0.000';
        }

        return number_format($for / $against, 3);
    }

    private function ratioSortValue(int $for, int $against): float
    {
        if ($against === 0) {
            return $for > 0 ? PHP_FLOAT_MAX : 0.0;
        }

        return $for / $against;
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private function compareTiebreaker(string $field, array $a, array $b): int
    {
        return match ($field) {
            'set_ratio' => $this->ratioSortValue((int) $b['sets_for'], (int) $b['sets_against'])
                <=> $this->ratioSortValue((int) $a['sets_for'], (int) $a['sets_against']),
            'point_ratio' => $this->ratioSortValue((int) $b['points_for'], (int) $b['points_against'])
                <=> $this->ratioSortValue((int) $a['points_for'], (int) $a['points_against']),
            'sets_difference' => ((int) $b['sets_for'] - (int) $b['sets_against'])
                <=> ((int) $a['sets_for'] - (int) $a['sets_against']),
            'points_difference' => ((int) $b['points_for'] - (int) $b['points_against'])
                <=> ((int) $a['points_for'] - (int) $a['points_against']),
            default => isset($a[$field], $b[$field]) ? ($b[$field] <=> $a[$field]) : 0,
        };
    }
}
