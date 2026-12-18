<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Event;
use App\Models\Role;
use App\Models\Sport;
use App\Models\User;
use App\Support\RegistrationStatus;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationStatusDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_competition_status_reflects_registration_timing_in_admin_index(): void
    {
        $event = Event::factory()->create(['status' => 'published', 'published_at' => now()]);
        $sport = Sport::factory()->create();

        $open = Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi Terbuka',
            'status' => 'registration_open',
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addWeek(),
        ]);

        $upcoming = Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi Belum Dibuka',
            'status' => 'registration_open',
            'registration_opens_at' => now()->addDay(),
            'registration_closes_at' => now()->addWeek(),
        ]);

        $closed = Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi Ditutup',
            'status' => 'registration_open',
            'registration_opens_at' => now()->subWeeks(2),
            'registration_closes_at' => now()->subDay(),
        ]);

        $draft = Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi Draft',
            'status' => 'draft',
            'registration_opens_at' => null,
            'registration_closes_at' => null,
        ]);

        $this->assertSame(RegistrationStatus::Open, $open->registrationStatus());
        $this->assertSame(RegistrationStatus::Upcoming, $upcoming->registrationStatus());
        $this->assertSame(RegistrationStatus::Closed, $closed->registrationStatus());
        $this->assertSame(RegistrationStatus::Unavailable, $draft->registrationStatus());

        $this->actingAs($this->makeAdmin())
            ->get(route('internal.competitions.index'))
            ->assertOk()
            ->assertSee('Pendaftaran Dibuka')
            ->assertSee('Pendaftaran Belum Dibuka')
            ->assertSee('Pendaftaran Ditutup');
    }

    public function test_event_card_shows_closed_badge_when_all_registrations_closed(): void
    {
        $event = Event::factory()->create([
            'name' => 'Event Kompetisi Ditutup',
            'status' => 'published',
            'published_at' => now(),
            'starts_on' => now()->subWeek(),
            'ends_on' => now()->addWeek(),
        ]);
        $sport = Sport::factory()->create();

        Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'status' => 'registration_open',
            'registration_opens_at' => now()->subWeeks(2),
            'registration_closes_at' => now()->subDay(),
        ]);

        Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'status' => 'ongoing',
        ]);

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Event Kompetisi Ditutup')
            ->assertSee('Pendaftaran ditutup');
    }

    public function test_event_card_is_clickable_when_at_least_one_competition_open(): void
    {
        $event = Event::factory()->create([
            'name' => 'Event Aktif',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $sport = Sport::factory()->create();

        Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'status' => 'registration_open',
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addWeek(),
        ]);

        Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'status' => 'registration_open',
            'registration_opens_at' => now()->subWeeks(2),
            'registration_closes_at' => now()->subDay(),
        ]);

        $response = $this->get(route('public.home'))->assertOk();
        $response->assertSee('Event Aktif');
        $response->assertSee(route('public.events.registration', $event));
        $response->assertDontSee('Pendaftaran ditutup');
    }

    public function test_event_card_not_clickable_when_no_registration_open(): void
    {
        $event = Event::factory()->create([
            'name' => 'Event Tanpa Pendaftaran',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $sport = Sport::factory()->create();

        Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'status' => 'ongoing',
        ]);

        $response = $this->get(route('public.home'))->assertOk();
        $response->assertSee('Event Tanpa Pendaftaran');
        $response->assertDontSee(route('public.events.registration', $event));
    }

    private function makeAdmin(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        return $admin;
    }
}
