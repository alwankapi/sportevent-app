<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\CompetitionRuleSet;
use App\Models\GroupTeam;
use App\Models\MatchGame;
use Illuminate\Support\Collection;

class StandingEngine
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function calculate(Competition $competition, ?int $groupId = null): Collection
    {
        $competition->load(['teamCompetitions.team', 'sport']);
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
            'points' => 0,
        ]]);

        $matches = MatchGame::with('ruleSet')
            ->where('competition_id', $competition->id)
            ->where('is_result_confirmed', true)
            ->when($groupId !== null, fn ($query) => $query->where('group_id', $groupId))
            ->get();

        foreach ($matches as $match) {
            $homeId = $match->home_team_competition_id;
            $awayId = $match->away_team_competition_id;
            if (! isset($rows[$homeId]) || ! isset($rows[$awayId])) {
                continue;
            }

            $rule = $match->ruleSet ?: $activeRule;
            $winPoints = (int) ($rule?->points_for_win ?? 3);
            $drawPoints = (int) ($rule?->points_for_draw ?? 1);
            $lossPoints = (int) ($rule?->points_for_loss ?? 0);

            $home = (int) $match->home_score;
            $away = (int) $match->away_score;
            $homeRow = $rows[$homeId];
            $awayRow = $rows[$awayId];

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

            $rows->put($homeId, $homeRow);
            $rows->put($awayId, $awayRow);
        }

        return $rows->map(function (array $row): array {
            $row['goal_difference'] = $row['goals_for'] - $row['goals_against'];

            return $row;
        })->sort(function (array $a, array $b): int {
            foreach (['points', 'goal_difference', 'goals_for'] as $field) {
                $comparison = $b[$field] <=> $a[$field];
                if ($comparison !== 0) {
                    return $comparison;
                }
            }

            $nameComparison = strcasecmp((string) ($a['team']?->name ?? ''), (string) ($b['team']?->name ?? ''));

            return $nameComparison !== 0
                ? $nameComparison
                : ($a['team_competition_id'] <=> $b['team_competition_id']);
        })->values();
    }
}
