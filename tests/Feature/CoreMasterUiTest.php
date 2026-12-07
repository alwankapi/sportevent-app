<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\Player;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Support\CoreAccess;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreMasterUiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        return $user;
    }

    public function test_all_master_forms_and_lists_render_and_writes_redirect(): void
    {
        $this->actingAs($this->admin());
        $payloads = [
            'sports' => ['name' => '<script>Sport</script>', 'code' => 'test_sport', 'scoring_model' => 'goal_based', 'is_active' => 1],
            'events' => ['name' => 'Event UI', 'slug' => 'event-ui', 'timezone' => 'Asia/Jakarta', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-02', 'status' => 'draft'],
            'teams' => ['name' => 'Team UI', 'slug' => 'team-ui', 'status' => 'active'],
            'players' => ['full_name' => 'Player UI', 'status' => 'active'],
        ];
        foreach ($payloads as $resource => $payload) {
            $url = '/admin/masters/'.$resource;
            $this->get($url)->assertOk()->assertSee('Belum ada data');
            $this->get($url.'/create')->assertOk()->assertSee('name="_token"', false)->assertSee('Simpan');
            $this->post($url, $payload)->assertRedirect($url)->assertSessionHas('status');
            $model = CoreAccess::MODELS[$resource]::firstOrFail();
            $this->get($url)->assertOk()
                ->assertSee($payload['name'] ?? $payload['full_name'])
                ->assertSee('>Aksi</th>', false)
                ->assertSee('popovertarget="master-actions-'.$resource.'-'.$model->id.'"', false)
                ->assertSee('id="master-actions-'.$resource.'-'.$model->id.'" popover="auto"', false)
                ->assertSee('Ubah')
                ->when($resource === 'events', fn ($response) => $response->assertSee('Pengaturan'))
                ->assertSee($resource === 'sports' ? 'Nonaktifkan' : 'Arsipkan')
                ->assertDontSee('>Tindakan</th>', false)
                ->assertDontSee('<script>Sport</script>', false);
            $this->get($url.'/'.$model->id.'/edit')->assertOk()->assertSee('name="_method"', false);
            $this->put($url.'/'.$model->id, $payload)->assertRedirect($url);
            $this->post($url.'/'.$model->id.'/archive')->assertSessionHasErrors('confirm_archive');
            $this->post($url.'/'.$model->id.'/archive', ['confirm_archive' => 1])->assertRedirect($url);
            $this->assertDatabaseHas($resource, ['id' => $model->id] + ($resource === 'sports' ? ['is_active' => false] : ['status' => 'archived']));
        }
    }

    public function test_team_and_player_lists_show_profiles_and_missing_values_without_private_email(): void
    {
        $this->actingAs($this->admin());
        Team::factory()->create([
            'short_name' => 'GRD',
            'organization_name' => '<script>Organisasi</script>',
            'city' => 'Bandung',
            'founded_year' => 2005,
            'contact_email' => 'private-team@example.com',
            'contact_phone' => '081234567890',
        ]);
        Team::factory()->create();
        Player::factory()->create([
            'nationality' => 'Indonesia',
            'date_of_birth' => '2001-08-17',
            'external_reference' => 'private-player-reference',
        ]);
        Player::factory()->create();

        $this->get('/admin/masters/teams')->assertOk()
            ->assertSee('Kontak manajer')->assertSee('Organisasi')->assertSee('Kota')
            ->assertSee('081234567890')->assertSee('<script>Organisasi</script>')->assertSee('Bandung')
            ->assertDontSee('Nama singkat')->assertDontSee('Tahun berdiri')->assertDontSee('GRD')
            ->assertSee('>-</td>', false)->assertDontSee('Belum diisi')->assertDontSee('<script>Organisasi</script>', false)
            ->assertDontSee('private-team@example.com');
        $this->get('/admin/masters/players')->assertOk()
            ->assertSee('Kewarganegaraan')->assertSee('Tanggal lahir')->assertSee('(privat)')
            ->assertSee('Indonesia')->assertSee('17/08/2001')->assertSee('>-</td>', false)->assertDontSee('Belum diisi')
            ->assertDontSee('private-player-reference')->assertDontSee('Tahun berdiri');
    }

    public function test_validation_preserves_input_and_renders_linked_errors(): void
    {
        $this->actingAs($this->admin());
        $response = $this->from('/admin/masters/teams/create')->post('/admin/masters/teams', ['name' => 'Retained name', 'slug' => 'Invalid Slug', 'status' => 'active']);
        $response->assertRedirect('/admin/masters/teams/create')->assertSessionHasErrors('slug')->assertSessionHasInput('name', 'Retained name');
        // Test assertions rehydrate JSON session errors; serialize before the next request.
        session()->reflash();
        session()->save();
        $this->get('/admin/masters/teams/create')->assertOk()->assertSee('Retained name')->assertSee('data-form-errors', false)->assertSee('href="#slug"', false)->assertSee('aria-invalid="true"', false)->assertSee('slug-error', false);
        $this->assertDatabaseCount('teams', 0);
    }

    public function test_ui_denies_guests_and_users_without_permissions(): void
    {
        $this->get('/admin/masters/teams')->assertRedirect('/login');
        $this->actingAs(User::factory()->create());
        $team = Team::factory()->create();
        foreach (['/admin/masters/teams', '/admin/masters/teams/create', '/admin/masters/teams/'.$team->id.'/edit'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/admin/masters/teams', [])->assertForbidden();
        $this->put('/admin/masters/teams/'.$team->id, [])->assertForbidden();
        $this->post('/admin/masters/teams/'.$team->id.'/archive', ['confirm_archive' => 1])->assertForbidden();
    }

    public function test_event_admin_sees_only_assigned_events_and_no_global_master_navigation(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $assigned = Event::factory()->create(['name' => 'Assigned event']);
        $other = Event::factory()->create(['name' => 'Private other event']);
        EventUserAssignment::create(['user_id' => $user->id, 'event_id' => $assigned->id, 'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id]);
        $this->actingAs($user)->get('/admin/masters/events')->assertOk()->assertSee('Assigned event')->assertDontSee('Private other event')->assertDontSee('/admin/masters/teams', false)->assertDontSee('/admin/masters/events/create', false);
        $this->get('/admin/masters/events/'.$assigned->id.'/edit')->assertOk();
        $this->get('/admin/masters/events/'.$other->id.'/edit')->assertNotFound();
        $this->get('/admin/masters/events/create')->assertForbidden();
    }

    public function test_create_forms_hide_archived_expose_status_hints_and_reject_archived_submission(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/masters/events/create')
            ->assertOk()
            ->assertSee('popovertarget="admin-menu"', false)
            ->assertSee('aria-describedby="status-hint"', false)
            ->assertSee('id="status-hint"', false)
            ->assertSee('value="draft"', false)
            ->assertSee('value="published"', false)
            ->assertDontSee('value="archived"', false)
            ->assertDontSee('value="ongoing"', false)
            ->assertDontSee('value="completed"', false);

        foreach (['teams', 'players'] as $resource) {
            $this->get('/admin/masters/'.$resource.'/create')
                ->assertOk()
                ->assertSee('aria-describedby="status-hint"', false)
                ->assertSee('id="status-hint"', false)
                ->assertSee('value="active"', false)
                ->assertDontSee('value="archived"', false);
        }

        $this->post('/admin/masters/events', ['name' => 'Event Arsip', 'slug' => 'event-arsip', 'timezone' => 'Asia/Jakarta', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-02', 'status' => 'archived'])->assertSessionHasErrors('status');
        $this->post('/admin/masters/teams', ['name' => 'Tim Arsip', 'slug' => 'tim-arsip', 'status' => 'archived'])->assertSessionHasErrors('status');
        $this->post('/admin/masters/players', ['full_name' => 'Pemain Arsip', 'status' => 'archived'])->assertSessionHasErrors('status');
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('players', 0);
    }

    public function test_ui_forms_allow_empty_slug_and_generate_it_from_name(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/masters/events', [
            'name' => 'Turnamen Musim Panas',
            'slug' => '',
            'timezone' => 'Asia/Jakarta',
            'starts_on' => '2027-06-01',
            'ends_on' => '2027-06-05',
            'status' => 'draft',
        ])->assertRedirect('/admin/masters/events')->assertSessionHas('status');

        $this->post('/admin/masters/teams', [
            'name' => 'Rajawali FC',
            'slug' => '',
            'status' => 'active',
        ])->assertRedirect('/admin/masters/teams')->assertSessionHas('status');

        $this->assertDatabaseHas('events', ['name' => 'Turnamen Musim Panas', 'slug' => 'turnamen-musim-panas']);
        $this->assertDatabaseHas('teams', ['name' => 'Rajawali FC', 'slug' => 'rajawali-fc']);
    }
}
