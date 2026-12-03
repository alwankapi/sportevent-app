<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Event;
use App\Models\Sport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_registration_button_when_competitions_open(): void
    {
        $event = Event::factory()->create(['status' => 'published']);
        $sport = Sport::factory()->create();
        $comp = Competition::factory()->create([
            'name' => 'Kompetisi Futsal Putra',
            'slug' => 'futsal-putra',
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'status' => 'registration_open',
            'format' => 'group_stage',
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addWeek(),
        ]);

        $response = $this->get(route('public.home'));
        $response->assertOk();
        $response->assertSee('Daftarkan Tim');
        $response->assertSee($comp->name);
        $response->assertSee(route('public.registrations.create', $comp));
    }

    public function test_home_hides_registration_button_when_no_open_competitions(): void
    {
        $response = $this->get(route('public.home'));
        $response->assertOk();
        $response->assertDontSee('Daftarkan Tim');
    }
}
