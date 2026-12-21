<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Sport;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_and_unprivileged_users_cannot_access_competition_management(): void
    {
        $event = Event::factory()->create(['name' => 'Event Publik Uji']);
        $sport = Sport::factory()->create();
        $competition = Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Rahasia',
        ]);

        $this->get(route('internal.competitions.index'))->assertRedirect(route('login'));
        $this->get(route('internal.competitions.create'))->assertRedirect(route('login'));
        $this->post(route('internal.competitions.store'), [])->assertRedirect(route('login'));
        $this->get(route('internal.competitions.edit', $competition))->assertRedirect(route('login'));
        $this->put(route('internal.competitions.update', $competition), [])->assertRedirect(route('login'));

        $plainUser = User::factory()->create(['status' => 'active']);
        $this->actingAs($plainUser);
        $this->get(route('internal.competitions.index'))->assertForbidden();
        $this->get(route('internal.competitions.create'))->assertForbidden();
        $this->post(route('internal.competitions.store'), [
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi Ilegal',
            'format' => 'group_stage',
            'status' => 'draft',
        ])->assertForbidden();
        $this->get(route('internal.competitions.edit', $competition))->assertForbidden();
        $this->put(route('internal.competitions.update', $competition), [
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Diubah Ilegal',
            'format' => 'group_stage',
            'status' => 'draft',
        ])->assertForbidden();

        $this->assertDatabaseMissing('competitions', ['name' => 'Kompetisi Ilegal']);
        $this->assertSame('Liga Rahasia', $competition->fresh()->name);
    }

    public function test_event_admin_only_views_creates_and_updates_competitions_in_assigned_event(): void
    {
        $eventA = Event::factory()->create(['name' => 'Event Resmi A', 'status' => 'published']);
        $eventB = Event::factory()->create(['name' => 'Event Orang Lain B', 'status' => 'published']);
        $sport = Sport::factory()->create(['is_active' => true]);

        $competitionA = Competition::factory()->create([
            'event_id' => $eventA->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi Milik A',
            'slug' => 'kompetisi-milik-a',
        ]);
        $competitionB = Competition::factory()->create([
            'event_id' => $eventB->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi Milik B',
            'slug' => 'kompetisi-milik-b',
        ]);

        $eventAdmin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $eventA->id,
            'user_id' => $eventAdmin->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
            'status' => 'active',
        ]);

        $this->actingAs($eventAdmin);

        // Index only lists Event A competitions
        $this->get(route('internal.competitions.index'))
            ->assertOk()
            ->assertSee('Kompetisi Milik A')
            ->assertDontSee('Kompetisi Milik B');

        // Create form only exposes Event A
        $this->get(route('internal.competitions.create'))
            ->assertOk()
            ->assertSee('Event Resmi A')
            ->assertDontSee('Event Orang Lain B');

        // Store succeeds for assigned Event A and creates audit log
        $this->post(route('internal.competitions.store'), [
            'event_id' => $eventA->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi Baru A',
            'slug' => 'kompetisi-baru-a',
            'format' => 'league',
            'status' => 'draft',
        ])->assertRedirect();

        $created = Competition::where('slug', 'kompetisi-baru-a')->firstOrFail();
        $this->assertSame($eventA->id, $created->event_id);
        $this->assertDatabaseHas('activity_logs', [
            'actor_user_id' => $eventAdmin->id,
            'event_id' => $eventA->id,
            'action' => 'competition.created',
            'subject_type' => 'competition',
            'subject_id' => $created->id,
        ]);

        // Store rejected (403) when targeting unassigned Event B
        $this->post(route('internal.competitions.store'), [
            'event_id' => $eventB->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi Susupan B',
            'slug' => 'kompetisi-susupan-b',
            'format' => 'league',
            'status' => 'draft',
        ])->assertForbidden();
        $this->assertDatabaseMissing('competitions', ['slug' => 'kompetisi-susupan-b']);

        // Edit/update succeeds for Event A
        $this->get(route('internal.competitions.edit', $competitionA))
            ->assertOk()
            ->assertSee('Event Resmi A')
            ->assertDontSee('Event Orang Lain B');

        $this->put(route('internal.competitions.update', $competitionA), [
            'event_id' => $eventA->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi Milik A Revisi',
            'slug' => $competitionA->slug,
            'format' => 'knockout',
            'status' => 'ongoing',
        ])->assertRedirect(route('internal.competitions.index'));

        $this->assertSame('Kompetisi Milik A Revisi', $competitionA->fresh()->name);
        $this->assertDatabaseHas('activity_logs', [
            'actor_user_id' => $eventAdmin->id,
            'event_id' => $eventA->id,
            'action' => 'competition.updated',
            'subject_type' => 'competition',
            'subject_id' => $competitionA->id,
        ]);

        // Cross-event edit/update/move/structure/matches for Event B are forbidden (403)
        $this->get(route('internal.competitions.edit', $competitionB))->assertForbidden();
        $this->put(route('internal.competitions.update', $competitionB), [
            'event_id' => $eventB->id,
            'sport_id' => $sport->id,
            'name' => 'Dibajak',
            'slug' => $competitionB->slug,
            'format' => 'league',
            'status' => 'draft',
        ])->assertForbidden();
        $this->assertSame('Kompetisi Milik B', $competitionB->fresh()->name);

        // Moving Event A competition to unassigned Event B is also forbidden (403)
        $this->put(route('internal.competitions.update', $competitionA), [
            'event_id' => $eventB->id,
            'sport_id' => $sport->id,
            'name' => 'Dipindah ke B',
            'slug' => $competitionA->slug,
            'format' => 'knockout',
            'status' => 'ongoing',
        ])->assertForbidden();
        $this->assertSame($eventA->id, $competitionA->fresh()->event_id);

        $this->get(route('internal.competitions.structure', $competitionB))->assertForbidden();
        $this->post(route('internal.competitions.stages.store', $competitionB), [
            'name' => 'Tahap B',
            'stage_type' => 'group',
            'sort_order' => 1,
        ])->assertForbidden();
        $this->get(route('internal.competitions.matches.index', $competitionB))->assertForbidden();
    }

    public function test_revoked_expired_future_wrong_scope_and_plain_role_lose_competition_access_immediately(): void
    {
        $this->freezeTime();
        $event = Event::factory()->create(['status' => 'published']);
        $sport = Sport::factory()->create(['is_active' => true]);
        $competition = Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
        ]);

        $user = User::factory()->create(['status' => 'active']);
        $eventAdminRole = Role::where('code', 'event_admin')->firstOrFail();

        // Plain user_roles without EventUserAssignment must not grant event competition access
        $user->roles()->attach($eventAdminRole);
        $this->actingAs($user)->get(route('internal.competitions.index'))->assertForbidden();
        $this->get(route('internal.competitions.edit', $competition))->assertForbidden();

        // Active assignment grants access
        $assignment = EventUserAssignment::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'role_id' => $eventAdminRole->id,
            'status' => 'active',
        ]);
        $this->get(route('internal.competitions.index'))->assertOk();
        $this->get(route('internal.competitions.edit', $competition))->assertOk();

        // Expired assignment blocks immediately
        $assignment->update(['ends_at' => now()]);
        $this->get(route('internal.competitions.index'))->assertForbidden();
        $this->get(route('internal.competitions.edit', $competition))->assertForbidden();

        // Future assignment blocks immediately
        $assignment->update(['ends_at' => null, 'starts_at' => now()->addMinute()]);
        $this->get(route('internal.competitions.index'))->assertForbidden();

        // Revoked assignment blocks immediately
        $assignment->update(['starts_at' => null, 'status' => 'revoked']);
        $this->get(route('internal.competitions.index'))->assertForbidden();

        // Wrong scope role blocks even with active assignment
        $assignment->update(['status' => 'active']);
        $eventAdminRole->update(['scope' => 'match']);
        $this->get(route('internal.competitions.index'))->assertForbidden();
    }

    public function test_read_only_competition_viewer_can_list_assigned_event_only_without_write_access(): void
    {
        $eventA = Event::factory()->create(['name' => 'Event Viewer A']);
        $eventB = Event::factory()->create(['name' => 'Event Viewer B']);
        $sport = Sport::factory()->create();

        $competitionA = Competition::factory()->create([
            'event_id' => $eventA->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi Terbaca A',
        ]);
        Competition::factory()->create([
            'event_id' => $eventB->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi Tersembunyi B',
        ]);

        $viewerRole = Role::create([
            'code' => 'competition_viewer',
            'name' => 'Competition Viewer',
            'scope' => 'event',
        ]);
        $viewerRole->permissions()->attach(Permission::where('code', 'competitions.view')->firstOrFail());

        $viewer = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $eventA->id,
            'user_id' => $viewer->id,
            'role_id' => $viewerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($viewer);

        $this->get(route('internal.competitions.index'))
            ->assertOk()
            ->assertSee('Kompetisi Terbaca A')
            ->assertDontSee('Kompetisi Tersembunyi B')
            ->assertDontSee('+ Tambah Kompetisi')
            ->assertDontSee(route('internal.competitions.edit', $competitionA), false);

        $this->get(route('internal.competitions.structure', $competitionA))
            ->assertOk()
            ->assertDontSee('Edit Kompetisi');

        $this->get(route('internal.competitions.create'))->assertForbidden();
        $this->post(route('internal.competitions.store'), [
            'event_id' => $eventA->id,
            'sport_id' => $sport->id,
            'name' => 'Gagal Buat',
            'format' => 'league',
            'status' => 'draft',
        ])->assertForbidden();
        $this->get(route('internal.competitions.edit', $competitionA))->assertForbidden();
        $this->put(route('internal.competitions.update', $competitionA), [
            'event_id' => $eventA->id,
            'sport_id' => $sport->id,
            'name' => 'Gagal Ubah',
            'format' => 'league',
            'status' => 'draft',
        ])->assertForbidden();
    }

    public function test_event_assignment_does_not_allow_standalone_competition_creation(): void
    {
        $admin = User::factory()->create(['status' => 'active']);
        $sport = Sport::factory()->create();
        EventUserAssignment::create([
            'user_id' => $admin->id,
            'event_id' => Event::factory()->create()->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
        ]);

        $this->actingAs($admin)->get(route('internal.competitions.create'))
            ->assertOk()->assertDontSee('Kompetisi mandiri')
            ->assertDontSee(route('internal.masters.create', 'events'), false);
        $this->post(route('internal.competitions.store'), [
            'event_id' => 'standalone',
            'sport_id' => $sport->id,
            'name' => 'Piala Kampus',
            'starts_on' => '2027-05-10',
            'format' => 'league',
            'status' => 'draft',
        ])->assertSessionHasErrors('event_id');

        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseCount('competitions', 0);
    }

    public function test_event_creator_without_competition_permission_cannot_use_shortcut(): void
    {
        $creator = User::factory()->create(['status' => 'active']);
        $role = Role::where('code', 'super_admin')->firstOrFail();
        $role->permissions()->detach(Permission::where('code', 'competitions.create')->firstOrFail());
        $creator->roles()->attach($role);

        $this->actingAs($creator)->get(route('internal.masters.create', 'events'))
            ->assertOk()->assertDontSee('Simpan & Tambah Kompetisi');
        $this->post(route('internal.masters.store', 'events'), [
            'name' => 'Piala Kampus', 'timezone' => 'Asia/Jakarta', 'status' => 'draft',
            'starts_on' => '2027-05-10', 'ends_on' => '2027-05-10', 'add_competition' => '1',
        ])->assertForbidden();
        $this->assertDatabaseCount('events', 0);
    }

    public function test_cannot_create_competition_in_archived_event(): void
    {
        $archivedEvent = Event::factory()->create(['status' => 'archived']);
        $sport = Sport::factory()->create(['is_active' => true]);

        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        $this->actingAs($superAdmin)
            ->post(route('internal.competitions.store'), [
                'event_id' => $archivedEvent->id,
                'sport_id' => $sport->id,
                'name' => 'Kompetisi Arsip',
                'slug' => 'kompetisi-arsip',
                'format' => 'group_stage',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors('event_id');

        $this->assertDatabaseMissing('competitions', ['slug' => 'kompetisi-arsip']);

        $competition = Competition::factory()->for($archivedEvent)->for($sport)->create();
        $this->put(route('internal.competitions.update', $competition), [
            'event_id' => $archivedEvent->id, 'sport_id' => $sport->id,
            'name' => 'Perubahan', 'format' => 'league', 'status' => 'ongoing',
        ])->assertSessionHasErrors(['event_id' => 'Pilih event yang tersedia.']);
        $this->assertSame('draft', $competition->refresh()->status);
    }

    public function test_competition_name_in_index_links_directly_to_structure(): void
    {
        $event = Event::factory()->create();
        $sport = Sport::factory()->create();
        $competition = Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Futsal Kampus',
        ]);

        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        $response = $this->actingAs($superAdmin)
            ->get(route('internal.competitions.index'))
            ->assertOk();

        $structureUrl = preg_quote(route('internal.competitions.structure', $competition), '/');
        $this->assertMatchesRegularExpression(
            '/<th\b[^>]*scope="row"[^>]*>.*?<a\b[^>]*href="'.$structureUrl.'"[^>]*>.*?Liga Futsal Kampus.*?<\/a>.*?<\/th>/s',
            $response->getContent()
        );
    }
}
