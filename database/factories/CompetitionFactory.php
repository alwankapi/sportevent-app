<?php

namespace Database\Factories;

use App\Models\Competition;
use App\Models\Event;
use App\Models\Sport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Competition>
 */
class CompetitionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'sport_id' => Sport::factory(),
            'name' => 'Kompetisi '.fake()->words(2, true),
            'slug' => fake()->unique()->slug(),
            'format' => 'group_stage',
            'status' => 'draft',
        ];
    }

    public function registrationOpen(): static
    {
        return $this->state(fn (): array => [
            'event_id' => Event::factory()->state([
                'status' => 'published',
                'published_at' => now()->subDay(),
            ]),
            'sport_id' => Sport::factory()->state([
                'code' => 'football',
                'name' => 'Sepak Bola',
                'scoring_model' => 'goal_based',
                'is_active' => true,
            ]),
            'status' => 'registration_open',
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addWeek(),
        ]);
    }
}
