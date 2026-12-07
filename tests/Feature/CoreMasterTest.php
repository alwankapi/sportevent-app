<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Tests\TestCase;

class CoreMasterTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        return $user;
    }

    public function test_guest_and_unprivileged_user_cannot_read_or_write_masters(): void
    {
        foreach (['sports', 'events', 'teams', 'players'] as $resource) {
            $this->getJson('/admin/core/v1/'.$resource)->assertUnauthorized();
        }
        $this->actingAs(User::factory()->create());
        foreach (['sports', 'events', 'teams', 'players'] as $resource) {
            $this->getJson('/admin/core/v1/'.$resource)->assertForbidden();
            $this->postJson('/admin/core/v1/'.$resource, [])->assertForbidden();
        }
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_super_admin_can_create_read_update_archive_all_masters_without_deleting(): void
    {
        $this->actingAs($this->admin());
        $payloads = [
            'sports' => ['name' => 'Test Sport', 'code' => 'test_sport', 'scoring_model' => 'goal_based', 'is_active' => true],
            'events' => ['name' => 'Test Event', 'slug' => 'test-event', 'timezone' => 'Asia/Jakarta', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-02', 'status' => 'draft'],
            'teams' => ['name' => 'Test Team', 'slug' => 'test-team', 'status' => 'active'],
            'players' => ['full_name' => 'Test Player', 'status' => 'active'],
        ];
        foreach ($payloads as $resource => $payload) {
            $url = '/admin/core/v1/'.$resource;
            $id = $this->postJson($url, $payload + ['created_by' => 999, 'logo_path' => '../../bad', 'photo_path' => '../../bad'])->assertCreated()->json('data.id');
            $this->getJson($url)->assertOk()->assertJsonCount(1, 'data');
            $this->getJson($url.'/'.$id)->assertOk()->assertJsonPath('data.id', $id);
            $payload[$resource === 'players' ? 'full_name' : 'name'] = 'Changed';
            $this->putJson($url.'/'.$id, $payload)->assertOk();
            $this->postJson($url.'/'.$id.'/archive')->assertOk();
            $this->assertDatabaseHas($resource, ['id' => $id] + ($resource === 'sports' ? ['is_active' => false] : ['status' => 'archived']));
            $this->assertDatabaseHas('activity_logs', ['subject_id' => $id, 'action' => $resource.'.archive']);
            $this->deleteJson($url.'/'.$id)->assertMethodNotAllowed();
        }
        $this->assertDatabaseCount('activity_logs', 12);
        $this->assertDatabaseHas('events', ['created_by' => auth()->id(), 'logo_path' => null]);
        $this->assertDatabaseHas('players', ['photo_path' => null]);
    }

    public function test_event_assignment_scopes_list_detail_write_and_gate_and_revokes_immediately(): void
    {
        $this->admin();
        $user = User::factory()->create();
        $event = Event::factory()->create();
        $other = Event::factory()->create();
        $role = Role::where('code', 'event_admin')->firstOrFail();
        $role->permissions()->syncWithoutDetaching(Permission::whereIn('code', ['events.view', 'events.update', 'events.archive'])->pluck('id'));
        $assignment = EventUserAssignment::create(['event_id' => $event->id, 'user_id' => $user->id, 'role_id' => $role->id]);
        $this->actingAs($user);
        $this->getJson('/admin/core/v1/events')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $event->id);
        $this->getJson('/admin/core/v1/events/'.$other->id)->assertNotFound();
        $this->putJson('/admin/core/v1/events/'.$other->id, $other->toArray())->assertForbidden();
        $this->assertTrue(Gate::allows('update', $event));
        $this->assertFalse(Gate::allows('update', $other));
        $this->postJson('/admin/core/v1/events', [])->assertForbidden();
        $this->getJson('/admin/core/v1/players')->assertForbidden();
        $payload = ['name' => 'Scoped change', 'slug' => $event->slug, 'timezone' => 'Asia/Jakarta', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-02', 'status' => 'draft'];
        $this->putJson('/admin/core/v1/events/'.$event->id, $payload)->assertOk();
        $assignment->update(['status' => 'revoked']);
        $this->getJson('/admin/core/v1/events')->assertForbidden();
        $this->assertFalse(Gate::allows('update', $event));
    }

    public function test_expired_future_wrong_scope_and_plain_user_role_do_not_grant_event_access(): void
    {
        $this->admin();
        $this->freezeTime();
        $event = Event::factory()->create();
        $user = User::factory()->create();
        $role = Role::where('code', 'event_admin')->firstOrFail();
        $role->permissions()->syncWithoutDetaching([Permission::where('code', 'events.view')->firstOrFail()->id]);
        $user->roles()->attach($role);
        $this->actingAs($user)->getJson('/admin/core/v1/events')->assertForbidden();
        $assignment = EventUserAssignment::create(['event_id' => $event->id, 'user_id' => $user->id, 'role_id' => $role->id, 'ends_at' => now()]);
        $this->getJson('/admin/core/v1/events')->assertForbidden();
        $assignment->update(['ends_at' => null, 'starts_at' => now()->addMinute()]);
        $this->getJson('/admin/core/v1/events')->assertForbidden();
        $assignment->update(['starts_at' => null]);
        $role->update(['scope' => 'match']);
        $this->getJson('/admin/core/v1/events')->assertForbidden();
    }

    public function test_validation_uniqueness_lifecycle_and_audit_privacy(): void
    {
        $this->actingAs($this->admin());
        $payload = ['name' => 'Private event', 'slug' => 'private-event', 'timezone' => 'Asia/Jakarta', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-02', 'status' => 'draft', 'contact_email' => 'private@example.test'];
        $url = '/admin/core/v1/events';
        $this->postJson($url, array_replace($payload, ['ends_on' => '2026-01-01', 'timezone' => 'not-real', 'status' => 'unknown']))->assertUnprocessable()->assertJsonValidationErrors(['ends_on', 'timezone', 'status']);
        $this->assertDatabaseCount('events', 0);
        $id = $this->postJson($url, $payload)->assertCreated()->json('data.id');
        $this->postJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->putJson($url.'/'.$id, array_replace($payload, ['status' => 'completed']))->assertUnprocessable()->assertJsonValidationErrors('status');
        foreach (['published', 'ongoing', 'completed', 'archived'] as $status) {
            $this->putJson($url.'/'.$id, array_replace($payload, ['status' => $status]))->assertOk();
        }
        $this->assertNotNull(Event::findOrFail($id)->published_at);
        $this->putJson($url.'/'.$id, $payload)->assertUnprocessable();
        $this->assertStringNotContainsString('private@example.test', DB::table('activity_logs')->get()->toJson());
        $this->postJson('/admin/core/v1/players', ['full_name' => 'Same name', 'status' => 'active', 'date_of_birth' => '2999-01-01'])->assertUnprocessable()->assertJsonValidationErrors('date_of_birth');
        foreach ([1, 2] as $unused) {
            $this->postJson('/admin/core/v1/players', ['full_name' => 'Same name', 'status' => 'active'])->assertCreated();
        }
    }

    public function test_csrf_and_inactive_users_and_revoked_permission_block_writes(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $sport = Sport::factory()->create();
        $role = Role::where('code', 'super_admin')->firstOrFail();
        $role->permissions()->detach(Permission::where('code', 'sports.archive')->firstOrFail());
        $this->postJson('/admin/core/v1/sports/'.$sport->id.'/archive')->assertForbidden();
        $this->app['env'] = 'production';
        $this->postJson('/admin/core/v1/teams', [])->assertStatus(419);
        $this->app['env'] = 'testing';
        $admin->forceFill(['status' => 'inactive'])->save();
        $this->get('/admin/core/v1/events')->assertRedirect(route('login'))->assertSessionHasErrors('email');
    }

    public function test_audit_failure_rolls_back_master_write(): void
    {
        $this->actingAs($this->admin());
        DB::beforeExecuting(function (string $query): void {
            if (str_starts_with(strtolower(ltrim($query)), 'insert') && str_contains($query, 'activity_logs')) {
                throw new RuntimeException('audit unavailable');
            }
        });
        $this->postJson('/admin/core/v1/players', ['full_name' => 'Rollback player', 'status' => 'active'])->assertStatus(500);
        $this->assertDatabaseCount('players', 0);
    }

    public function test_duplicate_slugs_and_assignment_foreign_keys_are_database_enforced(): void
    {
        $team = Team::factory()->create();
        try {
            Team::factory()->create(['slug' => $team->slug]);
            $this->fail('Duplicate slug accepted');
        } catch (UniqueConstraintViolationException) {
            $this->addToAssertionCount(1);
        }
        try {
            EventUserAssignment::create(['event_id' => 999, 'user_id' => 999, 'role_id' => 999]);
            $this->fail('Invalid assignment accepted');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('FOREIGN KEY', $exception->getMessage());
        }
    }

    public function test_seed_is_idempotent_and_does_not_overwrite_existing_sports(): void
    {
        $this->seed(CoreMasterSeeder::class);
        Sport::where('code', 'football')->update(['name' => 'Custom name', 'is_active' => false]);
        $this->seed(CoreMasterSeeder::class);
        $this->assertDatabaseCount('sports', 3);
        $this->assertDatabaseHas('sports', ['code' => 'football', 'name' => 'Custom name', 'is_active' => false]);
    }

    public function test_create_validation_rejects_archived_on_create(): void
    {
        $this->actingAs($this->admin());
        foreach (['archived', 'ongoing', 'completed'] as $status) {
            $this->postJson('/admin/core/v1/events', ['name' => 'Bad Event', 'slug' => 'bad-event', 'timezone' => 'Asia/Jakarta', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-02', 'status' => $status])->assertUnprocessable()->assertJsonValidationErrors('status');
        }
        $this->postJson('/admin/core/v1/teams', ['name' => 'Archived Team', 'slug' => 'archived-team', 'status' => 'archived'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->postJson('/admin/core/v1/players', ['full_name' => 'Archived Player', 'status' => 'archived'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('players', 0);
    }

    public function test_slug_is_auto_generated_and_deduplicated_when_omitted_for_events_and_teams(): void
    {
        $this->actingAs($this->admin());

        $firstEventId = $this->postJson('/admin/core/v1/events', [
            'name' => 'Piala Kota 2027',
            'timezone' => 'Asia/Jakarta',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-01-02',
            'status' => 'draft',
        ])->assertCreated()->json('data.id');

        $secondEventId = $this->postJson('/admin/core/v1/events', [
            'name' => 'Piala Kota 2027',
            'slug' => '',
            'timezone' => 'Asia/Jakarta',
            'starts_on' => '2027-02-01',
            'ends_on' => '2027-02-02',
            'status' => 'draft',
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('events', ['id' => $firstEventId, 'slug' => 'piala-kota-2027']);
        $this->assertDatabaseHas('events', ['id' => $secondEventId, 'slug' => 'piala-kota-2027-2']);

        $firstTeamId = $this->postJson('/admin/core/v1/teams', [
            'name' => 'Garuda Muda',
            'status' => 'active',
        ])->assertCreated()->json('data.id');

        $secondTeamId = $this->postJson('/admin/core/v1/teams', [
            'name' => 'Garuda Muda',
            'status' => 'active',
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('teams', ['id' => $firstTeamId, 'slug' => 'garuda-muda']);
        $this->assertDatabaseHas('teams', ['id' => $secondTeamId, 'slug' => 'garuda-muda-2']);

        $this->putJson('/admin/core/v1/teams/'.$firstTeamId, [
            'name' => 'Garuda Muda',
            'slug' => null,
            'status' => 'active',
        ])->assertOk();
        $this->assertDatabaseHas('teams', ['id' => $firstTeamId, 'slug' => 'garuda-muda']);
    }
}
