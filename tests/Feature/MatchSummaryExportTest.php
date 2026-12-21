<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionRoster;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\MatchEvent;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\MatchOfficial;
use App\Models\MatchPeriod;
use App\Models\MatchSummary;
use App\Models\MatchTeamDetail;
use App\Models\MatchTeamStaff;
use App\Models\MatchUserAssignment;
use App\Models\Permission;
use App\Models\Player;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\User;
use App\Support\MatchSummaryPdfExporter;
use App\Support\MatchSummarySnapshotBuilder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MatchSummaryExportTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    private Event $otherEvent;

    private MatchGame $match;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->event = Event::factory()->create([
            'name' => 'Turnamen Uji Match Summary',
            'status' => 'published',
            'timezone' => 'Asia/Jakarta',
            'contact_phone' => '081999111222',
            'contact_email' => 'private-event@example.test',
        ]);
        $this->otherEvent = Event::factory()->create([
            'name' => 'Turnamen Event Lain',
            'status' => 'published',
        ]);

        $sport = Sport::firstOrCreate(
            ['code' => 'football'],
            ['name' => 'Sepak Bola', 'scoring_model' => 'goal_based', 'is_active' => true],
        );

        $competition = Competition::create([
            'event_id' => $this->event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Uji U-15',
            'slug' => 'liga-uji-u15',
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
            'sport_config' => ['periods' => 2, 'period_minutes' => 25],
        ]);

        $homeTeamModel = Team::factory()->create([
            'name' => 'Garuda Muda FC',
            'contact_phone' => '081200000111',
            'contact_email' => 'garuda-private@example.test',
        ]);
        $awayTeamModel = Team::factory()->create([
            'name' => 'Elang Jaya FC',
            'contact_phone' => '081200000222',
            'contact_email' => 'elang-private@example.test',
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

        $this->match = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $stage->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $homeTeam->id,
            'away_team_competition_id' => $awayTeam->id,
            'match_number' => '80',
            'starts_at' => '2026-12-12 06:00:00',
            'status' => 'finished',
            'home_score' => 1,
            'away_score' => 0,
            'weather' => 'Cerah',
            'temperature_c' => 28,
        ]);

        MatchPeriod::create([
            'match_id' => $this->match->id,
            'period_number' => 1,
            'started_at' => '2026-12-12 06:00:00',
            'ended_at' => '2026-12-12 06:25:00',
        ]);
        MatchTeamDetail::create([
            'match_id' => $this->match->id,
            'team_competition_id' => $homeTeam->id,
            'shirt_color' => 'Putih',
            'shorts_color' => 'Hijau',
            'socks_color' => 'Putih',
        ]);
        MatchTeamStaff::create([
            'match_id' => $this->match->id,
            'team_competition_id' => $homeTeam->id,
            'role' => 'Pelatih Kepala',
            'name' => 'Budi Pelatih',
        ]);
        MatchOfficial::create([
            'match_id' => $this->match->id,
            'role' => 'Wasit',
            'name' => 'Damar Wasit',
            'organization' => 'PSSI Bandung',
        ]);

        $player = Player::create([
            'full_name' => 'Andi Kapten',
            'status' => 'active',
        ]);
        $roster = CompetitionRoster::create([
            'competition_id' => $competition->id,
            'team_competition_id' => $homeTeam->id,
            'player_id' => $player->id,
            'jersey_number' => '10',
            'position' => 'TG',
            'status' => 'active',
        ]);
        $lineup = MatchLineup::create([
            'match_id' => $this->match->id,
            'team_competition_id' => $homeTeam->id,
            'status' => 'submitted',
            'version' => 1,
        ]);
        MatchLineupPlayer::create([
            'match_lineup_id' => $lineup->id,
            'team_competition_id' => $homeTeam->id,
            'competition_roster_id' => $roster->id,
            'full_name_snapshot' => 'Andi Kapten',
            'jersey_number_snapshot' => '10',
            'position_snapshot' => 'TG',
            'lineup_role' => 'captain',
            'is_starter' => true,
            'is_captain' => true,
            'sequence_number' => 1,
        ]);

        MatchEvent::create([
            'match_id' => $this->match->id,
            'competition_id' => $competition->id,
            'team_competition_id' => $homeTeam->id,
            'competition_roster_id' => $roster->id,
            'event_type' => 'goal',
            'period_number' => 1,
            'clock_minute' => 18,
            'occurred_at' => '2026-12-12 06:18:00',
        ]);
    }

    public function test_missing_pdf_browser_returns_private_printable_summary(): void
    {
        $this->partialMock(MatchSummaryPdfExporter::class, function ($mock): void {
            $mock->shouldReceive('render')->once()->andReturnNull();
        });

        $response = $this->actingAs($this->eventAdminForExport())
            ->get(route('internal.scores.summary.export', $this->match));

        $response->assertOk()->assertSee('window.print()', false)->assertSee('Cetak atau simpan sebagai PDF')
            ->assertSee('DRAFT')->assertSee('Garuda Muda FC')->assertDontSee('private-event@example.test')
            ->assertHeaderMissing('Content-Disposition');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
    }

    private function eventAdminForExport(): User
    {
        $eventAdmin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $this->event->id,
            'user_id' => $eventAdmin->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
            'status' => 'active',
        ]);

        return $eventAdmin;
    }

    public function test_authorized_event_admin_downloads_private_draft_pdf_with_draft_marker(): void
    {
        $response = $this->actingAs($this->eventAdminForExport())
            ->get(route('internal.scores.summary.export', $this->match));

        if (str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->assertOk()->assertSee('window.print()', false);
            $this->markTestSkipped('Chrome atau Chromium diperlukan untuk menguji unduhan PDF langsung.');
        }

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'attachment; filename="match-summary-'.$this->match->id.'.pdf"');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);

        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);

        $tempPdf = tempnam(sys_get_temp_dir(), 'ms-export-test-');
        $this->assertNotFalse($tempPdf);
        try {
            file_put_contents($tempPdf, $pdf);
            $textProcess = new Process(['pdftotext', '-layout', $tempPdf, '-']);
            $textProcess->mustRun();
            $text = $textProcess->getOutput();

            $this->assertStringContainsString('DRAFT', $text);
            $this->assertStringContainsString('Garuda Muda FC', $text);
            $this->assertStringContainsString('Andi Kapten (C)', $text);
            $this->assertStringContainsString('Budi Pelatih', $text);
            $this->assertStringContainsString('Damar Wasit', $text);
            $this->assertStringNotContainsString('081999111222', $text);
            $this->assertStringNotContainsString('private-event@example.test', $text);
            $this->assertStringNotContainsString('garuda-private@example.test', $text);
        } finally {
            @unlink($tempPdf);
        }
    }

    public function test_pdf_uses_custom_roles_without_displacing_named_positions(): void
    {
        MatchTeamStaff::factory()->create([
            'match_id' => $this->match->id,
            'team_competition_id' => $this->match->home_team_competition_id,
            'role' => 'Manajer Tim',
            'name' => 'Ani Pratiwi',
        ]);
        MatchOfficial::factory()->create([
            'match_id' => $this->match->id,
            'role' => 'Pencatat Waktu',
            'name' => 'Ira Susanti',
            'organization' => 'Panitia Daerah',
        ]);
        $summary = new MatchSummary(['snapshot' => app(MatchSummarySnapshotBuilder::class)->build($this->match)]);
        $summary->setRelation('match', $this->match);

        $html = app(MatchSummaryPdfExporter::class)->html($summary);

        $this->assertStringContainsString('<td>Manajer Tim</td>', $html);
        $this->assertStringContainsString('<td>Budi Pelatih</td><td>Ani Pratiwi</td>', $html);
        $this->assertMatchesRegularExpression('~<td>Wasit</td>\s*<td>Damar Wasit</td>~', $html);
        $this->assertMatchesRegularExpression('~<td>Pencatat Waktu</td>\s*<td>Ira Susanti</td>\s*<td>Panitia Daerah</td>~', $html);
    }

    public function test_finalized_summary_omits_draft_marker_and_uses_persisted_snapshot(): void
    {
        $snapshot = app(MatchSummarySnapshotBuilder::class)->build($this->match);
        $snapshot['venue'] = 'Stadion Snapshot Final';

        $summary = MatchSummary::create([
            'match_id' => $this->match->id,
            'version' => 1,
            'status' => 'final',
            'snapshot' => $snapshot,
            'finalized_at' => now(),
        ]);

        $html = app(MatchSummaryPdfExporter::class)->html($summary);

        $this->assertStringContainsString('Stadion Snapshot Final', $html);
        $this->assertStringNotContainsString('class="draft"', $html);
        $this->assertStringNotContainsString('(DRAFT)', $html);
    }

    public function test_authorized_operator_sees_button_and_can_download_while_operator_without_export_permission_cannot(): void
    {
        $operator = User::factory()->create(['status' => 'active']);
        $assignment = MatchUserAssignment::create([
            'match_id' => $this->match->id,
            'user_id' => $operator->id,
            'role_id' => Role::where('code', 'match_operator')->firstOrFail()->id,
            'status' => 'active',
        ]);

        $this->actingAs($operator)
            ->get(route('internal.scores.show', $this->match))
            ->assertOk()
            ->assertSee('Unduh PDF Match Summary')
            ->assertSee(route('internal.scores.summary.export', $this->match), false);

        $this->mock(MatchSummaryPdfExporter::class, function ($mock): void {
            $mock->shouldReceive('render')->once()->andReturn('%PDF-1.4 stub');
        });

        $this->actingAs($operator)
            ->get(route('internal.scores.summary.export', $this->match))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Revoked assignment immediately blocks download.
        $assignment->update(['status' => 'revoked']);
        $this->actingAs($operator)
            ->get(route('internal.scores.summary.export', $this->match))
            ->assertForbidden();

        // Operator with score access but WITHOUT match_summaries.export_pdf sees no button and gets 403.
        $scoreOnlyRole = Role::create([
            'code' => 'score_only_operator',
            'name' => 'Score Only Operator',
            'scope' => 'match',
        ]);
        $scoreOnlyRole->permissions()->attach(Permission::where('code', 'matches.score.update')->firstOrFail());

        $scoreOnlyOperator = User::factory()->create(['status' => 'active']);
        MatchUserAssignment::create([
            'match_id' => $this->match->id,
            'user_id' => $scoreOnlyOperator->id,
            'role_id' => $scoreOnlyRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($scoreOnlyOperator)
            ->get(route('internal.scores.show', $this->match))
            ->assertOk()
            ->assertDontSee('Unduh PDF Match Summary');

        $this->actingAs($scoreOnlyOperator)
            ->get(route('internal.scores.summary.export', $this->match))
            ->assertForbidden();
    }

    public function test_unauthorized_users_and_event_admin_without_permission_receive_403(): void
    {
        $plainUser = User::factory()->create(['status' => 'active']);
        $this->actingAs($plainUser)
            ->get(route('internal.scores.summary.export', $this->match))
            ->assertForbidden();

        $eventViewerRole = Role::create([
            'code' => 'event_viewer_no_export',
            'name' => 'Event Viewer Tanpa Export',
            'scope' => 'event',
        ]);
        $eventViewerRole->permissions()->attach(Permission::where('code', 'events.view')->firstOrFail());

        $sameEventNoPerm = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $this->event->id,
            'user_id' => $sameEventNoPerm->id,
            'role_id' => $eventViewerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($sameEventNoPerm)
            ->get(route('internal.scores.summary.export', $this->match))
            ->assertForbidden();
    }

    public function test_event_admin_from_different_event_receives_403(): void
    {
        $otherEventAdmin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $this->otherEvent->id,
            'user_id' => $otherEventAdmin->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
            'status' => 'active',
        ]);

        $this->actingAs($otherEventAdmin)
            ->get(route('internal.scores.summary.export', $this->match))
            ->assertForbidden();
    }

    public function test_guest_cannot_access_pdf_and_is_redirected_to_login(): void
    {
        $this->get(route('internal.scores.summary.export', $this->match))
            ->assertRedirect(route('login'));
    }
}
