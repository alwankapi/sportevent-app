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

    public function test_standalone_competition_creates_its_own_draft_event_without_prior_setup(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $sport = Sport::factory()->create();

        $this->actingAs($admin)->get(route('internal.competitions.create'))
            ->assertOk()
            ->assertSee('Kompetisi mandiri')
            ->assertSee('Simpan Kompetisi');

        $response = $this->post(route('internal.competitions.store'), [
            'event_id' => 'standalone',
            'sport_id' => $sport->id,
            'name' => 'Piala Kampus',
            'starts_on' => '2027-05-10',
            'format' => 'knockout',
            'status' => 'registration_open',
        ]);

        $response->assertSessionHasNoErrors();
        $competition = Competition::sole();
        $response->assertRedirect(route('internal.competitions.structure', $competition))
            ->assertSessionHas('admin_active_event_id', $competition->event_id);
        $this->assertDatabaseHas('events', [
            'id' => $competition->event_id,
            'name' => 'Piala Kampus',
            'slug' => 'piala-kampus',
            'status' => 'draft',
            'published_at' => null,
            'created_by' => $admin->id,
        ]);
        $this->assertSame('2027-05-10', $competition->event->starts_on->toDateString());
        $this->assertSame('2027-05-10', $competition->event->ends_on->toDateString());
        $this->assertDatabaseHas('activity_logs', ['event_id' => $competition->event_id, 'action' => 'events.create']);
        $this->assertDatabaseHas('competition_rule_sets', ['id' => $competition->active_rule_set_id, 'competition_id' => $competition->id]);
    }

    public function test_standalone_competition_requires_valid_dates_before_creating_an_event(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $payload = [
            'event_id' => 'standalone',
            'sport_id' => Sport::factory()->create()->id,
            'name' => 'Piala Kampus',
            'format' => 'league',
            'status' => 'draft',
        ];

        $this->actingAs($admin)->post(route('internal.competitions.store'), $payload)
            ->assertSessionHasErrors(['starts_on' => 'Isi tanggal mulai kompetisi.']);
        $this->post(route('internal.competitions.store'), $payload + [
            'starts_on' => '2027-05-10', 'ends_on' => '2027-05-09',
        ])->assertSessionHasErrors(['ends_on' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.']);

        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('competitions', 0);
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
