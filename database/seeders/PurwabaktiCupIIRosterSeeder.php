<?php

namespace Database\Seeders;

use App\Models\Competition;
use App\Models\CompetitionRoster;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurwabaktiCupIIRosterSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Roster demo hanya untuk lingkungan lokal dan pengujian.');
        }

        DB::transaction(function (): void {
            $cup = Competition::where('slug', 'purwabakti-cup-ii-2026')->lockForUpdate()->sole();
            $demo = Competition::where('slug', 'demo-liga-sepak-bola')->sole();
            $teams = $cup->teamCompetitions()->with('rosters')->orderBy('team_id')->get();
            $sources = $demo->teamCompetitions()->with('rosters')->orderBy('team_id')->get()->toBase()->keyBy('team_id');
            if ($teams->count() !== 32 || $sources->count() !== 32) {
                throw new RuntimeException('Kedua kompetisi harus memiliki 32 tim.');
            }

            $remaining = $sources->except($teams->pluck('team_id')->all());
            $used = $cup->rosters()->pluck('player_id')->flip();
            $now = now();
            foreach ($teams as $team) {
                $source = $sources->get($team->team_id) ?? $remaining->shift();
                $rows = [];
                foreach ($source->rosters as $slot) {
                    if ($team->rosters->contains('jersey_number', $slot->jersey_number) || $used->has($slot->player_id)) {
                        continue;
                    }

                    $rows[] = $slot->only(['player_id', 'jersey_number', 'position', 'is_starter', 'is_captain']) + [
                        'competition_id' => $cup->id,
                        'team_competition_id' => $team->id,
                        'status' => 'active',
                        'registered_on' => $now->toDateString(),
                        'approved_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $used->put($slot->player_id, true);
                }

                $squad = $team->rosters->toBase()->concat($rows);
                if ($squad->count() !== 22 || $squad->where('is_starter', true)->count() !== 11 || $squad->where('is_captain', true)->count() !== 1) {
                    throw new RuntimeException("Roster tim {$team->team_id} bentrok dengan data demo. Tidak ada perubahan disimpan.");
                }
                CompetitionRoster::insert($rows);
            }
        });
    }
}
