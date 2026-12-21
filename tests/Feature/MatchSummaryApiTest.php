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
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MatchSummaryApiTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $eventAdmin;

    private User $otherEventAdmin;

    private User $operator;

    private User $unassignedOperator;

    private Event $event;

    private Competition $competition;

    private MatchGame $match;

    private MatchGame $otherMatch;

    private TeamCompetition $home;

    private TeamCompetition $away;

    private TeamCompetition $otherTeam;

    /** @var array<int, CompetitionRoster> */
    private array $homeRosters = [];

    /** @var array<int, CompetitionRoster> */
    private array $awayRosters = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $superAdminRole = Role::where('code', 'super_admin')->firstOrFail();
        $eventAdminRole = Role::where('code', 'event_admin')->firstOrFail();
        $operatorRole = Role::where('code', 'match_operator')->firstOrFail();

        $this->superAdmin = User::factory()->create(['status' => 'active']);
        $this->superAdmin->roles()->attach($superAdminRole);

        $this->event = Event::factory()->create(['status' => 'published', 'timezone' => 'Asia/Jakarta']);
        $otherEvent = Event::factory()->create(['status' => 'published', 'timezone' => 'Asia/Jakarta']);

        $sport = Sport::firstOrCreate(
            ['code' => 'football'],
            ['name' => 'Sepak Bola', 'scoring_model' => 'goal_based', 'is_active' => true],
        );

        $this->competition = Competition::create([
            'event_id' => $this->event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga API Match Summary',
            'slug' => 'liga-api-match-summary',
            'status' => 'ongoing',
        ]);
        $stage = CompetitionStage::create([
            'competition_id' => $this->competition->id,
            'name' => 'Grup A',
            'stage_type' => 'group',
        ]);
        $ruleSet = CompetitionRuleSet::create([
            'competition_id' => $this->competition->id,
            'version' => 1,
            'status' => 'active',
            'sport_config' => [
                'periods' => 2,
                'period_minutes' => 25,
                'allow_reentry' => false,
                'extra_time_enabled' => false,
                'penalty_shootout_enabled' => false,
            ],
        ]);
        $this->competition->update(['active_rule_set_id' => $ruleSet->id]);

        $this->home = TeamCompetition::create([
            'competition_id' => $this->competition->id,
            'team_id' => Team::factory()->create(['name' => 'Garuda Bandung'])->id,
            'status' => 'approved',
        ]);
        $this->away = TeamCompetition::create([
            'competition_id' => $this->competition->id,
            'team_id' => Team::factory()->create(['name' => 'Elang Nusantara'])->id,
            'status' => 'approved',
        ]);

        $this->match = MatchGame::create([
            'competition_id' => $this->competition->id,
            'stage_id' => $stage->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $this->home->id,
            'away_team_competition_id' => $this->away->id,
            'match_number' => '80',
            'starts_at' => '2026-12-12 06:00:00',
            'status' => 'scheduled',
        ]);

        // Second event + competition + match for cross-event & cross-match isolation checks
        $otherComp = Competition::create([
            'event_id' => $otherEvent->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Event Lain',
            'slug' => 'liga-event-lain',
            'status' => 'ongoing',
        ]);
        $otherStage = CompetitionStage::create([
            'competition_id' => $otherComp->id,
            'name' => 'Grup B',
            'stage_type' => 'group',
        ]);
        $otherRule = CompetitionRuleSet::create([
            'competition_id' => $otherComp->id,
            'version' => 1,
            'status' => 'active',
            'sport_config' => ['periods' => 2, 'period_minutes' => 25],
        ]);
        $this->otherTeam = TeamCompetition::create([
            'competition_id' => $otherComp->id,
            'team_id' => Team::factory()->create(['name' => 'Tim Luar'])->id,
            'status' => 'approved',
        ]);
        $otherAway = TeamCompetition::create([
            'competition_id' => $otherComp->id,
            'team_id' => Team::factory()->create(['name' => 'Tim Luar B'])->id,
            'status' => 'approved',
        ]);
        $this->otherMatch = MatchGame::create([
            'competition_id' => $otherComp->id,
            'stage_id' => $otherStage->id,
            'rule_set_id' => $otherRule->id,
            'home_team_competition_id' => $this->otherTeam->id,
            'away_team_competition_id' => $otherAway->id,
            'match_number' => '99',
            'status' => 'scheduled',
        ]);

        // Users & scoped assignments
        $this->eventAdmin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $this->event->id,
            'user_id' => $this->eventAdmin->id,
            'role_id' => $eventAdminRole->id,
            'status' => 'active',
        ]);

        $this->otherEventAdmin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $otherEvent->id,
            'user_id' => $this->otherEventAdmin->id,
            'role_id' => $eventAdminRole->id,
            'status' => 'active',
        ]);

        $this->operator = User::factory()->create(['status' => 'active']);
        MatchUserAssignment::create([
            'match_id' => $this->match->id,
            'user_id' => $this->operator->id,
            'role_id' => $operatorRole->id,
            'status' => 'active',
        ]);

        $this->unassignedOperator = User::factory()->create(['status' => 'active']);
        MatchUserAssignment::create([
            'match_id' => $this->otherMatch->id,
            'user_id' => $this->unassignedOperator->id,
            'role_id' => $operatorRole->id,
            'status' => 'active',
        ]);

        // Seed DSP for home & away (3 starters + 2 subs each)
        foreach ([['home', $this->home], ['away', $this->away]] as [$side, $teamComp]) {
            $lineup = MatchLineup::create([
                'match_id' => $this->match->id,
                'team_competition_id' => $teamComp->id,
                'status' => 'submitted',
                'version' => 1,
            ]);

            for ($i = 1; $i <= 5; $i++) {
                $player = Player::create([
                    'full_name' => ucfirst($side)." Pemain {$i}",
                    'national_id_number' => '327301010101000'.$i,
                    'status' => 'active',
                ]);
                $roster = CompetitionRoster::create([
                    'competition_id' => $this->competition->id,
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
                    'is_starter' => $i <= 3,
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
    }

    public function test_guests_cannot_access_match_summary_endpoints(): void
    {
        $this->get(route('internal.scores.summary.state', $this->match))
            ->assertRedirect(route('login'));

        $this->getJson(route('internal.scores.summary.state', $this->match))
            ->assertUnauthorized();

        $this->putJson(route('internal.scores.summary.metadata.update', $this->match), [])
            ->assertUnauthorized();

        $this->postJson(route('internal.scores.summary.periods.start', $this->match), ['period_number' => 1])
            ->assertUnauthorized();

        $this->postJson(route('internal.scores.summary.events.store', $this->match), [])
            ->assertUnauthorized();

        $this->postJson(route('internal.scores.summary.finalize', $this->match))
            ->assertUnauthorized();
    }

    public function test_state_endpoint_enforces_scope_returns_pitch_state_and_hides_private_pii(): void
    {
        $opResponse = $this->actingAs($this->operator)
            ->getJson(route('internal.scores.summary.state', $this->match));

        $opResponse->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertJsonPath('match.id', $this->match->id)
            ->assertJsonPath('match.is_dsp_locked', false)
            ->assertJsonPath('lineups.home.has_dsp', true)
            ->assertJsonCount(5, 'lineups.home.players')
            ->assertJsonPath('lineups.home.players.0.is_captain', true)
            ->assertJsonPath('lineups.home.players.0.on_pitch', true)
            ->assertJsonPath('lineups.home.players.3.on_pitch', false)
            ->assertJsonPath('capabilities.can_operate', true)
            ->assertJsonPath('capabilities.can_manage_metadata', false)
            ->assertJsonPath('capabilities.can_finalize', false)
            ->assertJsonPath('capabilities.can_export_pdf', true);

        $this->assertStringContainsString('no-store', (string) $opResponse->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('327301010101000', $opResponse->getContent());

        // Event Admin of same event can view state with metadata/finalize capabilities
        $this->actingAs($this->eventAdmin)
            ->getJson(route('internal.scores.summary.state', $this->match))
            ->assertOk()
            ->assertJsonPath('capabilities.can_operate', false)
            ->assertJsonPath('capabilities.can_manage_metadata', true)
            ->assertJsonPath('capabilities.can_finalize', true)
            ->assertJsonPath('capabilities.can_export_pdf', true);

        // Cross-event admin, unassigned operator, revoked operator, inactive user are denied
        $this->actingAs($this->otherEventAdmin)
            ->getJson(route('internal.scores.summary.state', $this->match))
            ->assertForbidden();

        $this->actingAs($this->unassignedOperator)
            ->getJson(route('internal.scores.summary.state', $this->match))
            ->assertForbidden();

        MatchUserAssignment::where('match_id', $this->match->id)
            ->where('user_id', $this->operator->id)
            ->update(['status' => 'revoked']);

        $this->actingAs($this->operator)
            ->getJson(route('internal.scores.summary.state', $this->match))
            ->assertForbidden();
    }

    public function test_event_admin_can_update_pre_match_metadata_and_cross_event_or_operator_is_denied(): void
    {
        $payload = [
            'match_number' => 'MATCH-2026-001',
            'weather' => 'Cerah Berawan',
            'temperature_c' => 29.5,
            'attendance' => 350,
            'team_details' => [
                [
                    'team_competition_id' => $this->home->id,
                    'shirt_color' => 'Merah',
                    'shorts_color' => 'Putih',
                    'socks_color' => 'Merah',
                ],
                [
                    'team_competition_id' => $this->away->id,
                    'shirt_color' => 'Biru',
                    'shorts_color' => 'Biru',
                    'socks_color' => 'Putih',
                ],
            ],
            'team_staff' => [
                ['team_competition_id' => $this->home->id, 'role' => 'Pelatih Kepala', 'name' => 'Budi Santoso'],
                ['team_competition_id' => $this->away->id, 'role' => 'Manager', 'name' => 'Rina Kartika'],
                ['team_competition_id' => $this->home->id, 'role' => '', 'name' => ''], // blank row ignored
            ],
            'officials' => [
                ['role' => 'Wasit', 'name' => 'Hendra Wijaya', 'organization' => 'Askot PSSI Bandung'],
                ['role' => 'Match Commissioner', 'name' => 'Agus Salim', 'organization' => 'Asprov Jabar'],
                ['role' => '', 'name' => '', 'organization' => ''], // blank row ignored
            ],
        ];

        $this->actingAs($this->eventAdmin)
            ->putJson(route('internal.scores.summary.metadata.update', $this->match), $payload)
            ->assertOk()
            ->assertJsonPath('match.match_number', 'MATCH-2026-001')
            ->assertJsonPath('match.weather', 'Cerah Berawan')
            ->assertJsonPath('match.attendance', 350)
            ->assertJsonCount(2, 'team_details')
            ->assertJsonCount(2, 'team_staff')
            ->assertJsonCount(2, 'officials');

        $this->assertSame('MATCH-2026-001', $this->match->fresh()->match_number);
        $this->assertSame(2, MatchTeamDetail::where('match_id', $this->match->id)->count());
        $this->assertSame(2, MatchTeamStaff::where('match_id', $this->match->id)->count());
        $this->assertSame(2, MatchOfficial::where('match_id', $this->match->id)->count());
        $this->assertDatabaseHas('activity_logs', [
            'actor_user_id' => $this->eventAdmin->id,
            'event_id' => $this->event->id,
            'action' => 'match.summary.metadata.updated',
            'subject_id' => $this->match->id,
        ]);

        // Reject team_competition_id belonging to another match (IDOR prevention)
        $this->actingAs($this->eventAdmin)
            ->putJson(route('internal.scores.summary.metadata.update', $this->match), [
                'team_details' => [
                    [
                        'team_competition_id' => $this->otherTeam->id,
                        'shirt_color' => 'Hitam',
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['team_details.0.team_competition_id']);

        // Match Operator cannot edit pre-match metadata
        $this->actingAs($this->operator)
            ->putJson(route('internal.scores.summary.metadata.update', $this->match), $payload)
            ->assertForbidden();

        // Event Admin of another event cannot edit metadata
        $this->actingAs($this->otherEventAdmin)
            ->putJson(route('internal.scores.summary.metadata.update', $this->match), $payload)
            ->assertForbidden();
    }

    public function test_operator_starts_and_ends_periods_locking_dsp_and_unauthorized_users_are_denied(): void
    {
        $this->actingAs($this->unassignedOperator)
            ->postJson(route('internal.scores.summary.periods.start', $this->match), ['period_number' => 1])
            ->assertForbidden();

        $this->actingAs($this->eventAdmin)
            ->postJson(route('internal.scores.summary.periods.start', $this->match), ['period_number' => 1])
            ->assertForbidden();

        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.periods.start', $this->match), ['period_number' => 1])
            ->assertCreated()
            ->assertJsonPath('period.period_number', 1)
            ->assertJsonPath('match.status', 'live')
            ->assertJsonPath('match.is_dsp_locked', true)
            ->assertJsonPath('clock.period_number', 1);

        // Overlapping period 2 rejected while period 1 is open
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.periods.start', $this->match), ['period_number' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['period_number']);

        // End period 1
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.periods.end', $this->match), ['period_number' => 1])
            ->assertOk()
            ->assertJsonPath('period.period_number', 1)
            ->assertJsonPath('match.status', 'break')
            ->assertJsonPath('clock.period_number', null);
    }

    public function test_operator_records_idempotent_events_batch_substitutions_and_voids_safely(): void
    {
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.periods.start', $this->match), ['period_number' => 1])
            ->assertCreated();

        $uuid = (string) Str::uuid();
        $goalPayload = [
            'client_uuid' => $uuid,
            'team_competition_id' => $this->home->id,
            'event_type' => 'goal',
            'competition_roster_id' => $this->homeRosters[2]->id,
            'related_roster_id' => $this->homeRosters[3]->id,
            'period_number' => 1,
            'clock_minute' => 10,
        ];

        $firstGoal = $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.events.store', $this->match), $goalPayload)
            ->assertCreated()
            ->assertJsonPath('idempotent_replay', false)
            ->assertJsonPath('match.home_score', 1)
            ->assertJsonPath('match.away_score', 0);

        $goalId = $firstGoal->json('event.id');

        // Retry with same client_uuid returns 200 idempotent replay and does not double score
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.events.store', $this->match), $goalPayload)
            ->assertOk()
            ->assertJsonPath('idempotent_replay', true)
            ->assertJsonPath('event.id', $goalId)
            ->assertJsonPath('match.home_score', 1);

        // First yellow card succeeds; second yellow requires confirmation
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.events.store', $this->match), [
                'team_competition_id' => $this->away->id,
                'event_type' => 'yellow_card',
                'competition_roster_id' => $this->awayRosters[2]->id,
                'period_number' => 1,
                'clock_minute' => 15,
            ])
            ->assertCreated();

        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.events.store', $this->match), [
                'team_competition_id' => $this->away->id,
                'event_type' => 'yellow_card',
                'competition_roster_id' => $this->awayRosters[2]->id,
                'period_number' => 1,
                'clock_minute' => 20,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['confirm_second_yellow']);

        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.events.store', $this->match), [
                'team_competition_id' => $this->away->id,
                'event_type' => 'yellow_card',
                'competition_roster_id' => $this->awayRosters[2]->id,
                'period_number' => 1,
                'clock_minute' => 20,
                'confirm_second_yellow' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('team_pitch_state.sent_off.'.$this->awayRosters[2]->id, true)
            ->assertJsonPath('team_pitch_state.on_pitch.'.$this->awayRosters[2]->id, false);

        // Multi-pair substitution saves 2 pairs atomically
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.substitutions.store', $this->match), [
                'team_competition_id' => $this->home->id,
                'period_number' => 1,
                'clock_minute' => 22,
                'pairs' => [
                    [
                        'client_uuid' => (string) Str::uuid(),
                        'out_roster_id' => $this->homeRosters[2]->id,
                        'in_roster_id' => $this->homeRosters[4]->id,
                    ],
                    [
                        'client_uuid' => (string) Str::uuid(),
                        'out_roster_id' => $this->homeRosters[3]->id,
                        'in_roster_id' => $this->homeRosters[5]->id,
                    ],
                ],
            ])
            ->assertCreated()
            ->assertJsonCount(2, 'events')
            ->assertJsonPath('team_pitch_state.on_pitch.'.$this->homeRosters[2]->id, false)
            ->assertJsonPath('team_pitch_state.on_pitch.'.$this->homeRosters[4]->id, true)
            ->assertJsonPath('team_pitch_state.on_pitch.'.$this->homeRosters[3]->id, false)
            ->assertJsonPath('team_pitch_state.on_pitch.'.$this->homeRosters[5]->id, true);

        // Cross-match event void is rejected (404 for authorized operator, 403 for unauthorized user)
        $otherEvent = MatchEvent::create([
            'match_id' => $this->otherMatch->id,
            'competition_id' => $this->otherMatch->competition_id,
            'team_competition_id' => $this->otherTeam->id,
            'event_type' => 'goal',
            'occurred_at' => now(),
            'created_by' => $this->superAdmin->id,
        ]);

        $this->actingAs($this->unassignedOperator)
            ->postJson(route('internal.scores.summary.events.void', [$this->match, $otherEvent]), [
                'void_reason' => 'Salah catat',
            ])
            ->assertForbidden();

        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.events.void', [$this->match, $otherEvent]), [
                'void_reason' => 'Salah catat',
            ])
            ->assertNotFound();

        // Valid void recalculates score back to 0-0
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.events.void', [$this->match, $goalId]), [
                'void_reason' => 'Gol dibatalkan karena offside',
            ])
            ->assertOk()
            ->assertJsonPath('event.void_reason', 'Gol dibatalkan karena offside')
            ->assertJsonPath('match.home_score', 0)
            ->assertJsonPath('match.away_score', 0);
    }

    public function test_match_finalization_creates_draft_and_only_authorized_event_admin_can_finalize_and_revise(): void
    {
        $this->actingAs($this->eventAdmin)
            ->putJson(route('internal.scores.summary.metadata.update', $this->match), [
                'weather' => 'Cerah',
            ])
            ->assertOk();

        // Operator starts period 1, records 2 goals, ends period 1, then confirms match result
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.periods.start', $this->match), ['period_number' => 1])
            ->assertCreated();

        $goalOne = $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.events.store', $this->match), [
                'team_competition_id' => $this->home->id,
                'event_type' => 'goal',
                'competition_roster_id' => $this->homeRosters[2]->id,
                'period_number' => 1,
                'clock_minute' => 8,
            ])
            ->assertCreated()
            ->json('event.id');

        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.events.store', $this->match), [
                'team_competition_id' => $this->home->id,
                'event_type' => 'goal',
                'competition_roster_id' => $this->homeRosters[3]->id,
                'period_number' => 1,
                'clock_minute' => 19,
            ])
            ->assertCreated();

        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.periods.end', $this->match), ['period_number' => 1])
            ->assertOk();

        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.finalize', $this->match), [
                'home_score' => 2,
                'away_score' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('match.is_result_confirmed', true)
            ->assertJsonPath('summary.status', 'draft')
            ->assertJsonPath('summary.version', 1);

        // Operator cannot record or void events after confirmation (422) and cannot finalize summary (403)
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.events.void', [$this->match, $goalOne]), [
                'void_reason' => 'Coba ubah setelah final',
            ])
            ->assertUnprocessable();

        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.finalize', $this->match))
            ->assertForbidden();

        // Cross-event admin cannot finalize
        $this->actingAs($this->otherEventAdmin)
            ->postJson(route('internal.scores.summary.finalize', $this->match))
            ->assertForbidden();

        // Same-event admin WITHOUT match_summaries.finalize permission cannot finalize
        $limitedRole = Role::create([
            'code' => 'event_viewer_only',
            'name' => 'Event Viewer Only',
            'scope' => 'event',
            'is_system' => false,
        ]);
        $limitedRole->permissions()->attach(Permission::where('code', 'events.update')->firstOrFail());
        $limitedAdmin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $this->event->id,
            'user_id' => $limitedAdmin->id,
            'role_id' => $limitedRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($limitedAdmin)
            ->postJson(route('internal.scores.summary.finalize', $this->match))
            ->assertForbidden();

        // Null or mismatched score vs valid goal count (including 0 valid goals) is rejected by HTTP finalize endpoint
        $mismatchMatch = MatchGame::create([
            'competition_id' => $this->competition->id,
            'stage_id' => $this->match->stage_id,
            'rule_set_id' => $this->match->rule_set_id,
            'home_team_competition_id' => $this->home->id,
            'away_team_competition_id' => $this->away->id,
            'match_number' => '82',
            'status' => 'finished',
            'home_score' => 2,
            'away_score' => 1,
            'is_result_confirmed' => true,
        ]);

        // 2-1 score with 0 goal events -> 422
        $this->actingAs($this->eventAdmin)
            ->postJson(route('internal.scores.summary.finalize', $mismatchMatch))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['score']);

        // Record 2 home + 1 away goal -> matches 2-1, then void 1 goal -> back to 1-1 -> finalize rejected (422)
        $g1 = MatchEvent::create([
            'match_id' => $mismatchMatch->id,
            'competition_id' => $mismatchMatch->competition_id,
            'team_competition_id' => $this->home->id,
            'competition_roster_id' => $this->homeRosters[2]->id,
            'event_type' => 'goal',
            'period_number' => 1,
            'clock_minute' => 5,
            'occurred_at' => now(),
            'created_by' => $this->superAdmin->id,
        ]);
        MatchEvent::create([
            'match_id' => $mismatchMatch->id,
            'competition_id' => $mismatchMatch->competition_id,
            'team_competition_id' => $this->home->id,
            'competition_roster_id' => $this->homeRosters[3]->id,
            'event_type' => 'goal',
            'period_number' => 1,
            'clock_minute' => 10,
            'occurred_at' => now(),
            'created_by' => $this->superAdmin->id,
        ]);
        MatchEvent::create([
            'match_id' => $mismatchMatch->id,
            'competition_id' => $mismatchMatch->competition_id,
            'team_competition_id' => $this->away->id,
            'competition_roster_id' => $this->awayRosters[2]->id,
            'event_type' => 'goal',
            'period_number' => 2,
            'clock_minute' => 30,
            'occurred_at' => now(),
            'created_by' => $this->superAdmin->id,
        ]);
        $g1->update(['voided_at' => now(), 'void_reason' => 'Offside', 'voided_by' => $this->eventAdmin->id]);

        $this->actingAs($this->eventAdmin)
            ->postJson(route('internal.scores.summary.finalize', $mismatchMatch))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['score']);

        // Also test HTML form submission rejection on mismatch
        $this->actingAs($this->eventAdmin)
            ->from(route('internal.scores.summary.show', $mismatchMatch))
            ->post(route('internal.scores.summary.finalize', $mismatchMatch))
            ->assertRedirect(route('internal.scores.summary.show', $mismatchMatch))
            ->assertSessionHasErrors(['score']);

        // Authorized Event Admin finalizes Match Summary -> v1 becomes final
        $this->actingAs($this->eventAdmin)
            ->postJson(route('internal.scores.summary.finalize', $this->match))
            ->assertCreated()
            ->assertJsonPath('summary.version', 1)
            ->assertJsonPath('summary.status', 'final');

        $v1 = MatchSummary::where('match_id', $this->match->id)->where('version', 1)->firstOrFail();
        $this->assertSame('final', $v1->status);
        $this->assertSame('2', $v1->snapshot['home_score']);
        $this->assertSame('Cerah', $v1->snapshot['weather']);

        // Second finalize rejected (must use revise)
        $this->actingAs($this->eventAdmin)
            ->postJson(route('internal.scores.summary.finalize', $this->match))
            ->assertUnprocessable();

        // Limited admin without match_summaries.finalize can no longer edit metadata after finalization
        $this->actingAs($limitedAdmin)
            ->putJson(route('internal.scores.summary.metadata.update', $this->match), ['weather' => 'Badai'])
            ->assertForbidden();

        // Operator cannot revise
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.revise', $this->match), ['reason' => 'Alasan tidak berizin'])
            ->assertForbidden();

        // Authorized Event Admin voids wrong goal on confirmed match; official score stays locked until SportEngine correction
        $this->actingAs($this->eventAdmin)
            ->postJson(route('internal.scores.summary.events.void', [$this->match, $goalOne]), [
                'void_reason' => 'Koreksi laporan wasit pasca final',
            ])
            ->assertOk()
            ->assertJsonPath('match.home_score', 2);

        $this->actingAs($this->eventAdmin)
            ->putJson(route('internal.scores.summary.metadata.update', $this->match), [
                'weather' => 'Hujan Ringan',
            ])
            ->assertOk();

        // Revise rejects score mismatch until official result is reconciled via SportEngine::correct
        $this->actingAs($this->eventAdmin)
            ->postJson(route('internal.scores.summary.revise', $this->match), [
                'reason' => 'Coba revisi sebelum skor resmi dikoreksi',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['score']);

        // Official score correction reconciles match score, winner, standings/bracket, and MatchResultRevision
        $this->actingAs($this->superAdmin)
            ->post(route('internal.scores.matches.score.correct', $this->match), [
                'home_score' => 1,
                'away_score' => 0,
                'reason' => 'Koreksi skor resmi sesuai berita acara wasit.',
            ])
            ->assertRedirect();

        // Revision without valid reason rejected
        $this->actingAs($this->eventAdmin)
            ->postJson(route('internal.scores.summary.revise', $this->match), ['reason' => 'ok'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        // Valid revision produces v2 while keeping v1 immutable
        $this->actingAs($this->eventAdmin)
            ->postJson(route('internal.scores.summary.revise', $this->match), [
                'reason' => 'Koreksi gol pertama sesuai berita acara wasit dan cuaca lapangan.',
            ])
            ->assertCreated()
            ->assertJsonPath('summary.version', 2)
            ->assertJsonPath('summary.status', 'final');

        $v1Fresh = MatchSummary::whereKey($v1->id)->firstOrFail();
        $v2 = MatchSummary::where('match_id', $this->match->id)->where('version', 2)->firstOrFail();

        $this->assertSame('2', $v1Fresh->snapshot['home_score']);
        $this->assertSame('Cerah', $v1Fresh->snapshot['weather']);
        $this->assertSame('1', $v2->snapshot['home_score']);
        $this->assertSame('Hujan Ringan', $v2->snapshot['weather']);
        $this->assertSame('Koreksi gol pertama sesuai berita acara wasit dan cuaca lapangan.', $v2->snapshot['revision_reason']);
        $this->assertSame(1, DB::table('activity_logs')->where('action', 'match.summary.revised')->count());
    }

    public function test_mixed_competition_applies_extra_time_and_penalties_only_in_the_final(): void
    {
        $final = $this->competition->stages()->create(['name' => 'Final', 'stage_type' => 'final']);
        $this->actingAs($this->eventAdmin)->get(route('internal.competitions.rules.index', $this->competition))
            ->assertOk()->assertSeeInOrder(['Fase grup · Klasemen', 'Babak gugur · Penentuan pemenang', 'extra_time_minutes']);

        $this->actingAs($this->eventAdmin)
            ->post(route('internal.competitions.rules.store', $this->competition), [
                'points_for_win' => 3,
                'points_for_draw' => 1,
                'points_for_loss' => 0,
                'periods' => 2,
                'period_minutes' => 25,
                'tiebreaker_preset' => 'points_gd_gf',
                'allow_reentry' => true,
                'extra_time_enabled' => '1',
                'extra_time_minutes' => '7',
            ])
            ->assertRedirect(route('internal.competitions.rules.index', $this->competition));

        $latestRuleSet = CompetitionRuleSet::where('competition_id', $this->competition->id)
            ->orderByDesc('version')
            ->firstOrFail();

        $this->assertTrue($latestRuleSet->sport_config['allow_reentry']);
        $this->assertTrue($latestRuleSet->sport_config['extra_time_enabled']);
        $this->assertTrue($latestRuleSet->sport_config['penalty_shootout_enabled']);

        $this->match->update(['rule_set_id' => $latestRuleSet->id]);

        $this->actingAs($this->operator)
            ->getJson(route('internal.scores.summary.state', $this->match))
            ->assertOk()
            ->assertJsonPath('match.allow_reentry', true)
            ->assertJsonPath('match.extra_time_enabled', false)
            ->assertJsonPath('match.penalty_shootout_enabled', false);
        $start = route('internal.scores.summary.periods.start', $this->match);
        $end = route('internal.scores.summary.periods.end', $this->match);
        $result = route('internal.scores.finalize', $this->match);
        $draw = ['home_score' => 0, 'away_score' => 0, 'home_penalty_score' => 4, 'away_penalty_score' => 3];
        $this->postJson($result, $draw)->assertJsonValidationErrors('penalty');
        $this->postJson($start, ['period_number' => 3])->assertJsonValidationErrors('period_number');

        $this->match->update(['stage_id' => $final->id]);
        $this->getJson(route('internal.scores.summary.state', $this->match))
            ->assertJsonPath('match.extra_time_enabled', true)
            ->assertJsonPath('match.extra_time_minutes', 7)
            ->assertJsonPath('match.penalty_shootout_enabled', true);
        foreach ([1, 2] as $period) {
            $this->postJson($start, ['period_number' => $period])->assertCreated();
            $this->postJson($end, ['period_number' => $period])->assertOk();
        }
        $this->postJson($result, $draw)->assertJsonValidationErrors('result');
        $this->postJson($start, ['period_number' => 4])->assertJsonValidationErrors('period_number');
        $this->postJson($start, ['period_number' => 3])->assertCreated()->assertJsonPath('clock.clock_minute', 51);
        $this->postJson($end, ['period_number' => 3])->assertOk();
        $this->postJson($start, ['period_number' => 4])->assertCreated()->assertJsonPath('clock.clock_minute', 58);
        $this->postJson($end, ['period_number' => 4])->assertOk();
        $this->postJson($result, $draw)->assertOk();
        $this->assertSame('64', $this->match->summaries()->sole()->snapshot['duration']);
    }

    public function test_operator_console_page_enforces_scope_renders_offline_markers_and_hides_private_pii(): void
    {
        $this->get(route('internal.scores.operator', $this->match))
            ->assertRedirect(route('login'));

        $this->actingAs($this->unassignedOperator)
            ->get(route('internal.scores.operator', $this->match))
            ->assertForbidden();

        $this->actingAs($this->otherEventAdmin)
            ->get(route('internal.scores.operator', $this->match))
            ->assertForbidden();

        $response = $this->actingAs($this->operator)
            ->get(route('internal.scores.operator', $this->match));

        $response->assertOk()
            ->assertViewHas('endpoints', fn (array $endpoints): bool => $endpoints['storeEvent'] === route('internal.scores.summary.events.store', $this->match))
            ->assertSee('Input Langsung Match Summary')
            ->assertSee('window.matchOperatorConsole')
            ->assertSee('meta name="csrf-token"', false)
            ->assertSee('Menunggu sinkron')
            ->assertSee('Tersimpan')
            ->assertSee('Gagal')
            ->assertDontSee('327301010101000');

        // Operator home & score console expose navigation to the operator console
        $this->actingAs($this->operator)
            ->get(route('internal.operator.home'))
            ->assertOk()
            ->assertSee(route('internal.scores.operator', $this->match), false);

        $this->actingAs($this->operator)
            ->get(route('internal.scores.show', $this->match))
            ->assertOk()
            ->assertSee(route('internal.scores.operator', $this->match), false);
    }

    public function test_admin_summary_page_supports_metadata_finalization_revision_and_hides_pii(): void
    {
        $this->get(route('internal.scores.summary.show', $this->match))
            ->assertRedirect(route('login'));

        $this->actingAs($this->otherEventAdmin)
            ->get(route('internal.scores.summary.show', $this->match))
            ->assertForbidden();

        $this->actingAs($this->unassignedOperator)
            ->get(route('internal.scores.summary.show', $this->match))
            ->assertForbidden();

        // Schedule list exposes Match Summary link
        $this->actingAs($this->eventAdmin)
            ->get(route('internal.competitions.matches.index', $this->competition))
            ->assertOk()
            ->assertSee(route('internal.scores.summary.show', $this->match), false);

        $this->actingAs($this->eventAdmin)
            ->get(route('internal.competitions.rules.index', $this->competition))
            ->assertOk()
            ->assertSee('allow_reentry')
            ->assertSee('tiebreaker_preset')
            ->assertDontSee('extra_time_enabled')
            ->assertDontSee('penalty_shootout_enabled');

        // DSP lineup page exposes captain checkbox (for operator / super admin)
        $this->actingAs($this->operator)
            ->get(route('internal.competitions.matches.lineup', $this->match))
            ->assertOk()
            ->assertSee('Kapten (C)');

        // Operator sees read-only view (locked metadata, cannot finalize)
        $this->actingAs($this->operator)
            ->get(route('internal.scores.summary.show', $this->match))
            ->assertOk()
            ->assertSee('Mode Baca Saja')
            ->assertDontSee('Simpan Metadata Pertandingan');

        // Event Admin loads summary page and submits metadata via HTML form
        $this->actingAs($this->eventAdmin)
            ->get(route('internal.scores.summary.show', $this->match))
            ->assertOk()
            ->assertSee('Simpan Metadata Pertandingan')
            ->assertDontSee('327301010101000');

        $this->actingAs($this->eventAdmin)
            ->from(route('internal.scores.summary.show', $this->match))
            ->put(route('internal.scores.summary.metadata.update', $this->match), [
                'match_number' => 'RR-105',
                'weather' => 'Cerah',
                'temperature_c' => '28',
                'attendance' => '180',
                'team_details' => [
                    ['team_competition_id' => $this->home->id, 'shirt_color' => 'Putih', 'shorts_color' => 'Hitam', 'socks_color' => 'Putih'],
                    ['team_competition_id' => $this->away->id, 'shirt_color' => 'Biru', 'shorts_color' => 'Biru', 'socks_color' => 'Biru'],
                ],
                'team_staff' => [
                    ['team_competition_id' => $this->home->id, 'role' => 'Pelatih Kepala', 'name' => 'Coach Home'],
                    ['team_competition_id' => $this->away->id, 'role' => 'Pelatih Kepala', 'name' => 'Coach Away'],
                ],
                'officials' => [
                    ['role' => 'Wasit', 'name' => 'Wasit Utama', 'organization' => 'Askot Bandung'],
                ],
            ])
            ->assertRedirect(route('internal.scores.summary.show', $this->match));

        // Finish match, then finalize and revise via HTML form actions
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.periods.start', $this->match), ['period_number' => 1])
            ->assertCreated();
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.summary.events.store', $this->match), [
                'team_competition_id' => $this->home->id,
                'event_type' => 'goal',
                'competition_roster_id' => $this->homeRosters[2]->id,
                'period_number' => 1,
                'clock_minute' => 11,
            ])
            ->assertCreated();
        $this->actingAs($this->operator)
            ->postJson(route('internal.scores.finalize', $this->match), [
                'home_score' => 1,
                'away_score' => 0,
            ])
            ->assertOk();

        $this->actingAs($this->eventAdmin)
            ->from(route('internal.scores.summary.show', $this->match))
            ->post(route('internal.scores.summary.finalize', $this->match))
            ->assertRedirect(route('internal.scores.summary.show', $this->match));

        $this->actingAs($this->eventAdmin)
            ->from(route('internal.scores.summary.show', $this->match))
            ->post(route('internal.scores.summary.revise', $this->match), [
                'reason' => 'Revisi administratif nama ofisial pertandingan.',
            ])
            ->assertRedirect(route('internal.scores.summary.show', $this->match));

        $this->actingAs($this->eventAdmin)
            ->get(route('internal.scores.summary.show', $this->match))
            ->assertOk()
            ->assertSee('Unduh PDF Final v2')
            ->assertSee('Versi 1')
            ->assertSee('Versi 2')
            ->assertSee('Revisi administratif nama ofisial pertandingan.');
    }

    public function test_summary_keeps_unfilled_positions_after_partial_save_and_links_only_to_authorized_event_settings(): void
    {
        $this->actingAs($this->eventAdmin)->putJson(route('internal.scores.summary.metadata.update', $this->match), [
            'team_staff' => [
                ['team_competition_id' => $this->home->id, 'role' => 'Manajer', 'name' => 'Ratih Putri'],
            ],
            'officials' => [['role' => 'Wasit', 'name' => 'Fajar Setiawan']],
        ])->assertOk();

        $url = route('internal.scores.summary.show', $this->match);
        $settings = route('internal.events.settings.index', $this->event).'#logo-match-summary';
        $this->get($url)->assertOk()->assertSee($settings, false)
            ->assertSee('Ratih Putri')->assertSee('Fajar Setiawan')
            ->assertSeeText('Jabatan terkunci:')->assertSeeText('Tugas terkunci:')
            ->assertSee('type="hidden" :name="\'team_staff[\' + idx + \'][role]\'" :value="staff.role"', false)
            ->assertSee('type="hidden" :name="\'officials[\' + idx + \'][role]\'" :value="official.role"', false)
            ->assertViewHas('staffRows', fn (array $rows): bool => count($rows) === 4
                && $rows[0]['role'] === 'Pelatih Kepala' && $rows[0]['name'] === ''
                && $rows[1]['name'] === 'Ratih Putri' && $rows[1]['team_competition_id'] === $this->home->id
                && $rows[3]['team_competition_id'] === $this->away->id && $rows[3]['name'] === '')
            ->assertViewHas('officialRows', fn (array $rows): bool => count($rows) === 8
                && $rows[0]['name'] === 'Fajar Setiawan' && $rows[7]['role'] === 'Media Officer');

        $this->actingAs($this->operator)->get($url)->assertOk()->assertDontSee($settings, false);
        $this->actingAs($this->otherEventAdmin)->get(route('internal.scores.summary.show', $this->otherMatch))
            ->assertOk()->assertDontSee($settings, false)->assertDontSee('Ratih Putri')->assertDontSee('Fajar Setiawan');
    }

    public function test_additional_staff_and_officials_survive_reopening_and_saving_the_form(): void
    {
        $staff = [
            ['role' => 'Asisten Pelatih', 'name' => 'Wawan'],
            ['role' => 'Pelatih Kepala', 'name' => 'Abdul'],
            ['role' => 'Manager', 'name' => 'Salma'],
        ];
        $officials = [['role' => 'Pencatat Waktu', 'name' => 'Rudi', 'organization' => 'Panitia']];
        foreach (['Wasit', 'Asisten Wasit 1', 'Asisten Wasit 2', 'Wasit Cadangan', 'Penilai Wasit', 'Match Commissioner', 'General Coordinator', 'Media Officer'] as $role) {
            $officials[] = ['role' => $role, 'name' => 'Petugas '.$role];
        }
        $update = route('internal.scores.summary.metadata.update', $this->match);
        $this->actingAs($this->eventAdmin)->putJson($update, [
            'team_staff' => array_map(fn (array $row): array => $row + ['team_competition_id' => $this->home->id], $staff),
            'officials' => $officials,
        ])->assertOk();

        $page = $this->get(route('internal.scores.summary.show', $this->match))->assertOk();
        $this->assertSame(['Abdul', 'Salma', 'Wawan', '', ''], array_column($page->viewData('staffRows'), 'name'));
        $this->assertSame('Rudi', $page->viewData('officialRows')[8]['name']);
        $this->putJson($update, [
            'team_staff' => $page->viewData('staffRows'),
            'officials' => $page->viewData('officialRows'),
        ])->assertOk()->assertJsonCount(3, 'team_staff')->assertJsonCount(9, 'officials');
        $this->assertDatabaseHas('match_team_staff', ['match_id' => $this->match->id, 'name' => 'Wawan']);
        $this->assertDatabaseHas('match_officials', ['match_id' => $this->match->id, 'name' => 'Rudi', 'organization' => 'Panitia']);
    }

    public function test_metadata_ignores_prefilled_roles_without_names_and_validates_partial_rows_at_exact_index(): void
    {
        // Pre-filled roles (like Penilai Wasit #4 and Media Officer #7, or team staff) with empty names are ignored
        $this->actingAs($this->eventAdmin)
            ->putJson(route('internal.scores.summary.metadata.update', $this->match), [
                'team_staff' => [
                    ['team_competition_id' => $this->home->id, 'role' => 'Pelatih Kepala', 'name' => 'Coach Home'],
                    ['team_competition_id' => $this->home->id, 'role' => 'Manager/Asisten/Official', 'name' => ''],
                ],
                'officials' => [
                    ['role' => 'Wasit', 'name' => 'Wasit A', 'organization' => 'Askot Bandung'],
                    ['role' => 'Asisten Wasit 1', 'name' => 'Asisten 1', 'organization' => ''],
                    ['role' => 'Asisten Wasit 2', 'name' => 'Asisten 2', 'organization' => ''],
                    ['role' => 'Wasit Cadangan', 'name' => 'Cadangan', 'organization' => ''],
                    ['role' => 'Penilai Wasit', 'name' => '', 'organization' => ''],
                    ['role' => 'Match Commissioner', 'name' => 'MC', 'organization' => ''],
                    ['role' => 'General Coordinator', 'name' => 'GC', 'organization' => ''],
                    ['role' => 'Media Officer', 'name' => '', 'organization' => ''],
                ],
            ])
            ->assertOk()
            ->assertJsonCount(1, 'team_staff')
            ->assertJsonCount(6, 'officials');

        // Filling organization without name fails on the exact index (officials.4.name)
        $this->actingAs($this->eventAdmin)
            ->putJson(route('internal.scores.summary.metadata.update', $this->match), [
                'officials' => [
                    ['role' => 'Wasit', 'name' => 'Wasit A', 'organization' => ''],
                    ['role' => 'Asisten Wasit 1', 'name' => '', 'organization' => ''],
                    ['role' => 'Asisten Wasit 2', 'name' => '', 'organization' => ''],
                    ['role' => 'Wasit Cadangan', 'name' => '', 'organization' => ''],
                    ['role' => 'Penilai Wasit', 'name' => '', 'organization' => 'Asprov Jabar'],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['officials.4.name']);

        // Filling name without role fails on exact index
        $this->actingAs($this->eventAdmin)
            ->putJson(route('internal.scores.summary.metadata.update', $this->match), [
                'team_staff' => [
                    ['team_competition_id' => $this->home->id, 'role' => '', 'name' => 'Tanpa Jabatan'],
                ],
                'officials' => [
                    ['role' => '', 'name' => 'Nama Tanpa Tugas', 'organization' => ''],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['team_staff.0.role', 'officials.0.role']);

        // Summary page binds anchor IDs used by validation-summary component
        $this->actingAs($this->eventAdmin)
            ->get(route('internal.scores.summary.show', $this->match))
            ->assertOk()
            ->assertSee("'field-officials-' + idx + '-name'", false)
            ->assertSee('id="field-match_number"', false);
    }
}
