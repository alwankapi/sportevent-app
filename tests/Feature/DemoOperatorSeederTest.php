<?php

namespace Tests\Feature;

use App\Models\MatchGame;
use App\Models\MatchUserAssignment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoOperatorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoOperatorSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_seeding_creates_and_reactivates_demo_operator_assignment(): void
    {
        app()->detectEnvironment(fn () => 'local');

        $this->seed(DatabaseSeeder::class);

        $operator = User::where('email', 'demo.operator@bananu.test')->firstOrFail();
        $match = MatchGame::query()
            ->where('match_number', 'D-001')
            ->whereHas('competition', fn ($query) => $query->where('slug', 'demo-liga-sepak-bola'))
            ->firstOrFail();
        $role = Role::where('code', 'match_operator')->where('scope', 'match')->firstOrFail();
        $assignment = MatchUserAssignment::where('match_id', $match->id)
            ->where('user_id', $operator->id)
            ->where('role_id', $role->id)
            ->firstOrFail();

        $this->assertSame('active', $operator->status);
        $this->assertTrue(Hash::check('DemoOperator123', $operator->password));
        $this->assertSame('active', $assignment->status);
        $this->assertDatabaseCount('match_user_assignments', 1);
        $this->assertDatabaseCount('activity_logs', 2);
        $this->actingAs($operator)
            ->get(route('internal.operator.home'))
            ->assertOk()
            ->assertSee('Garuda Muda FC')
            ->assertSee('Bintang Timur FC');

        $audit = DB::table('activity_logs')
            ->where('action', 'users.demo_seeded')
            ->where('subject_id', $operator->id)
            ->first();

        $this->assertNotNull($audit);
        $auditData = json_decode($audit->after_data, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('match_operator', $auditData['role']);
        $this->assertSame('D-001', $auditData['match_number']);
        $this->assertStringNotContainsString('DemoOperator123', $audit->after_data);

        $assignment->update(['status' => 'revoked']);
        $this->seed(DemoOperatorSeeder::class);

        $this->assertSame('active', $assignment->fresh()->status);
        $this->assertDatabaseCount('match_user_assignments', 1);
        $this->assertDatabaseCount('activity_logs', 2);
    }

    public function test_demo_operator_seeder_fails_outside_local_environment(): void
    {
        app()->detectEnvironment(fn () => 'production');

        $this->artisan('db:seed', ['--class' => 'DemoOperatorSeeder'])
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('match_user_assignments', 0);
    }
}
