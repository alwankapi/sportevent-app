<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new RuntimeException('DemoAdminSeeder hanya diperbolehkan pada lingkungan local.');
        }

        $role = Role::where('code', 'super_admin')->where('scope', 'platform')->firstOrFail();

        $user = User::firstOrCreate(
            ['email' => 'demo.admin@bananu.test'],
            [
                'name' => 'Demo Super Admin',
                'password' => Hash::make('DemoAdmin123'),
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );

        $user->roles()->syncWithoutDetaching([$role->id]);

        DB::table('activity_logs')->where('action', 'users.demo_seeded')
            ->where('subject_id', $user->id)
            ->delete();
        DB::table('activity_logs')->insert([
            'action' => 'users.demo_seeded',
            'subject_type' => 'user',
            'subject_id' => $user->id,
            'after_data' => json_encode(['role' => 'super_admin', 'source' => 'demo_admin_seeder'], JSON_THROW_ON_ERROR),
            'occurred_at' => now(),
        ]);

        $this->command?->warn('Demo local admin: demo.admin@bananu.test / DemoAdmin123');
    }
}
