<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PhaseDIamAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function createSuperAdmin(): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        return $user;
    }

    public function test_admin_user_list_uses_livewire_navigation_for_sidebar_actions_and_pagination(): void
    {
        $admin = $this->createSuperAdmin();
        User::factory()->count(25)->create();

        $response = $this->actingAs($admin)->get(route('internal.users.index'));

        $response->assertOk();
        foreach ([route('internal.dashboard'), route('internal.users.create'), route('internal.users.index', ['page' => 2])] as $url) {
            $this->assertMatchesRegularExpression('~<a\b[^>]*href="'.preg_quote($url, '~').'"[^>]*\bwire:navigate\b~', $response->getContent());
        }
    }

    public function test_super_admin_can_manage_internal_users_with_audit_and_safety_guards(): void
    {
        $admin = $this->createSuperAdmin();
        $superRole = Role::where('code', 'super_admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('internal.users.index'))
            ->assertOk()
            ->assertSee($admin->email);

        // Password minimum 12 chars enforced
        $this->post(route('internal.users.store'), [
            'name' => 'Operator Baru',
            'email' => 'operator.baru@example.com',
            'password' => 'shortpass',
            'password_confirmation' => 'shortpass',
            'status' => 'active',
        ])->assertSessionHasErrors('password');

        // Valid creation
        $this->post(route('internal.users.store'), [
            'name' => 'Operator Baru',
            'email' => 'Operator.Baru@example.com',
            'phone' => '081111222333',
            'password' => 'ValidPassword123',
            'password_confirmation' => 'ValidPassword123',
            'status' => 'active',
            'role_id' => '',
        ])->assertRedirect(route('internal.users.index'));

        $created = User::where('email', 'operator.baru@example.com')->firstOrFail();
        $this->assertSame('Operator Baru', $created->name);
        $audit = DB::table('activity_logs')
            ->where('action', 'users.created')
            ->where('subject_id', $created->id)
            ->first();
        $this->assertNotNull($audit);
        $this->assertStringNotContainsString('ValidPassword123', (string) $audit->after_data);

        // Cannot deactivate self or remove the last active super_admin
        $this->post(route('internal.users.toggle-status', $admin))
            ->assertSessionHasErrors('user');

        $this->put(route('internal.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'status' => 'active',
            'role_id' => '',
        ])->assertSessionHasErrors('role_id');

        // Can toggle status of another user
        $this->post(route('internal.users.toggle-status', $created))
            ->assertRedirect();
        $this->assertSame('inactive', $created->fresh()->status);

        // Can update user and assign platform role
        $this->put(route('internal.users.update', $created), [
            'name' => 'Admin Cadangan',
            'email' => $created->email,
            'status' => 'active',
            'role_id' => $superRole->id,
        ])->assertRedirect(route('internal.users.index'));
        $this->assertTrue($created->fresh()->hasRole('super_admin'));
    }

    public function test_event_assignment_lifecycle_scopes_event_settings_and_revocation_takes_effect_immediately(): void
    {
        $admin = $this->createSuperAdmin();
        $eventA = Event::factory()->create(['name' => 'Event A']);
        $eventB = Event::factory()->create(['name' => 'Event B']);
        $staff = User::factory()->create(['name' => 'Staff Event', 'status' => 'active']);
        $eventAdminRole = Role::where('code', 'event_admin')->firstOrFail();

        // Staff cannot access IAM routes
        $this->actingAs($staff)->get(route('internal.users.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('internal.event-assignments.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('internal.events.settings.index', $eventA))->assertForbidden();

        // Super Admin assigns staff to Event A
        $this->actingAs($admin)
            ->post(route('internal.event-assignments.store'), [
                'event_id' => $eventA->id,
                'user_id' => $staff->id,
                'role_id' => $eventAdminRole->id,
            ])
            ->assertRedirect(route('internal.event-assignments.index'));

        $assignment = EventUserAssignment::where('event_id', $eventA->id)
            ->where('user_id', $staff->id)
            ->firstOrFail();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'event_assignment.assigned',
            'event_id' => $eventA->id,
            'subject_id' => $assignment->id,
        ]);

        // Staff can view and update Event A settings, but not Event B
        $this->actingAs($staff)
            ->get(route('internal.events.settings.index', $eventA))
            ->assertOk()
            ->assertSee($eventA->name);

        $this->post(route('internal.events.settings.update', $eventA), [
            'public_tagline' => 'Turnamen Musim 2026',
            'registration_notice' => 'Siapkan kartu pelajar',
            'default_match_duration_minutes' => 45,
            'max_roster_size' => 20,
            'allow_live_polling' => '1',
        ])->assertRedirect(route('internal.events.settings.index', $eventA));

        $this->assertDatabaseHas('event_settings', [
            'event_id' => $eventA->id,
            'setting_key' => 'default_match_duration_minutes',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'event.settings.updated',
            'event_id' => $eventA->id,
        ]);

        $this->get(route('internal.events.settings.index', $eventB))->assertForbidden();

        // Staff still cannot access IAM pages or see IAM sidebar links
        $this->get(route('internal.masters.index', 'events'))
            ->assertOk()
            ->assertDontSee(route('internal.users.index'), false)
            ->assertDontSee(route('internal.event-assignments.index'), false);

        // Super Admin revokes assignment
        $this->actingAs($admin)
            ->post(route('internal.event-assignments.revoke', $assignment))
            ->assertRedirect(route('internal.event-assignments.index'));

        $this->assertSame('revoked', $assignment->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'event_assignment.revoked',
            'event_id' => $eventA->id,
            'subject_id' => $assignment->id,
        ]);

        // Staff loses access to Event A settings immediately
        $this->actingAs($staff)
            ->get(route('internal.events.settings.index', $eventA))
            ->assertForbidden();
    }
}
