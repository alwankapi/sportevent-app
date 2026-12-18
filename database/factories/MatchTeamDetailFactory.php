<?php

namespace Database\Factories;

use App\Models\MatchGame;
use App\Models\MatchTeamDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MatchTeamDetail>
 */
class MatchTeamDetailFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'match_id' => MatchGame::factory(),
            'team_competition_id' => fn (array $attributes) => MatchGame::findOrFail($attributes['match_id'])->home_team_competition_id,
        ];
    }
}
