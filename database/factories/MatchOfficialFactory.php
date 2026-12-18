<?php

namespace Database\Factories;

use App\Models\MatchGame;
use App\Models\MatchOfficial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MatchOfficial>
 */
class MatchOfficialFactory extends Factory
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
            'role' => 'referee',
            'name' => fake()->name(),
        ];
    }
}
