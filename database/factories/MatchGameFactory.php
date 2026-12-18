<?php

namespace Database\Factories;

use App\Models\Competition;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\MatchGame;
use App\Models\Team;
use App\Models\TeamCompetition;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MatchGame> */
class MatchGameFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'competition_id' => Competition::factory(),
            'stage_id' => fn (array $attributes) => CompetitionStage::factory()->create([
                'competition_id' => $attributes['competition_id'],
                'name' => 'Penyisihan',
                'stage_type' => 'group',
            ])->id,
            'rule_set_id' => fn (array $attributes) => CompetitionRuleSet::firstOrCreate([
                'competition_id' => $attributes['competition_id'],
                'version' => 1,
            ], ['status' => 'active'])->id,
            'home_team_competition_id' => fn (array $attributes) => TeamCompetition::factory()->create([
                'competition_id' => $attributes['competition_id'],
                'team_id' => Team::factory(),
                'status' => 'active',
            ])->id,
            'away_team_competition_id' => fn (array $attributes) => TeamCompetition::factory()->create([
                'competition_id' => $attributes['competition_id'],
                'team_id' => Team::factory(),
                'status' => 'active',
            ])->id,
            'status' => 'scheduled',
        ];
    }
}
