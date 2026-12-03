<?php

namespace Database\Seeders;

use App\Models\Competition;
use App\Models\CompetitionGroup;
use App\Models\CompetitionRoster;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\CompetitionVenue;
use App\Models\Event;
use App\Models\GroupTeam;
use App\Models\MatchGame;
use App\Models\Player;
use App\Models\Sport;
use App\Models\SubmissionPlayer;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\TeamRegistrationSubmission;
use App\Models\Venue;
use Illuminate\Database\Seeder;

class DemoPublicSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $football = Sport::where('code', 'football')->firstOrFail();

        $event = Event::firstOrCreate(
            ['slug' => 'demo-liga-bananu-2026'],
            [
                'name' => 'Demo Liga Bananu 2026',
                'description' => 'Data demonstrasi untuk pengujian tampilan publik. Bukan hasil resmi.',
                'organizer_name' => 'Bananu Sportevent',
                'location' => 'Bandung',
                'timezone' => 'Asia/Jakarta',
                'starts_on' => '2026-12-01',
                'ends_on' => '2026-12-14',
                'status' => 'published',
                'published_at' => now(),
            ],
        );

        $competition = Competition::firstOrCreate(
            ['event_id' => $event->id, 'slug' => 'demo-liga-sepak-bola'],
            [
                'sport_id' => $football->id,
                'name' => 'Liga Sepak Bola Demo',
                'description' => 'Kompetisi contoh untuk meninjau tampilan publik.',
                'format' => 'group_stage',
                'status' => 'competition_active',
                'registration_opens_at' => now()->subDays(30),
                'registration_closes_at' => now()->subDays(7),
            ],
        );

        $ruleSet = CompetitionRuleSet::firstOrCreate(
            ['competition_id' => $competition->id, 'version' => 1],
            [
                'status' => 'active',
                'points_for_win' => 3,
                'points_for_draw' => 1,
                'points_for_loss' => 0,
                'tiebreaker_order' => ['points', 'goal_difference', 'goals_for'],
                'sport_config' => ['periods' => 2, 'period_minutes' => 45],
            ],
        );
        $competition->update(['active_rule_set_id' => $ruleSet->id]);

        $stage = CompetitionStage::firstOrCreate(
            ['competition_id' => $competition->id, 'stage_type' => 'group_stage'],
            ['name' => 'Babak Grup', 'sort_order' => 1, 'status' => 'active'],
        );
        $group = CompetitionGroup::firstOrCreate(
            ['competition_id' => $competition->id, 'stage_id' => $stage->id, 'name' => 'Grup A'],
            ['sort_order' => 1],
        );

        $venue = Venue::firstOrCreate(
            ['event_id' => $event->id, 'name' => 'Stadion Demo Siliwangi'],
            ['address' => 'Area demonstrasi', 'capacity' => 1000, 'timezone' => 'Asia/Jakarta', 'status' => 'active'],
        );
        $competitionVenue = CompetitionVenue::firstOrCreate(
            ['competition_id' => $competition->id, 'venue_id' => $venue->id],
            ['is_primary' => true],
        );

        $teamNames = [
            'Garuda Muda FC',
            'Bintang Timur FC',
            'Satria Bandung FC',
            'Persada Utama FC',
        ];

        $teamCompetitions = [];
        foreach ($teamNames as $index => $teamName) {
            $team = Team::firstOrCreate(
                ['slug' => str($teamName)->slug()->toString()],
                ['name' => $teamName, 'city' => 'Bandung', 'status' => 'active'],
            );

            $teamCompetition = TeamCompetition::firstOrCreate(
                ['competition_id' => $competition->id, 'team_id' => $team->id],
                ['registration_code' => 'DEMO-'.($index + 1), 'status' => 'approved', 'seed_number' => $index + 1, 'registered_at' => now(), 'approved_at' => now()],
            );
            $teamCompetitions[] = $teamCompetition;

            GroupTeam::firstOrCreate(
                ['competition_group_id' => $group->id, 'team_competition_id' => $teamCompetition->id],
                ['competition_id' => $competition->id, 'seed_number' => $index + 1],
            );
        }

        MatchGame::firstOrCreate(
            ['competition_id' => $competition->id, 'match_number' => 'D-001'],
            [
                'stage_id' => $stage->id,
                'group_id' => $group->id,
                'rule_set_id' => $ruleSet->id,
                'home_team_competition_id' => $teamCompetitions[0]->id,
                'away_team_competition_id' => $teamCompetitions[1]->id,
                'competition_venue_id' => $competitionVenue->id,
                'starts_at' => now()->subMinutes(20),
                'ends_at' => now()->addMinutes(70),
                'status' => 'live',
                'home_score' => 2,
                'away_score' => 1,
            ],
        );

        MatchGame::firstOrCreate(
            ['competition_id' => $competition->id, 'match_number' => 'D-002'],
            [
                'stage_id' => $stage->id,
                'group_id' => $group->id,
                'rule_set_id' => $ruleSet->id,
                'home_team_competition_id' => $teamCompetitions[2]->id,
                'away_team_competition_id' => $teamCompetitions[3]->id,
                'competition_venue_id' => $competitionVenue->id,
                'winner_team_competition_id' => $teamCompetitions[2]->id,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->subDay()->addMinutes(90),
                'status' => 'finished',
                'home_score' => 3,
                'away_score' => 1,
                'is_result_confirmed' => true,
                'result_confirmed_at' => now()->subDay(),
            ],
        );

        if (app()->isLocal()) {
            $submission = TeamRegistrationSubmission::firstOrCreate(
                ['idempotency_key' => '00000000-0000-4000-8000-000000000001'],
                [
                    'competition_id' => $competition->id,
                    'request_hash' => hash('sha256', 'demo-pending-registration'),
                    'team_name' => 'Cahaya Bandung FC',
                    'organization_name' => 'Komunitas Olahraga Bandung',
                    'city' => 'Bandung',
                    'contact_name' => 'Demo Penanggung Jawab',
                    'contact_phone' => '+628123456789',
                    'contact_email' => 'demo.registration@bananu.test',
                    'privacy_notice_version' => 'privacy-2026-11',
                    'privacy_accepted_at' => now()->subHour(),
                    'status' => 'pending',
                    'submitted_at' => now()->subHour(),
                ],
            );

            SubmissionPlayer::firstOrCreate(
                ['team_registration_submission_id' => $submission->id, 'jersey_number' => '7'],
                ['full_name' => 'Raka Demo', 'position' => 'Forward'],
            );
            SubmissionPlayer::firstOrCreate(
                ['team_registration_submission_id' => $submission->id, 'jersey_number' => '10'],
                ['full_name' => 'Bima Demo', 'position' => 'Midfielder'],
            );

            foreach ($teamCompetitions as $teamIndex => $teamCompetition) {
                foreach ([
                    ['fullname' => 'Pemain '.($teamIndex + 1).'A', 'jersey' => '1', 'position' => 'Penjaga gawang'],
                    ['fullname' => 'Pemain '.($teamIndex + 1).'B', 'jersey' => '10', 'position' => 'Gelandang'],
                ] as $playerData) {
                    $player = Player::firstOrCreate(
                        ['external_reference' => 'demo-roster-'.$teamIndex.'-'.$playerData['jersey']],
                        ['full_name' => $playerData['fullname'], 'status' => 'active'],
                    );

                    CompetitionRoster::firstOrCreate(
                        [
                            'competition_id' => $competition->id,
                            'team_competition_id' => $teamCompetition->id,
                            'jersey_number' => $playerData['jersey'],
                        ],
                        [
                            'player_id' => $player->id,
                            'position' => $playerData['position'],
                            'is_captain' => $playerData['jersey'] === '10',
                            'status' => 'active',
                            'registered_on' => now()->toDateString(),
                            'approved_at' => now(),
                        ],
                    );
                }
            }
        }

        $this->command?->info('Demo public data seeded: Demo Liga Bananu 2026');
    }
}
