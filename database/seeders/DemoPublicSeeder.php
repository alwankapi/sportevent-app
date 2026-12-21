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
use Illuminate\Support\Facades\DB;

class DemoPublicSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction($this->seedCompetition(...));

        $this->command?->info('Demo Liga Bananu 2026: 32 tim sepak bola, 11 pemain inti dan 11 cadangan per tim.');
    }

    private function seedCompetition(): void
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
                'status' => 'ongoing',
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
        $competition->active_rule_set_id ??= $ruleSet->id;
        if ($competition->status === 'competition_active') {
            $competition->status = 'ongoing';
        }
        $competition->save();

        $stage = CompetitionStage::updateOrCreate(
            ['competition_id' => $competition->id, 'name' => 'Babak Grup'],
            ['stage_type' => 'group', 'sort_order' => 1, 'status' => 'active'],
        );
        $groups = [];
        foreach (range('A', 'H') as $index => $letter) {
            $groups[] = CompetitionGroup::firstOrCreate(
                ['competition_id' => $competition->id, 'stage_id' => $stage->id, 'name' => 'Grup '.$letter],
                ['sort_order' => $index + 1],
            );
        }
        $group = $groups[0];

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
            'Maung Selatan FC', 'Cakra Bandung FC', 'Rajawali Barat FC', 'Pusaka Dago FC',
            'Elang Priangan FC', 'Laskar Cibiru FC', 'Mandala Utara FC', 'Bara Asia FC',
            'Pelita Braga FC', 'Benteng Sunda FC', 'Taruna Antapani FC', 'Mekar Jaya FC',
            'Cendana Putra FC', 'Samudra Biru FC', 'Lintas Buahbatu FC', 'Kencana Mas FC',
            'Pilar Pasundan FC', 'Sinar Cikapundung FC', 'Garda Timur FC', 'Guntur Raya FC',
            'Perkasa Bandung FC', 'Kujang Muda FC', 'Tunas Gedebage FC', 'Surya Kembar FC',
            'Citra Pakuan FC', 'Rimba Hijau FC', 'Angkasa Utama FC', 'Nusantara Jaya FC',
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
                ['competition_group_id' => $groups[intdiv($index, 4)]->id, 'team_competition_id' => $teamCompetition->id],
                ['competition_id' => $competition->id, 'seed_number' => $index % 4 + 1],
            );
            $this->seedRoster($teamCompetition, $index);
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
        }
    }

    private function seedRoster(TeamCompetition $team, int $teamIndex): void
    {
        $firstNames = [
            'Arif', 'Bagas', 'Candra', 'Dimas', 'Eka', 'Fajar', 'Galih', 'Hafiz', 'Ilham', 'Jaka', 'Kevin',
            'Lukman', 'Miko', 'Naufal', 'Oki', 'Putra', 'Rafi', 'Surya', 'Tegar', 'Umar', 'Vino', 'Wahyu',
        ];
        $lastNames = [
            'Saputra', 'Pratama', 'Santoso', 'Kusuma', 'Hidayat', 'Ramadhan', 'Wijaya', 'Permana',
            'Setiawan', 'Maulana', 'Firmansyah', 'Nugraha', 'Kurniawan', 'Gunawan', 'Siregar', 'Wibowo',
            'Fauzan', 'Hakim', 'Iskandar', 'Prasetyo', 'Suryana', 'Haryanto', 'Mahendra', 'Utama',
            'Pranata', 'Budiman', 'Hermawan', 'Aditya', 'Syahputra', 'Wicaksono', 'Purnama', 'Darmawan',
        ];
        $positions = ['Kiper', 'Bek', 'Bek', 'Bek', 'Bek', 'Gelandang', 'Gelandang', 'Penyerang', 'Penyerang', 'Gelandang', 'Penyerang'];
        $existing = $team->rosters()->get()->keyBy('jersey_number');

        foreach ($firstNames as $index => $firstName) {
            $jersey = $index + 1;
            $roster = $existing->get($jersey);
            if (! $roster) {
                $player = Player::firstOrCreate(
                    ['external_reference' => "demo-roster-{$teamIndex}-{$jersey}"],
                    ['full_name' => $firstName.' '.$lastNames[($teamIndex + $index) % 32], 'nationality' => 'Indonesia', 'status' => 'active'],
                );
                $roster = new CompetitionRoster([
                    'competition_id' => $team->competition_id,
                    'team_competition_id' => $team->id,
                    'player_id' => $player->id,
                    'jersey_number' => (string) $jersey,
                    'registered_on' => now()->toDateString(),
                    'approved_at' => now(),
                    'status' => 'active',
                ]);
            }

            $roster->fill([
                'position' => $positions[$index % 11],
                'is_starter' => $jersey <= 11,
                'is_captain' => $jersey === 10,
            ])->save();
        }
    }
}
