<?php

namespace Tests\Feature;

use App\Livewire\Public\LiveMatches;
use App\Models\Competition;
use App\Models\CompetitionRoster;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\Event;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\MatchSummary;
use App\Models\Player;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\User;
use App\Support\MatchEventService;
use App\Support\MatchPeriodService;
use App\Support\MatchSummaryService;
use App\Support\MatchSummarySnapshotBuilder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MatchSummaryCoreLogicTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private MatchGame $match;

    private TeamCompetition $home;

    private TeamCompetition $away;

    /** @var array<int, CompetitionRoster> */
    private array $homeRosters = [];

    /** @var array<int, CompetitionRoster> */
    private array $awayRosters = [];

    private CompetitionRoster $unselectedHomeRoster;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create(['status' => 'active']);
        $this->admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        $event = Event::factory()->create(['status' => 'published', 'timezone' => 'Asia/Jakarta']);
        $sport = Sport::firstOrCreate(
            ['code' => 'football'],
            ['name' => 'Sepak Bola', 'scoring_model' => 'goal_based', 'is_active' => true],
        );
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Core Logic',
            'slug' => 'liga-core-logic',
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
            'sport_config' => [
                'periods' => 2,
                'period_minutes' => 25,
                'allow_reentry' => false,
            ],
        ]);

        $this->home = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create(['name' => 'Garuda Utama'])->id,
            'status' => 'approved',
        ]);
        $this->away = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create(['name' => 'Rajawali Muda'])->id,
            'status' => 'approved',
        ]);

        $this->match = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $stage->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $this->home->id,
            'away_team_competition_id' => $this->away->id,
            'match_number' => '80',
            'starts_at' => '2026-12-12 06:00:00',
            'status' => 'scheduled',
        ]);

        foreach ([1 => ['home', $this->home], 2 => ['away', $this->away]] as [$side, $teamComp]) {
            $lineup = MatchLineup::create([
                'match_id' => $this->match->id,
                'team_competition_id' => $teamComp->id,
                'status' => 'submitted',
                'version' => 1,
            ]);

            for ($i = 1; $i <= 4; $i++) {
                $player = Player::create(['full_name' => ucfirst($side)." Pemain {$i}", 'status' => 'active']);
                $roster = CompetitionRoster::create([
                    'competition_id' => $competition->id,
                    'team_competition_id' => $teamComp->id,
                    'player_id' => $player->id,
                    'jersey_number' => (string) $i,
                    'position' => $i === 1 ? 'PG' : 'TG',
                    'status' => 'active',
                ]);
                MatchLineupPlayer::create([
                    'match_lineup_id' => $lineup->id,
                    'team_competition_id' => $teamComp->id,
                    'competition_roster_id' => $roster->id,
                    'full_name_snapshot' => $player->full_name,
                    'jersey_number_snapshot' => (string) $i,
                    'position_snapshot' => $roster->position,
                    'lineup_role' => $i === 1 ? 'captain' : 'player',
                    'is_starter' => $i <= 2,
                    'is_captain' => $i === 1,
                    'sequence_number' => $i,
                ]);

                if ($side === 'home') {
                    $this->homeRosters[$i] = $roster;
                } else {
                    $this->awayRosters[$i] = $roster;
                }
            }
        }

        $extraPlayer = Player::create(['full_name' => 'Pemain Tidak Masuk DSP', 'status' => 'active']);
        $this->unselectedHomeRoster = CompetitionRoster::create([
            'competition_id' => $competition->id,
            'team_competition_id' => $this->home->id,
            'player_id' => $extraPlayer->id,
            'jersey_number' => '99',
            'position' => 'DP',
            'status' => 'active',
        ]);
    }

    public function test_dsp_saves_captain_snapshot_rejects_multiple_captains_and_locks_at_kickoff(): void
    {
        // Reject more than one captain per team.
        $this->actingAs($this->admin)
            ->post(route('internal.competitions.matches.lineup.store', $this->match), [
                'team_competition_id' => $this->home->id,
                'players' => [
                    ['selected' => '1', 'competition_roster_id' => $this->homeRosters[1]->id, 'is_starter' => '1', 'is_captain' => '1'],
                    ['selected' => '1', 'competition_roster_id' => $this->homeRosters[2]->id, 'is_starter' => '1', 'is_captain' => '1'],
                ],
            ])
            ->assertSessionHasErrors('players');

        // Valid save stores single captain snapshot.
        $this->actingAs($this->admin)
            ->post(route('internal.competitions.matches.lineup.store', $this->match), [
                'team_competition_id' => $this->home->id,
                'players' => [
                    ['selected' => '1', 'competition_roster_id' => $this->homeRosters[1]->id, 'is_starter' => '1', 'is_captain' => '0'],
                    ['selected' => '1', 'competition_roster_id' => $this->homeRosters[2]->id, 'is_starter' => '1', 'is_captain' => '1'],
                    ['selected' => '1', 'competition_roster_id' => $this->homeRosters[3]->id, 'is_starter' => '0', 'is_captain' => '0'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('match_lineup_players', [
            'competition_roster_id' => $this->homeRosters[2]->id,
            'is_captain' => true,
        ]);

        // Kickoff via MatchPeriodService freezes DSP immediately.
        app(MatchPeriodService::class)->startPeriod($this->match, 1, $this->admin->id);
        $this->assertTrue($this->match->fresh()->isDspLocked());

        $this->actingAs($this->admin)
            ->post(route('internal.competitions.matches.lineup.store', $this->match), [
                'team_competition_id' => $this->home->id,
                'players' => [
                    ['selected' => '1', 'competition_roster_id' => $this->homeRosters[1]->id, 'is_starter' => '1'],
                ],
            ])
            ->assertSessionHasErrors('players');
    }

    public function test_public_live_match_shows_both_lineups_and_refreshes_the_clock_and_report(): void
    {
        $this->freezeTime();
        app(MatchPeriodService::class)->startPeriod($this->match, 1, $this->admin->id, now()->subMinutes(24));
        $goal = app(MatchEventService::class)->record($this->match, [
            'team_competition_id' => $this->home->id,
            'event_type' => 'goal',
            'competition_roster_id' => $this->homeRosters[1]->id,
        ], $this->admin->id);

        $live = Livewire::test(LiveMatches::class)
            ->assertSee('25′')->assertSee('Gol')->assertSee('Lineup')
            ->assertSee('Home Pemain 2')->assertSee('Away Pemain 4')->assertSee('Cadangan')
            ->assertDontSee('Pemain Tidak Masuk DSP');

        $goal->update(['voided_at' => now()]);
        $this->travel(2)->minutes();
        $live->call('$refresh')->assertSee('25+2′')->assertDontSee('Gol');
    }

    public function test_period_lifecycle_and_server_clock_compute_regulation_and_stoppage_minutes(): void
    {
        $service = app(MatchPeriodService::class);
        $kickoff = now()->subMinutes(10);
        $period1 = $service->startPeriod($this->match, 1, $this->admin->id, $kickoff);

        $this->assertSame('live', $this->match->fresh()->status);

        // At 10m30s elapsed -> minute 11, no stoppage.
        $clock = $service->currentClock($this->match, $kickoff->copy()->addMinutes(10)->addSeconds(30));
        $this->assertSame(['period_number' => 1, 'clock_minute' => 11, 'stoppage_minute' => null], $clock);

        // At 27m10s elapsed on a 25-minute period -> minute 25+3.
        $stoppage = $service->currentClock($this->match, $kickoff->copy()->addMinutes(27)->addSeconds(10));
        $this->assertSame(['period_number' => 1, 'clock_minute' => 25, 'stoppage_minute' => 3], $stoppage);

        // Starting period 2 while period 1 is open is rejected.
        try {
            $service->startPeriod($this->match, 2, $this->admin->id);
            $this->fail('Expected ValidationException when starting overlapping period.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('period_number', $e->errors());
        }

        $service->endPeriod($this->match, 1, $this->admin->id, $kickoff->copy()->addMinutes(28));
        $this->assertSame('break', $this->match->fresh()->status);
        $this->assertNotNull($period1->fresh()->ended_at);

        // Period 2 clock starts from minute 26 (25 + 1).
        $p2Start = $kickoff->copy()->addMinutes(38);
        $service->startPeriod($this->match, 2, $this->admin->id, $p2Start);
        $p2Clock = $service->currentClock($this->match, $p2Start->copy()->addMinutes(4));
        $this->assertSame(['period_number' => 2, 'clock_minute' => 30, 'stoppage_minute' => null], $p2Clock);
    }

    public function test_goals_enforce_dsp_on_pitch_rules_sync_score_and_support_own_goals_and_assists(): void
    {
        app(MatchPeriodService::class)->startPeriod($this->match, 1, $this->admin->id);
        $events = app(MatchEventService::class);

        // Non-DSP player rejected.
        try {
            $events->record($this->match, [
                'team_competition_id' => $this->home->id,
                'event_type' => 'goal',
                'competition_roster_id' => $this->unselectedHomeRoster->id,
                'period_number' => 1,
                'clock_minute' => 5,
            ], $this->admin->id);
            $this->fail('Expected ValidationException for non-DSP scorer.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('competition_roster_id', $e->errors());
        }

        // Bench player (#3) rejected.
        try {
            $events->record($this->match, [
                'team_competition_id' => $this->home->id,
                'event_type' => 'goal',
                'competition_roster_id' => $this->homeRosters[3]->id,
                'period_number' => 1,
                'clock_minute' => 6,
            ], $this->admin->id);
            $this->fail('Expected ValidationException for bench scorer.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('competition_roster_id', $e->errors());
        }

        // Starter #1 scores assisted by starter #2 -> home_score becomes 1.
        $events->record($this->match, [
            'team_competition_id' => $this->home->id,
            'event_type' => 'goal',
            'competition_roster_id' => $this->homeRosters[1]->id,
            'related_roster_id' => $this->homeRosters[2]->id,
            'period_number' => 1,
            'clock_minute' => 12,
        ], $this->admin->id);

        $this->assertSame(1, $this->match->fresh()->home_score);
        $this->assertSame(0, $this->match->fresh()->away_score);

        // Own goal by away starter #1 credits home team (home_score becomes 2), and rejects assist.
        try {
            $events->record($this->match, [
                'team_competition_id' => $this->away->id,
                'event_type' => 'goal',
                'competition_roster_id' => $this->awayRosters[1]->id,
                'related_roster_id' => $this->awayRosters[2]->id,
                'own_goal' => true,
                'period_number' => 1,
                'clock_minute' => 19,
            ], $this->admin->id);
            $this->fail('Expected ValidationException for own goal with assist.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('related_roster_id', $e->errors());
        }

        $events->record($this->match, [
            'team_competition_id' => $this->away->id,
            'event_type' => 'goal',
            'competition_roster_id' => $this->awayRosters[1]->id,
            'own_goal' => true,
            'period_number' => 1,
            'clock_minute' => 20,
        ], $this->admin->id);

        $this->assertSame(2, $this->match->fresh()->home_score);
        $this->assertSame(0, $this->match->fresh()->away_score);
    }

    public function test_second_yellow_requires_confirmation_and_sends_player_off(): void
    {
        app(MatchPeriodService::class)->startPeriod($this->match, 1, $this->admin->id);
        $events = app(MatchEventService::class);

        $events->record($this->match, [
            'team_competition_id' => $this->home->id,
            'event_type' => 'yellow_card',
            'competition_roster_id' => $this->homeRosters[2]->id,
            'period_number' => 1,
            'clock_minute' => 10,
        ], $this->admin->id);

        // Second yellow without confirmation fails.
        try {
            $events->record($this->match, [
                'team_competition_id' => $this->home->id,
                'event_type' => 'yellow_card',
                'competition_roster_id' => $this->homeRosters[2]->id,
                'period_number' => 1,
                'clock_minute' => 18,
            ], $this->admin->id);
            $this->fail('Expected confirmation prompt on second yellow card.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('confirm_second_yellow', $e->errors());
        }

        // Confirmed second yellow marks dismissal.
        $secondYellow = $events->record($this->match, [
            'team_competition_id' => $this->home->id,
            'event_type' => 'yellow_card',
            'competition_roster_id' => $this->homeRosters[2]->id,
            'confirm_second_yellow' => true,
            'period_number' => 1,
            'clock_minute' => 18,
        ], $this->admin->id);

        $this->assertTrue($secondYellow->event_data['second_yellow'] ?? false);

        // Sent-off player cannot score afterwards.
        try {
            $events->record($this->match, [
                'team_competition_id' => $this->home->id,
                'event_type' => 'goal',
                'competition_roster_id' => $this->homeRosters[2]->id,
                'period_number' => 1,
                'clock_minute' => 22,
            ], $this->admin->id);
            $this->fail('Sent-off player should not be able to score.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('competition_roster_id', $e->errors());
        }
    }

    public function test_substitutions_track_pitch_state_and_enforce_reentry_regulation(): void
    {
        app(MatchPeriodService::class)->startPeriod($this->match, 1, $this->admin->id);
        $events = app(MatchEventService::class);

        // Sub out #2 (starter) -> sub in #3 (bench) at minute 15.
        $events->record($this->match, [
            'team_competition_id' => $this->home->id,
            'event_type' => 'substitution',
            'competition_roster_id' => $this->homeRosters[2]->id,
            'related_roster_id' => $this->homeRosters[3]->id,
            'period_number' => 1,
            'clock_minute' => 15,
        ], $this->admin->id);

        // Now #3 is on pitch and can score; #2 is off pitch and cannot.
        $events->record($this->match, [
            'team_competition_id' => $this->home->id,
            'event_type' => 'goal',
            'competition_roster_id' => $this->homeRosters[3]->id,
            'period_number' => 1,
            'clock_minute' => 20,
        ], $this->admin->id);
        $this->assertSame(1, $this->match->fresh()->home_score);

        // Re-entry is disabled in ruleSet -> bringing #2 back in fails.
        try {
            $events->record($this->match, [
                'team_competition_id' => $this->home->id,
                'event_type' => 'substitution',
                'competition_roster_id' => $this->homeRosters[3]->id,
                'related_roster_id' => $this->homeRosters[2]->id,
                'period_number' => 2,
                'is_halftime' => true,
            ], $this->admin->id);
            $this->fail('Expected ValidationException when re-entry is disabled.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('related_roster_id', $e->errors());
        }

        // Enable rolling re-entry -> #2 can re-enter at HT and go out again at minute 40.
        $this->match->ruleSet->update([
            'sport_config' => ['periods' => 2, 'period_minutes' => 25, 'allow_reentry' => true],
        ]);

        $events->record($this->match, [
            'team_competition_id' => $this->home->id,
            'event_type' => 'substitution',
            'competition_roster_id' => $this->homeRosters[3]->id,
            'related_roster_id' => $this->homeRosters[2]->id,
            'period_number' => 2,
            'is_halftime' => true,
        ], $this->admin->id);

        $events->record($this->match, [
            'team_competition_id' => $this->home->id,
            'event_type' => 'substitution',
            'competition_roster_id' => $this->homeRosters[2]->id,
            'related_roster_id' => $this->homeRosters[3]->id,
            'period_number' => 2,
            'clock_minute' => 40,
        ], $this->admin->id);

        $snapshot = app(MatchSummarySnapshotBuilder::class)->build($this->match->fresh());
        $homePlayers = collect($snapshot['teams'][0]['players']);
        $this->assertSame('15, HT, 40', $homePlayers->firstWhere('number', '2')['substitutions']);
        $this->assertSame('15, HT, 40', $homePlayers->firstWhere('number', '3')['substitutions']);
    }

    public function test_client_uuid_prevents_duplicate_events_and_void_recalculates_score_without_deleting(): void
    {
        app(MatchPeriodService::class)->startPeriod($this->match, 1, $this->admin->id);
        $events = app(MatchEventService::class);
        $uuid = fake()->uuid();

        $first = $events->record($this->match, [
            'client_uuid' => $uuid,
            'team_competition_id' => $this->home->id,
            'event_type' => 'goal',
            'competition_roster_id' => $this->homeRosters[1]->id,
            'period_number' => 1,
            'clock_minute' => 11,
        ], $this->admin->id);

        // Retry with same UUID returns the exact same record without duplicating score.
        $retry = $events->record($this->match, [
            'client_uuid' => $uuid,
            'team_competition_id' => $this->home->id,
            'event_type' => 'goal',
            'competition_roster_id' => $this->homeRosters[1]->id,
            'period_number' => 1,
            'clock_minute' => 11,
        ], $this->admin->id);

        $this->assertSame($first->id, $retry->id);
        $this->assertSame(1, $this->match->events()->count());
        $this->assertSame(1, $this->match->fresh()->home_score);

        // Voiding the goal preserves history and decrements score back to 0.
        $voided = $events->void($first, 'Gol dianulir wasit karena offside', $this->admin->id);
        $this->assertNotNull($voided->voided_at);
        $this->assertSame('Gol dianulir wasit karena offside', $voided->void_reason);
        $this->assertSame($this->admin->id, $voided->voided_by);
        $this->assertSame(1, $this->match->events()->count());
        $this->assertSame(0, $this->match->fresh()->home_score);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'match.event.voided',
            'subject_id' => $first->id,
        ]);
    }

    public function test_summary_finalize_reconciles_score_locks_immutable_snapshot_and_revise_preserves_previous_version(): void
    {
        app(MatchPeriodService::class)->startPeriod($this->match, 1, $this->admin->id);
        $events = app(MatchEventService::class);
        $summaries = app(MatchSummaryService::class);

        $events->record($this->match, [
            'team_competition_id' => $this->home->id,
            'event_type' => 'goal',
            'competition_roster_id' => $this->homeRosters[1]->id,
            'period_number' => 1,
            'clock_minute' => 14,
        ], $this->admin->id);

        // Cannot finalize summary while match is still live.
        try {
            $summaries->finalize($this->match, $this->admin->id);
            $this->fail('Expected ValidationException before match finishes.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('summary', $e->errors());
        }

        // Mismatched manual score vs goal events rejected (AC-035).
        $this->match->update(['status' => 'finished', 'home_score' => 3, 'away_score' => 0]);
        try {
            $summaries->finalize($this->match, $this->admin->id);
            $this->fail('Expected ValidationException when score mismatches goal count.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('score', $e->errors());
        }

        // Zero valid goals with non-zero score (or after voiding) is also rejected (AC-035).
        $otherMatch = MatchGame::create([
            'competition_id' => $this->match->competition_id,
            'stage_id' => $this->match->stage_id,
            'rule_set_id' => $this->match->rule_set_id,
            'home_team_competition_id' => $this->home->id,
            'away_team_competition_id' => $this->away->id,
            'match_number' => '81',
            'status' => 'finished',
            'home_score' => 1,
            'away_score' => 0,
        ]);
        try {
            $summaries->finalize($otherMatch, $this->admin->id);
            $this->fail('Expected ValidationException when score is 1-0 with 0 valid goals.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('score', $e->errors());
        }

        // 0-0 finished match with 0 goals is allowed.
        $otherMatch->update(['home_score' => 0, 'away_score' => 0]);
        $zeroDrawSummary = $summaries->finalize($otherMatch, $this->admin->id);
        $this->assertSame('final', $zeroDrawSummary->status);

        // Fix score to match active goal events -> finalize succeeds (v1).
        $this->match->update(['home_score' => 1, 'away_score' => 0]);
        $v1 = $summaries->finalize($this->match, $this->admin->id);

        $this->assertSame(1, $v1->version);
        $this->assertSame('final', $v1->status);
        $this->assertSame($this->admin->id, $v1->finalized_by);
        $this->assertNotNull($v1->finalized_at);
        $this->assertSame('Garuda Utama', $v1->snapshot['teams'][0]['name']);

        // Mutating team name later does NOT alter v1 snapshot.
        $this->home->team->update(['name' => 'Garuda Nama Baru']);
        $this->assertSame('Garuda Utama', $v1->fresh()->snapshot['teams'][0]['name']);

        // Second finalize without revise is rejected.
        try {
            $summaries->finalize($this->match, $this->admin->id);
            $this->fail('Expected ValidationException on second finalize.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('summary', $e->errors());
        }

        // Post-final revision creates version 2 while keeping version 1 intact (AC-039).
        $v2 = $summaries->revise($this->match, 'Perbaikan nama tim resmi setelah verifikasi panitia', $this->admin->id);

        $this->assertSame(2, $v2->version);
        $this->assertSame('final', $v2->status);
        $this->assertSame('Garuda Nama Baru', $v2->snapshot['teams'][0]['name']);
        $this->assertSame('Perbaikan nama tim resmi setelah verifikasi panitia', $v2->snapshot['revision_reason']);
        $this->assertSame('Garuda Utama', MatchSummary::whereKey($v1->id)->firstOrFail()->snapshot['teams'][0]['name']);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'match.summary.revised',
            'subject_id' => $v2->id,
        ]);
    }

    public function test_snapshot_builder_abbreviates_verbose_positions_for_compact_summary_column(): void
    {
        $positionSamples = [
            'Penjaga Gawang' => 'PG',
            'Kiper' => 'PG',
            'Bek Tengah' => 'BK',
            'Gelandang Serang' => 'TG',
            'Penyerang' => 'DP',
            'Anchor' => 'ANC',
            'Flank' => 'FLK',
            'Pivot' => 'PVT',
            'Libero' => 'LIB',
            'CB' => 'CB',
        ];

        $lineup = MatchLineup::where('match_id', $this->match->id)
            ->where('team_competition_id', $this->home->id)
            ->firstOrFail();
        $lineup->players()->delete();

        $seq = 1;
        foreach ($positionSamples as $fullPosition => $expectedCode) {
            $player = Player::create(['full_name' => 'Pemain '.$fullPosition, 'status' => 'active']);
            $roster = CompetitionRoster::create([
                'competition_id' => $this->match->competition_id,
                'team_competition_id' => $this->home->id,
                'player_id' => $player->id,
                'jersey_number' => (string) (20 + $seq),
                'position' => $fullPosition,
                'status' => 'active',
            ]);
            MatchLineupPlayer::create([
                'match_lineup_id' => $lineup->id,
                'team_competition_id' => $this->home->id,
                'competition_roster_id' => $roster->id,
                'full_name_snapshot' => $player->full_name,
                'jersey_number_snapshot' => (string) (20 + $seq),
                'position_snapshot' => $fullPosition,
                'is_starter' => $seq <= 9,
                'sequence_number' => $seq,
            ]);
            $seq++;
        }

        $snapshot = app(MatchSummarySnapshotBuilder::class)->build($this->match->fresh());
        $actualCodes = collect($snapshot['teams'][0]['players'])
            ->take(count($positionSamples))
            ->pluck('position')
            ->all();

        $this->assertSame(array_values($positionSamples), $actualCodes);
    }
}
