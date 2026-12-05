<?php

namespace Database\Seeders;

use App\Models\MatchGame;
use App\Models\MatchUserAssignment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoOperatorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new RuntimeException('DemoOperatorSeeder hanya diperbolehkan pada lingkungan local.');
        }

        $role = Role::where('code', 'match_operator')
            ->where('scope', 'match')
            ->firstOrFail();
        $match = MatchGame::query()
            ->where('match_number', 'D-001')
            ->whereHas('competition', fn ($query) => $query->where('slug', 'demo-liga-sepak-bola'))
            ->firstOrFail();

        DB::transaction(function () use ($match, $role): void {
            $user = User::firstOrCreate(
                ['email' => 'demo.operator@bananu.test'],
                [
                    'name' => 'Demo Operator',
                    'password' => Hash::make('DemoOperator123'),
                    'status' => 'active',
                    'email_verified_at' => now(),
                ],
            );

            MatchUserAssignment::updateOrCreate(
                [
                    'match_id' => $match->id,
                    'user_id' => $user->id,
                    'role_id' => $role->id,
                ],
                ['status' => 'active'],
            );

            DB::table('activity_logs')
                ->where('action', 'users.demo_seeded')
                ->where('subject_id', $user->id)
                ->delete();
            DB::table('activity_logs')->insert([
                'action' => 'users.demo_seeded',
                'subject_type' => 'user',
                'subject_id' => $user->id,
                'after_data' => json_encode([
                    'role' => 'match_operator',
                    'match_number' => $match->match_number,
                    'source' => 'demo_operator_seeder',
                ], JSON_THROW_ON_ERROR),
                'occurred_at' => now(),
            ]);
        });

        $this->command?->warn('Demo local operator: demo.operator@bananu.test / DemoOperator123');
    }
}
