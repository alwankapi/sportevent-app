<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_super_admin_can_access_dashboard(): void
    {
        $superAdminRole = Role::where('code', 'super_admin')->first();
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->attach($superAdminRole->id);

        $response = $this->actingAs($user)->get(route('internal.dashboard'));

        $response->assertOk();
    }

    public function test_user_without_permission_cannot_access_dashboard(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        $response = $this->actingAs($user)->get(route('internal.dashboard'));

        $response->assertForbidden();
    }

    public function test_event_admin_role_cannot_access_platform_dashboard(): void
    {
        $eventAdminRole = Role::where('code', 'event_admin')->first();
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->attach($eventAdminRole->id);

        $response = $this->actingAs($user)->get(route('internal.dashboard'));

        $response->assertForbidden();
    }

    public function test_has_role_checks_active_status_and_platform_scope(): void
    {
        $superAdminRole = Role::where('code', 'super_admin')->first();
        $eventAdminRole = Role::where('code', 'event_admin')->first();
        $user = User::factory()->create(['status' => 'active']);

        $user->roles()->attach($superAdminRole->id);
        $this->assertTrue($user->hasRole('super_admin'));

        $user->roles()->attach($eventAdminRole->id);
        $this->assertFalse($user->hasRole('event_admin'));

        $user->forceFill(['status' => 'inactive'])->save();
        $this->assertFalse($user->fresh()->hasRole('super_admin'));
    }

    public function test_has_permission_checks_active_status_and_platform_scope(): void
    {
        $superAdminRole = Role::where('code', 'super_admin')->first();
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->attach($superAdminRole->id);

        $this->assertTrue($user->hasPermission('platform.dashboard.view'));

        $user->forceFill(['status' => 'inactive'])->save();
        $this->assertFalse($user->fresh()->hasPermission('platform.dashboard.view'));
    }

    public function test_super_admin_has_assigned_permissions(): void
    {
        $superAdminRole = Role::where('code', 'super_admin')->first();

        $this->assertTrue($superAdminRole->permissions()->where('code', 'platform.dashboard.view')->exists());
        $this->assertTrue($superAdminRole->permissions()->where('code', 'users.view')->exists());
        $this->assertTrue($superAdminRole->permissions()->where('code', 'users.create')->exists());
    }

    public function test_csrf_protection_on_logout(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        $this->app['env'] = 'production'; // Exercise real CSRF middleware, normally bypassed by test mode.
        $response = $this->actingAs($user)->post('/logout');

        $response->assertStatus(419);
    }

    public function test_revocation_and_permission_removal_take_effect_without_cached_roles(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $this->actingAs($user);
        $role = Role::where('code', 'super_admin')->firstOrFail();
        $user->roles()->attach($role);
        $this->actingAs($user)->get('/admin')->assertOk();
        $role->permissions()->detach(Permission::where('code', 'platform.dashboard.view')->firstOrFail());
        $this->get('/admin')->assertForbidden();
        $this->seed(RolePermissionSeeder::class);
        $user->roles()->detach();
        $this->get('/admin')->assertForbidden();
    }

    public function test_scoped_role_even_with_platform_permission_cannot_escalate(): void
    {
        foreach (['event_admin', 'match_operator'] as $code) {
            $role = Role::where('code', $code)->firstOrFail();
            $role->permissions()->attach(Permission::where('code', 'platform.dashboard.view')->firstOrFail());
            $user = User::factory()->create(['status' => 'active']);
            $user->roles()->attach($role);
            $this->assertFalse($user->hasPermission('platform.dashboard.view'));
            $this->actingAs($user)->get('/admin')->assertForbidden();
            $this->get('/admin/events/1')->assertForbidden();
            $this->get('/admin/matches/999')->assertForbidden();
        }
    }

    public function test_unknown_abilities_are_denied_even_to_super_admin(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $this->assertFalse($user->can('events.update', 1));
        $this->assertFalse($user->can('matches.score.update', 999));
    }

    public function test_provision_rejects_non_interactive_execution(): void
    {
        $this->artisan('admin:provision', ['--no-interaction' => true])->assertExitCode(1);
        $this->assertDatabaseCount('users', 0);
    }
}
