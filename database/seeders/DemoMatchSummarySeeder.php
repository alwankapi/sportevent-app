<?php

namespace Database\Seeders;

use App\Models\Competition;
use App\Models\CompetitionRoster;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\CompetitionVenue;
use App\Models\EventUserAssignment;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\MatchOfficial;
use App\Models\MatchTeamDetail;
use App\Models\MatchTeamStaff;
use App\Models\MatchUserAssignment;
use App\Models\Player;
use App\Models\Role;
use App\Models\TeamCompetition;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoMatchSummarySeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new RuntimeException('DemoMatchSummarySeeder hanya diperbolehkan pada lingkungan local.');
        }

        $this->call(RolePermissionSeeder::class);
        $this->call(CoreMasterSeeder::class);
        $this->call(DemoPublicSeeder::class);
        $this->call(DemoAdminSeeder::class);
        $this->call(DemoOperatorSeeder::class);

        $competition = Competition::where('slug', 'demo-liga-sepak-bola')->firstOrFail();
        $stage = CompetitionStage::where('competition_id', $competition->id)->firstOrFail();
        $venue = CompetitionVenue::where('competition_id', $competition->id)->first();
        $ruleSet = CompetitionRuleSet::firstOrCreate(
            ['competition_id' => $competition->id, 'version' => 2],
            [
                'status' => 'active',
                'points_for_win' => 3,
                'points_for_draw' => 1,
                'points_for_loss' => 0,
                'tiebreaker_order' => ['points', 'goal_difference', 'goals_for'],
                'sport_config' => [
                    'periods' => 2,
                    'period_minutes' => 25,
                    'allow_reentry' => true,
                    'extra_time_enabled' => false,
                    'penalty_shootout_enabled' => false,
                ],
            ],
        );

        $teams = TeamCompetition::with('team')
            ->where('competition_id', $competition->id)
            ->orderBy('id')
            ->get();

        $home = $teams[0];
        $away = $teams[1];

        $match = DB::transaction(function () use ($competition, $stage, $ruleSet, $venue, $home, $away): MatchGame {
            $match = MatchGame::firstOrCreate(
                ['competition_id' => $competition->id, 'match_number' => 'MS-80'],
                [
                    'stage_id' => $stage->id,
                    'rule_set_id' => $ruleSet->id,
                    'home_team_competition_id' => $home->id,
                    'away_team_competition_id' => $away->id,
                    'competition_venue_id' => $venue?->id,
                    'round_name' => 'Uji Match Summary 9v9',
                    'starts_at' => now()->addMinutes(15),
                    'status' => 'scheduled',
                    'weather' => 'Cerah Berawan',
                    'temperature_c' => 28,
                    'attendance' => 250,
                ],
            );

            $sides = [
                [$home, 'Merah', 'Putih', 'Merah', 'Garuda', 'Ronny Remon', 'Fitri Indriyani', 7],
                [$away, 'Biru', 'Hitam', 'Putih', 'Bintang', 'Faza Mujahid', 'Nadia Desvianti', 10],
            ];

            foreach ($sides as [$teamComp, $shirt, $shorts, $socks, $prefix, $coach, $manager, $captainNumber]) {
                MatchTeamDetail::updateOrCreate(
                    ['match_id' => $match->id, 'team_competition_id' => $teamComp->id],
                    ['shirt_color' => $shirt, 'shorts_color' => $shorts, 'socks_color' => $socks],
                );

                MatchTeamStaff::where('match_id', $match->id)
                    ->where('team_competition_id', $teamComp->id)
                    ->delete();
                MatchTeamStaff::create([
                    'match_id' => $match->id,
                    'team_competition_id' => $teamComp->id,
                    'role' => 'Pelatih Kepala',
                    'name' => $coach,
                ]);
                MatchTeamStaff::create([
                    'match_id' => $match->id,
                    'team_competition_id' => $teamComp->id,
                    'role' => 'Manager/Asisten/Official',
                    'name' => $manager,
                ]);

                $lineup = MatchLineup::firstOrCreate(
                    ['match_id' => $match->id, 'team_competition_id' => $teamComp->id],
                    ['status' => 'submitted', 'version' => 1],
                );

                if ($lineup->players()->count() === 0) {
                    $positions = ['PG', 'BK', 'BK', 'BK', 'TG', 'TG', 'TG', 'DP', 'DP', 'BK', 'BK', 'TG', 'TG', 'DP', 'DP', 'PG', 'TG'];

                    for ($i = 1; $i <= 17; $i++) {
                        $jersey = (string) $i;
                        $pos = $positions[$i - 1];
                        $isStarter = $i <= 9;
                        $isCaptain = $i === $captainNumber;

                        $roster = CompetitionRoster::with('player')
                            ->where('competition_id', $competition->id)
                            ->where('team_competition_id', $teamComp->id)
                            ->where('jersey_number', $jersey)
                            ->first();

                        if (! $roster) {
                            $player = Player::firstOrCreate(
                                ['external_reference' => 'demo-ms-'.$teamComp->id.'-'.$jersey],
                                [
                                    'full_name' => "Pemain {$prefix} ".sprintf('%02d', $i),
                                    'status' => 'active',
                                ],
                            );

                            $roster = CompetitionRoster::create([
                                'competition_id' => $competition->id,
                                'team_competition_id' => $teamComp->id,
                                'player_id' => $player->id,
                                'jersey_number' => $jersey,
                                'position' => $pos,
                                'is_starter' => $isStarter,
                                'is_captain' => $isCaptain,
                                'status' => 'active',
                                'registered_on' => now()->toDateString(),
                                'approved_at' => now(),
                            ]);
                            $roster->setRelation('player', $player);
                        }

                        MatchLineupPlayer::create([
                            'match_lineup_id' => $lineup->id,
                            'team_competition_id' => $teamComp->id,
                            'competition_roster_id' => $roster->id,
                            'full_name_snapshot' => $roster->player->full_name,
                            'jersey_number_snapshot' => $roster->jersey_number,
                            'position_snapshot' => $roster->position,
                            'lineup_role' => $isCaptain ? 'captain' : 'player',
                            'is_starter' => $isStarter,
                            'is_captain' => $isCaptain,
                            'sequence_number' => $i,
                        ]);
                    }
                }
            }

            if (MatchOfficial::where('match_id', $match->id)->count() === 0) {
                $officials = [
                    ['role' => 'Wasit', 'name' => 'Ahmad Syaifuddin', 'organization' => 'Askot PSSI Bandung'],
                    ['role' => 'Asisten Wasit 1', 'name' => 'Mochamad Rizky', 'organization' => 'Askab PSSI Bandung'],
                    ['role' => 'Asisten Wasit 2', 'name' => 'Hendra Wijaya', 'organization' => 'Askot PSSI Cimahi'],
                    ['role' => 'Wasit Cadangan', 'name' => 'Ogi Hadi', 'organization' => 'Askot PSSI Bandung'],
                    ['role' => 'Penilai Wasit', 'name' => 'Bambang Sutrisno', 'organization' => 'Asprov PSSI Jabar'],
                    ['role' => 'Match Commissioner', 'name' => 'Ilham Dermawan', 'organization' => 'Asprov PSSI Jabar'],
                    ['role' => 'General Coordinator', 'name' => 'Dimas Anggara', 'organization' => 'Panpel Demo Liga'],
                    ['role' => 'Media Officer', 'name' => 'Ratna Sari Dewi', 'organization' => 'Media Demo Liga'],
                ];
                foreach ($officials as $official) {
                    MatchOfficial::create(['match_id' => $match->id] + $official);
                }
            }

            return $match;
        });

        $operatorRole = Role::where('code', 'match_operator')->where('scope', 'match')->firstOrFail();
        $operator = User::where('email', 'demo.operator@bananu.test')->firstOrFail();
        MatchUserAssignment::updateOrCreate(
            ['match_id' => $match->id, 'user_id' => $operator->id, 'role_id' => $operatorRole->id],
            ['status' => 'active'],
        );

        $eventAdminRole = Role::where('code', 'event_admin')->where('scope', 'event')->firstOrFail();
        $eventAdmin = User::firstOrCreate(
            ['email' => 'demo.eventadmin@bananu.test'],
            [
                'name' => 'Demo Event Admin',
                'password' => Hash::make('DemoEventAdmin123'),
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );
        EventUserAssignment::updateOrCreate(
            ['event_id' => $competition->event_id, 'user_id' => $eventAdmin->id, 'role_id' => $eventAdminRole->id],
            ['status' => 'active'],
        );

        $this->command?->info('Demo Match Summary ready on match ID '.$match->id.' (NP: '.$match->match_number.')');
    }
}
