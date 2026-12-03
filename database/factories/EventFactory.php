<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Event> */
class EventFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->words(3, true), 'slug' => fake()->unique()->slug(), 'timezone' => 'Asia/Jakarta', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-02', 'status' => 'draft'];
    }
}
