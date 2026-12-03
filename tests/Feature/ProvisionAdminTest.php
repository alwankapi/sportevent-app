<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProvisionAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_seeder_creates_super_admin_interactively(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->artisan('db:seed', ['--class' => 'UserSeeder'])
            ->expectsConfirmation('Create this privileged account?', 'yes')
            ->expectsQuestion('Email address', 'seeded@example.com')
            ->expectsQuestion('Full name', 'Seeded Admin')
            ->expectsQuestion('Password', 'SecurePassword123')
            ->assertExitCode(0);

        $user = User::where('email', 'seeded@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('super_admin'));
        $this->assertTrue(Hash::check('SecurePassword123', $user->password));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'users.provisioned_cli',
            'subject_id' => $user->id,
        ]);
    }

    public function test_provision_creates_super_admin_with_audit_trail(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->artisan('admin:provision')
            ->expectsConfirmation('Create this privileged account?', 'yes')
            ->expectsQuestion('Email address', 'admin@example.com')
            ->expectsQuestion('Full name', 'Platform Admin')
            ->expectsQuestion('Password', 'SecurePassword123')
            ->assertExitCode(0);

        $user = User::where('email', 'admin@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Platform Admin', $user->name);
        $this->assertTrue($user->hasRole('super_admin'));
        $this->assertTrue(Hash::check('SecurePassword123', $user->password));
        $this->assertDatabaseCount('activity_logs', 1);

        $audit = DB::table('activity_logs')
            ->where('subject_type', 'user')
            ->where('subject_id', $user->id)
            ->where('action', 'users.provisioned_cli')
            ->first();

        $this->assertNotNull($audit);
        $afterData = json_decode($audit->after_data, true);
        $this->assertSame('super_admin', $afterData['role']);
        $this->assertSame('interactive_cli', $afterData['source']);
        $this->assertStringNotContainsString('SecurePassword123', $audit->after_data);
    }

    public function test_provision_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $this->artisan('admin:provision')
            ->expectsConfirmation('Create this privileged account?', 'yes')
            ->expectsQuestion('Email address', 'existing@example.com')
            ->assertExitCode(1);

        $this->assertCount(1, User::where('email', 'existing@example.com')->get());
    }

    public function test_provision_validates_password_minimum_length(): void
    {
        $this->artisan('admin:provision')
            ->expectsConfirmation('Create this privileged account?', 'yes')
            ->expectsQuestion('Email address', 'test@example.com')
            ->expectsQuestion('Full name', 'Test User')
            ->expectsQuestion('Password', 'short')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_provision_rejects_when_user_declines_confirmation(): void
    {
        $this->artisan('admin:provision')
            ->expectsConfirmation('Create this privileged account?', 'no')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_provision_fails_when_role_seeder_not_run(): void
    {
        Role::where('code', 'super_admin')->delete();

        $this->artisan('admin:provision')
            ->expectsConfirmation('Create this privileged account?', 'yes')
            ->expectsQuestion('Email address', 'admin@example.com')
            ->expectsQuestion('Full name', 'Admin')
            ->expectsQuestion('Password', 'ValidPassword123')
            ->assertExitCode(1);
    }

    public function test_demo_admin_seeder_requires_local_environment(): void
    {
        app()->detectEnvironment(fn () => 'production');

        $this->artisan('db:seed', ['--class' => 'DemoAdminSeeder'])
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
