<?php

namespace Database\Factories;

use App\Models\MatchGame;
use App\Models\MatchPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MatchPeriod>
 */
class MatchPeriodFactory extends Factory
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
            'period_number' => 1,
        ];
    }
}
