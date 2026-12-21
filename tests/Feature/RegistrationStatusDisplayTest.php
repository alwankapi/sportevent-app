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

        foreach (['public.home', 'public.event'] as $page) {
            $this->get(route($page))->assertOk()
                ->assertSee('Event Kompetisi Ditutup')
                ->assertSee('Pendaftaran ditutup')
                ->assertDontSee('Segera hadir')
                ->assertDontSee(route('public.events.registration', $event));
        }
    }

    public function test_event_card_is_clickable_when_at_least_one_competition_open(): void
    {
        $event = Event::factory()->create([
            'name' => 'Event Aktif',
            'starts_on' => now()->addWeeks(2),
            'ends_on' => now()->addWeeks(3),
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

        foreach (['public.home', 'public.event'] as $page) {
            $this->get(route($page))->assertOk()
                ->assertSee('Event Aktif')
                ->assertSee('Pendaftaran dibuka')
                ->assertDontSee('Segera hadir')
                ->assertSee(route('public.events.registration', $event));
        }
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

        foreach (['public.home', 'public.event'] as $page) {
            $this->get(route($page))->assertOk()
                ->assertSee('Event Tanpa Pendaftaran')
                ->assertSee('Pendaftaran belum tersedia')
                ->assertDontSee('Segera hadir')
                ->assertDontSee(route('public.events.registration', $event));
        }
    }

    private function makeAdmin(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        return $admin;
    }
}
