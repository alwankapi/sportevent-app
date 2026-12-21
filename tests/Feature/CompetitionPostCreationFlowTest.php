<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\Role;
use App\Models\Sport;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionPostCreationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_stays_closed_until_admin_publishes_the_new_event(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $sport = Sport::factory()->create();

        $this->actingAs($admin)->get(route('internal.competitions.create'))
            ->assertOk()->assertSee('Buat event terlebih dahulu')
            ->assertSee(route('internal.masters.create', 'events'), false)
            ->assertDontSee('Simpan Kompetisi');
        $this->get(route('internal.masters.create', 'events'))->assertOk()->assertSee('Simpan & Tambah Kompetisi');

        $previous = Event::factory()->create();
        $response = $this->withSession(['admin_active_event_id' => $previous->id])
            ->post(route('internal.masters.store', 'events'), [
                'name' => 'Piala Kampus', 'timezone' => 'Asia/Jakarta', 'status' => 'draft',
                'starts_on' => '2027-05-10', 'ends_on' => '2027-05-10', 'add_competition' => '1',
            ]);
        $response->assertSessionHasNoErrors()->assertRedirect(route('internal.competitions.create'));
        $event = Event::where('slug', 'piala-kampus')->sole();
        $response->assertSessionHas('admin_active_event_id', $event->id);
        $this->get(route('internal.competitions.create'))->assertOk()
            ->assertSee('value="'.$event->id.'" selected', false)
            ->assertSee('Event masih draft')->assertDontSee('Kompetisi mandiri');

        $this->freezeTime();
        $response = $this->post(route('internal.competitions.store'), [
            'event_id' => $event->id, 'sport_id' => $sport->id, 'name' => 'Futsal Putra',
            'format' => 'knockout', 'status' => 'registration_open',
            'registration_opens_at' => now()->subDay()->format('Y-m-d\TH:i'),
            'registration_closes_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ]);

        $competition = Competition::sole();
        $response->assertRedirect(route('internal.competitions.structure', $competition));
        $this->assertSame($event->id, $competition->event_id);
        $this->assertFalse($competition->isRegistrationOpen());
        $this->assertDatabaseCount('events', 2);
        $this->assertDatabaseHas('events', ['id' => $event->id, 'status' => 'draft', 'published_at' => null]);
        $this->assertDatabaseHas('competition_rule_sets', ['id' => $competition->active_rule_set_id, 'competition_id' => $competition->id]);
        $this->get(route('internal.competitions.structure', $competition))->assertOk()
            ->assertSee('Event masih draft')->assertSee(route('internal.masters.edit', ['events', $event->id]), false);
        $this->get(route('internal.competitions.index'))->assertOk()->assertSee('Menunggu publikasi event');
        $this->get(route('public.events.registration', $event))->assertNotFound();
        $this->assertFalse(Competition::publiclyVisible()->whereKey($competition->id)->exists());

        $this->put(route('internal.masters.update', ['events', $event->id]), [
            'name' => $event->name, 'timezone' => 'Asia/Jakarta', 'status' => 'published',
            'starts_on' => '2027-05-10', 'ends_on' => '2027-05-10',
        ])->assertSessionHasNoErrors()->assertRedirect(route('internal.masters.index', 'events'));
        $this->assertTrue(Competition::publiclyVisible()->whereKey($competition->id)->exists());
        $this->get(route('public.events.registration', $event))
            ->assertRedirect(route('public.registrations.create', $competition));
        $this->assertTrue($competition->fresh()->isRegistrationOpen());
        $this->travelTo($competition->registration_closes_at);
        $this->assertFalse($competition->fresh()->isRegistrationOpen());
    }

    public function test_competition_requires_existing_event_even_for_super_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $payload = [
            'sport_id' => Sport::factory()->create()->id,
            'name' => 'Piala Kampus',
            'format' => 'league',
            'status' => 'draft',
        ];

        $this->actingAs($admin)->post(route('internal.competitions.store'), $payload)
            ->assertSessionHasErrors(['event_id' => 'Pilih event terlebih dahulu.']);
        $this->post(route('internal.competitions.store'), $payload + [
            'event_id' => 'standalone', 'starts_on' => '2027-05-10',
        ])->assertSessionHasErrors(['event_id' => 'Pilih event yang tersedia.']);

        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('competitions', 0);
    }

    public function test_open_registration_requires_a_complete_ordered_window_on_create_and_update(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $payload = [
            'event_id' => Event::factory()->create()->id,
            'sport_id' => Sport::factory()->create()->id,
            'name' => 'Liga Kampus', 'format' => 'league', 'status' => 'registration_open',
        ];
        $errors = [
            'registration_opens_at' => 'Isi waktu buka pendaftaran.',
            'registration_closes_at' => 'Isi waktu tutup pendaftaran.',
        ];

        $this->actingAs($admin)->post(route('internal.competitions.store'), $payload)->assertSessionHasErrors($errors);
        $this->post(route('internal.competitions.store'), $payload + [
            'registration_opens_at' => '2027-01-01T09:00', 'registration_closes_at' => '2027-01-01T09:00',
        ])->assertSessionHasErrors(['registration_closes_at' => 'Waktu tutup harus setelah waktu buka pendaftaran.']);
        $this->assertDatabaseCount('competitions', 0);

        $competition = Competition::factory()->create(['status' => 'draft'] + $payload);
        $this->put(route('internal.competitions.update', $competition), $payload + [
            'registration_opens_at' => '', 'registration_closes_at' => '',
        ])->assertSessionHasErrors($errors);
        $this->assertSame('draft', $competition->refresh()->status);
    }

    public function test_successful_competition_creation_offers_separate_event_assignments(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $event = Event::factory()->create();
        $sport = Sport::factory()->create();

        $response = $this->actingAs($admin)->post(route('internal.competitions.store'), [
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Utama',
            'slug' => 'liga-utama',
            'description' => 'Kompetisi uji alur pembuatan.',
            'format' => 'group_stage',
            'status' => 'draft',
        ]);
        $competition = Competition::where('slug', 'liga-utama')->firstOrFail();

        $response
            ->assertRedirect(route('internal.competitions.structure', $competition))
            ->assertSessionHas('status', 'Kompetisi berhasil ditambahkan.')
            ->assertSessionHas('competition_created', true);
        $this->assertDatabaseHas('competitions', [
            'id' => $competition->id,
            'event_id' => $event->id,
            'sport_id' => $sport->id,
        ]);

        $this->get(route('internal.competitions.structure', $competition))
            ->assertOk()
            ->assertSee('Penugasan event dikelola terpisah')
            ->assertSee(route('internal.event-assignments.index'), false);
    }

    public function test_event_admin_without_user_listing_permission_does_not_see_assignment_option(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $event = Event::factory()->create();
        $sport = Sport::factory()->create();
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Event',
            'slug' => 'liga-event',
            'format' => 'group_stage',
            'status' => 'draft',
        ]);
        $eventAdmin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $event->id,
            'user_id' => $eventAdmin->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
        ]);

        $this->actingAs($eventAdmin)
            ->withSession(['competition_created' => true])
            ->get(route('internal.competitions.structure', $competition))
            ->assertOk()
            ->assertDontSee(route('internal.event-assignments.index'), false);
    }
}
