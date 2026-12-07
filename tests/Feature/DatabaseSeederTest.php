<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Sport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_local_seeding_creates_reference_data_without_demo_records(): void
    {
        $this->seed();

        $this->assertTrue(Sport::where('code', 'football')->exists());
        $this->assertFalse(Event::where('slug', 'demo-liga-bananu-2026')->exists());
        $this->assertSame(0, User::count());
    }
}
