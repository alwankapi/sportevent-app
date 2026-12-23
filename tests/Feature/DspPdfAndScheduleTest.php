<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionGroup;
use App\Models\CompetitionRoster;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\CompetitionVenue;
use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\GroupTeam;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\MatchUserAssignment;
use App\Models\Player;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\User;
use App\Models\Venue;
use App\Support\SimplePdfDocument;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DspPdfAndScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_dsp_pdf_export_renders_snapshot_without_private_contacts_and_enforces_operator_scope(): void
    {
        $event = Event::factory()->create([
            'name' => 'Kejuaraan Nasional DSP',
            'status' => 'published',
            'timezone' => 'Asia/Jakarta',
            'contact_phone' => '081999888777',
            'contact_email' => 'secret-event@example.test',
        ]);
        $otherEvent = Event::factory()->create(['status' => 'published']);
        $sport = Sport::firstOrCreate(
            ['code' => 'football'],
            ['name' => 'Sepak Bola', 'scoring_model' => 'goal_based', 'is_active' => true],
        );
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Piala Kemerdekaan',
            'slug' => 'piala-kemerdekaan',
            'status' => 'ongoing',
        ]);
        $stage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Penyisihan',
            'stage_type' => 'group',
        ]);
        $ruleSet = CompetitionRuleSet::create([
            'competition_id' => $competition->id,
            'version' => 1,
            'status' => 'active',
        ]);

        Storage::fake('public');
        $logo = UploadedFile::fake()->image('logo.png', 80, 40)->store('logos', 'public');
        $homeTeamModel = Team::factory()->create([
            'name' => 'Garuda Nusantara FC',
            'manager_name' => 'Manajer Garuda',
            'logo_path' => $logo,
            'contact_phone' => '081234000111',
            'contact_email' => 'manager-home@example.test',
        ]);
        $awayTeamModel = Team::factory()->create([
            'name' => 'Elang Perkasa FC',
            'contact_phone' => '081234000222',
            'contact_email' => 'manager-away@example.test',
        ]);
        $homeTeam = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => $homeTeamModel->id,
            'status' => 'approved',
        ]);
        $awayTeam = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => $awayTeamModel->id,
            'status' => 'approved',
        ]);

        $match = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $stage->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $homeTeam->id,
            'away_team_competition_id' => $awayTeam->id,
            'match_number' => 'M-01',
            'starts_at' => null,
            'status' => 'scheduled',
        ]);

        $longNamePlayer = Player::create([
            'full_name' => 'Muhammad Pratama Wijaya Kusumawardhana Putra',
            'status' => 'active',
        ]);
        $subPlayer = Player::create([
            'full_name' => 'Budi Cadangan',
            'status' => 'active',
        ]);
        $starterRoster = CompetitionRoster::create([
            'competition_id' => $competition->id,
            'team_competition_id' => $homeTeam->id,
            'player_id' => $longNamePlayer->id,
            'jersey_number' => '10',
            'position' => 'Gelandang Serang',
            'status' => 'active',
        ]);
        $subRoster = CompetitionRoster::create([
            'competition_id' => $competition->id,
            'team_competition_id' => $homeTeam->id,
            'player_id' => $subPlayer->id,
            'jersey_number' => '21',
            'position' => 'Penjaga Gawang',
            'status' => 'active',
        ]);

        $lineup = MatchLineup::create([
            'match_id' => $match->id,
            'team_competition_id' => $homeTeam->id,
            'status' => 'submitted',
            'version' => 2,
        ]);
        MatchLineupPlayer::create([
            'match_lineup_id' => $lineup->id,
            'team_competition_id' => $homeTeam->id,
            'competition_roster_id' => $starterRoster->id,
            'full_name_snapshot' => $longNamePlayer->full_name,
            'jersey_number_snapshot' => '10',
            'position_snapshot' => 'Gelandang Serang',
            'lineup_role' => 'captain',
            'is_starter' => true,
            'sequence_number' => 1,
        ]);
        MatchLineupPlayer::create([
            'match_lineup_id' => $lineup->id,
            'team_competition_id' => $homeTeam->id,
            'competition_roster_id' => $subRoster->id,
            'full_name_snapshot' => 'Budi Cadangan',
            'jersey_number_snapshot' => '21',
            'position_snapshot' => 'Penjaga Gawang',
            'lineup_role' => 'player',
            'is_starter' => false,
            'sequence_number' => 2,
        ]);

        // Mutate global player and roster after DSP snapshot was saved -> PDF must preserve snapshot!
        $longNamePlayer->update(['full_name' => 'Nama Global Baru']);
        $starterRoster->update(['jersey_number' => '99', 'position' => 'Bek']);

        $exportUrl = route('internal.competitions.matches.lineup.export', ['match' => $match, 'team_competition_id' => $homeTeam->id]);

        // Guest redirected
        $this->get($exportUrl)->assertRedirect(route('login'));

        // Other event admin forbidden
        $otherAdmin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $otherEvent->id,
            'user_id' => $otherAdmin->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
        ]);
        $this->actingAs($otherAdmin)->get($exportUrl)->assertForbidden();

        // Assigned Match Operator can see export button and download PDF
        $operator = User::factory()->create(['status' => 'active']);
        $assignment = MatchUserAssignment::create([
            'match_id' => $match->id,
            'user_id' => $operator->id,
            'role_id' => Role::where('code', 'match_operator')->firstOrFail()->id,
            'status' => 'active',
        ]);

        $this->actingAs($operator)
            ->get(route('internal.competitions.matches.lineup', $match))
            ->assertOk()
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertSee('data="'.e($exportUrl).'" type="application/pdf"', false)
            ->assertSee('Unduh PDF')
            ->assertDontSee('Versi Cetak');

        $pdfResponse = $this->get($exportUrl);
        $pdfResponse->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $pdfResponse->headers->get('Cache-Control'));

        $pdfContent = $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfContent);
        $this->assertStringEndsWith("%%EOF\n", $pdfContent);
        $this->assertStringContainsString('Kejuaraan Nasional DSP', $pdfContent);
        $this->assertStringContainsString('Piala Kemerdekaan', $pdfContent);
        $this->assertStringContainsString('Garuda Nusantara FC', $pdfContent);
        $this->assertStringContainsString('Belum ditetapkan', $pdfContent);
        $this->assertStringContainsString('Versi DSP 2', $pdfContent);
        $this->assertStringContainsString('Manajer: Manajer Garuda', $pdfContent);
        $this->assertStringContainsString('/Subtype /Image', $pdfContent);
        $this->assertStringNotContainsString('Belum ada DSP tersimpan untuk tim ini.', $pdfContent);
        $this->assertStringContainsString('Muhammad Pratama Wijaya Kusumawardhana', $pdfContent);
        $this->assertStringContainsString('(Putra)', $pdfContent);
        $this->assertMatchesRegularExpression('/\(No\.\) Tj.*?\(Nama Pemain\) Tj.*?\(Posisi\) Tj.*?\(No\. Punggung\) Tj.*?\(Status\) Tj/s', $pdfContent);
        $this->assertStringNotContainsString('(Peran)', $pdfContent);
        $this->assertStringNotContainsString('(captain)', $pdfContent);
        $this->assertMatchesRegularExpression('/\(1\) Tj.*?\(Muhammad.*?\(Gelandang Serang\) Tj.*?\(10\) Tj/s', $pdfContent);
        $this->assertMatchesRegularExpression('/\(2\) Tj.*?\(Budi Cadangan\) Tj.*?\(Penjaga Gawang\) Tj.*?\(21\) Tj/s', $pdfContent);
        $this->assertStringNotContainsString('(99) Tj', $pdfContent);
        $this->assertStringContainsString('(Gelandang Serang)', $pdfContent);
        $this->assertStringContainsString('Budi Cadangan', $pdfContent);
        $this->assertStringContainsString('Inti', $pdfContent);
        $this->assertStringContainsString('Cadangan', $pdfContent);
        $this->assertStringNotContainsString('Nama Global Baru', $pdfContent);
        $this->assertStringNotContainsString('081234000111', $pdfContent);
        $this->assertStringNotContainsString('manager-home@example.test', $pdfContent);
        $this->assertStringNotContainsString('secret-event@example.test', $pdfContent);

        // HTML print view remains available via ?format=print
        $this->get($exportUrl.'&format=print')
            ->assertOk()
            ->assertSee('Daftar Susunan Pemain')
            ->assertSee('Manajer Garuda')
            ->assertSeeInOrder(['No.', 'Nama', 'Posisi', 'No. Punggung', 'Status'])
            ->assertDontSee('Peran')
            ->assertDontSee('captain')
            ->assertSeeInOrder(['>1</td>', 'Muhammad', 'Gelandang Serang', '>10</td>', '>2</td>', 'Budi Cadangan', 'Penjaga Gawang', '>21</td>'], false)
            ->assertDontSee('Elang Perkasa FC');

        $this->getJson(route('internal.competitions.matches.lineup.export', $match))
            ->assertUnprocessable()->assertJsonValidationErrors('team_competition_id');
        $this->getJson($exportUrl.'&team_competition_id=999999')
            ->assertUnprocessable()->assertJsonValidationErrors('team_competition_id');

        $awayPdf = $this->get(route('internal.competitions.matches.lineup.export', ['match' => $match, 'team_competition_id' => $awayTeam->id]))->assertOk()->getContent();
        $this->assertStringNotContainsString('Budi Cadangan', $awayPdf);
        $this->assertStringNotContainsString('Manajer Garuda', $awayPdf);
        $this->assertStringContainsString('Manajer: Belum ditetapkan', $awayPdf);
        $this->assertStringContainsString('Belum ada DSP tersimpan untuk tim ini.', $awayPdf);

        $homeTeamModel->update(['logo_path' => 'logos/missing.png']);
        $missingLogoPdf = $this->get($exportUrl)->assertOk()->getContent();
        $this->assertStringNotContainsString('/Subtype /Image', $missingLogoPdf);
        Storage::disk('public')->put('logos/unsupported.svg', '<svg></svg>');
        $homeTeamModel->update(['logo_path' => 'logos/unsupported.svg']);
        $unsupportedLogoPdf = $this->get($exportUrl)->assertOk()->getContent();
        $this->assertStringNotContainsString('/Subtype /Image', $unsupportedLogoPdf);

        // Revoking operator assignment blocks download immediately
        $assignment->update(['status' => 'revoked']);
        $this->get($exportUrl)->assertForbidden();
    }

    public function test_dsp_pdf_repeats_headers_across_multiple_pages_for_large_lineups(): void
    {
        $event = Event::factory()->create(['name' => 'Turnamen Banyak Pemain', 'status' => 'published']);
        $sport = Sport::firstOrCreate(
            ['code' => 'football'],
            ['name' => 'Sepak Bola', 'scoring_model' => 'goal_based', 'is_active' => true],
        );
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Besar',
            'slug' => 'liga-besar-pdf',
            'status' => 'ongoing',
        ]);
        $stage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Grup',
            'stage_type' => 'group',
        ]);
        $ruleSet = CompetitionRuleSet::create([
            'competition_id' => $competition->id,
            'version' => 1,
            'status' => 'active',
        ]);
        $home = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create(['name' => 'Tim Besar A'])->id,
            'status' => 'approved',
        ]);
        $away = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create(['name' => 'Tim Besar B'])->id,
            'status' => 'approved',
        ]);
        $match = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $stage->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $home->id,
            'away_team_competition_id' => $away->id,
            'status' => 'scheduled',
        ]);

        $lineup = MatchLineup::create([
            'match_id' => $match->id,
            'team_competition_id' => $home->id,
            'status' => 'submitted',
            'version' => 1,
        ]);

        for ($i = 1; $i <= 30; $i++) {
            $player = Player::create(['full_name' => 'Pemain Panjang Nomor '.$i, 'status' => 'active']);
            $roster = CompetitionRoster::create([
                'competition_id' => $competition->id,
                'team_competition_id' => $home->id,
                'player_id' => $player->id,
                'jersey_number' => (string) $i,
                'position' => 'Gelandang',
                'status' => 'active',
            ]);
            MatchLineupPlayer::create([
                'match_lineup_id' => $lineup->id,
                'team_competition_id' => $home->id,
                'competition_roster_id' => $roster->id,
                'full_name_snapshot' => $player->full_name,
                'jersey_number_snapshot' => (string) $i,
                'position_snapshot' => 'Gelandang',
                'lineup_role' => 'player',
                'is_starter' => $i <= 11,
                'sequence_number' => $i,
            ]);
        }

        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        $pdf = $this->actingAs($admin)
            ->get(route('internal.competitions.matches.lineup.export', ['match' => $match, 'team_competition_id' => $home->id]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Halaman 1 dari 2', $pdf);
        $this->assertStringContainsString('Halaman 2 dari 2', $pdf);
        $this->assertStringContainsString('Tim Besar A \\(lanjutan\\)', $pdf);
    }

    public function test_pdf_images_preserve_aspect_ratio_and_ignore_invalid_bytes(): void
    {
        $pdf = new SimplePdfDocument;
        $image = imagecreatetruecolor(80, 40);
        foreach (['imagejpeg', 'imagepng', 'imagewebp'] as $encode) {
            ob_start();
            $encode($image);
            $bytes = ob_get_clean();
            $this->assertTrue($pdf->drawImage(40, 700, 40, 40, $bytes));
        }
        imagedestroy($image);
        $this->assertFalse($pdf->drawImage(40, 700, 40, 40, '<svg></svg>'));
        $content = $pdf->render();
        $this->assertStringContainsString('/Subtype /Image', $content);
        $this->assertStringContainsString('q 40.00 0 0 20.00', $content);
    }

    public function test_round_robin_scheduler_generates_fixtures_validates_conflicts_and_updates_readiness(): void
    {
        $event = Event::factory()->create(['name' => 'Event Liga RR', 'status' => 'published']);
        $otherEvent = Event::factory()->create(['status' => 'published']);
        $sport = Sport::firstOrCreate(
            ['code' => 'futsal'],
            ['name' => 'Futsal', 'scoring_model' => 'goal_based', 'is_active' => true],
        );
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Futsal RR',
            'slug' => 'liga-futsal-rr',
            'status' => 'ongoing',
        ]);
        $otherCompetition = Competition::create([
            'event_id' => $otherEvent->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Lain',
            'slug' => 'liga-lain-rr',
            'status' => 'draft',
        ]);
        $stage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Penyisihan Grup',
            'stage_type' => 'group',
        ]);
        $group = CompetitionGroup::create([
            'competition_id' => $competition->id,
            'stage_id' => $stage->id,
            'name' => 'Grup A',
        ]);
        $ruleSet = CompetitionRuleSet::create([
            'competition_id' => $competition->id,
            'version' => 1,
            'status' => 'active',
        ]);
        $competition->forceFill(['active_rule_set_id' => $ruleSet->id])->save();

        $venue = Venue::create([
            'event_id' => $event->id,
            'name' => 'GOR Utama',
            'status' => 'active',
        ]);
        $compVenue = CompetitionVenue::create([
            'competition_id' => $competition->id,
            'venue_id' => $venue->id,
            'is_primary' => true,
        ]);

        foreach (['Tim 1', 'Tim 2', 'Tim 3'] as $idx => $name) {
            $tc = TeamCompetition::create([
                'competition_id' => $competition->id,
                'team_id' => Team::factory()->create(['name' => $name])->id,
                'status' => 'approved',
                'seed_number' => $idx + 1,
            ]);
            GroupTeam::create([
                'competition_id' => $competition->id,
                'competition_group_id' => $group->id,
                'team_competition_id' => $tc->id,
                'seed_number' => $idx + 1,
            ]);
        }

        $eventAdmin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $event->id,
            'user_id' => $eventAdmin->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
        ]);

        $this->actingAs($eventAdmin);

        // Readiness shows missing matches initially
        $this->get(route('internal.competitions.matches.index', $competition))
            ->assertOk()
            ->assertSee('Checklist kesiapan jadwal')
            ->assertSee('Belum ada pertandingan terjadwal');

        // Double round-robin for 3 teams = 6 matches
        $this->post(route('internal.competitions.matches.round-robin.store', $competition), [
            'stage_id' => $stage->id,
            'group_id' => $group->id,
            'rule_set_id' => $ruleSet->id,
            'competition_venue_id' => $compVenue->id,
            'starts_at' => '2027-05-01T09:00',
            'match_duration_minutes' => 60,
            'interval_minutes' => 90,
            'double_round_robin' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $matches = MatchGame::where('competition_id', $competition->id)->orderBy('id')->get();
        $this->assertCount(6, $matches);
        $this->assertSame('RR-1', $matches[0]->match_number);
        $this->assertSame('Pekan 1', $matches[0]->round_name);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'match.schedule.round_robin_generated',
            'event_id' => $event->id,
        ]);

        // Re-generating in same stage+group is blocked
        $this->post(route('internal.competitions.matches.round-robin.store', $competition), [
            'stage_id' => $stage->id,
            'group_id' => $group->id,
            'rule_set_id' => $ruleSet->id,
            'starts_at' => '2027-06-01T09:00',
            'match_duration_minutes' => 60,
            'interval_minutes' => 90,
        ])->assertSessionHasErrors('stage_id');

        // Updating match venue/status/round works cleanly
        $firstMatch = $matches->first();
        $this->put(route('internal.competitions.matches.update', [$competition, $firstMatch]), [
            'stage_id' => $firstMatch->stage_id,
            'group_id' => $firstMatch->group_id,
            'rule_set_id' => $firstMatch->rule_set_id,
            'home_team_competition_id' => $firstMatch->home_team_competition_id,
            'away_team_competition_id' => $firstMatch->away_team_competition_id,
            'competition_venue_id' => $compVenue->id,
            'round_name' => 'Pembuka',
            'match_number' => 'F-01',
            'status' => 'postponed',
            'starts_at' => '2027-05-01T09:00',
            'ends_at' => '2027-05-01T10:00',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('postponed', $firstMatch->fresh()->status);
        $this->assertSame('F-01', $firstMatch->fresh()->match_number);
        $this->assertSame('Pembuka', $firstMatch->fresh()->round_name);

        // Cross-event round-robin generation is forbidden
        $this->post(route('internal.competitions.matches.round-robin.store', $otherCompetition), [
            'stage_id' => $stage->id,
            'rule_set_id' => $ruleSet->id,
            'starts_at' => '2027-05-01T09:00',
            'match_duration_minutes' => 60,
            'interval_minutes' => 90,
        ])->assertForbidden();
    }
}
