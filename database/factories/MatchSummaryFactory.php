<?php

namespace Database\Factories;

use App\Models\MatchGame;
use App\Models\MatchSummary;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MatchSummary>
 */
class MatchSummaryFactory extends Factory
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
            'version' => 1,
            'status' => 'draft',
            'snapshot' => [],
        ];
    }
}
