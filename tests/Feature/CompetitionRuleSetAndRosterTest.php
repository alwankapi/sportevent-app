<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionRoster;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\Permission;
use App\Models\Player;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionRuleSetAndRosterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * @return array{event: Event, otherEvent: Event, eventAdmin: User, volleyballComp: Competition, footballComp: Competition, otherComp: Competition}
     */
    private function seedCompetitions(): array
    {
        $event = Event::factory()->create(['name' => 'Event A', 'status' => 'published']);
        $otherEvent = Event::factory()->create(['name' => 'Event B', 'status' => 'published']);

        $volleyball = Sport::firstOrCreate(
            ['code' => 'volleyball'],
            ['name' => 'Voli', 'scoring_model' => 'set_based', 'is_active' => true],
        );
        $football = Sport::firstOrCreate(
            ['code' => 'football'],
            ['name' => 'Sepak Bola', 'scoring_model' => 'goal_based', 'is_active' => true],
        );

        $eventAdmin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $event->id,
            'user_id' => $eventAdmin->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
            'status' => 'active',
        ]);

        $volleyballComp = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $volleyball->id,
            'name' => 'Liga Voli A',
            'slug' => 'liga-voli-a',
            'format' => 'league',
            'status' => 'draft',
        ]);
        $footballComp = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $football->id,
            'name' => 'Liga Bola A',
            'slug' => 'liga-bola-a',
            'format' => 'league',
            'status' => 'draft',
        ]);
        $otherComp = Competition::create([
            'event_id' => $otherEvent->id,
            'sport_id' => $football->id,
            'name' => 'Liga Bola B',
            'slug' => 'liga-bola-b',
            'format' => 'league',
            'status' => 'draft',
        ]);

        return compact('event', 'otherEvent', 'eventAdmin', 'volleyballComp', 'footballComp', 'otherComp');
    }

    public function test_creating_competition_provisions_default_active_rule_set(): void
    {
        $event = Event::factory()->create(['status' => 'published']);
        $volleyball = Sport::firstOrCreate(
            ['code' => 'volleyball'],
            ['name' => 'Voli', 'scoring_model' => 'set_based', 'is_active' => true],
        );
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        $this->actingAs($admin)->post(route('internal.competitions.store'), [
            'event_id' => $event->id,
            'sport_id' => $volleyball->id,
            'name' => 'Voli Nasional',
            'slug' => 'voli-nasional',
            'format' => 'group_stage',
            'status' => 'draft',
        ])->assertRedirect();

        $competition = Competition::where('slug', 'voli-nasional')->firstOrFail();
        $this->assertNotNull($competition->active_rule_set_id);
        $ruleSet = $competition->activeRuleSet;
        $this->assertNotNull($ruleSet);
        $this->assertSame(1, $ruleSet->version);
        $this->assertSame('active', $ruleSet->status);
        $this->assertSame(5, $ruleSet->sport_config['best_of']);
        $this->assertSame(25, $ruleSet->sport_config['points_per_set']);
    }

    public function test_rule_set_versioning_activation_and_cross_event_isolation(): void
    {
        $data = $this->seedCompetitions();
        $comp = $data['volleyballComp'];
        $v1 = CompetitionRuleSet::create([
            'competition_id' => $comp->id,
            'version' => 1,
            'status' => 'active',
            'sport_config' => ['best_of' => 5],
        ]);
        $comp->forceFill(['active_rule_set_id' => $v1->id])->save();

        $stage = CompetitionStage::create([
            'competition_id' => $comp->id,
            'name' => 'Liga',
            'stage_type' => 'league',
        ]);
        $match = MatchGame::create([
            'competition_id' => $comp->id,
            'stage_id' => $stage->id,
            'rule_set_id' => $v1->id,
            'status' => 'scheduled',
        ]);

        $this->actingAs($data['eventAdmin']);

        $this->get(route('internal.competitions.rules.index', $comp))
            ->assertOk()
            ->assertSee('Versi 1')
            ->assertSee('Format pertandingan');

        // Create and activate v2 with Best-of-3
        $this->post(route('internal.competitions.rules.store', $comp), [
            'best_of' => 3,
            'points_per_set' => 21,
            'deciding_set_points' => 15,
            'minimum_point_difference' => 2,
            'points_for_win_straight' => 3,
            'points_for_loss_straight' => 0,
            'points_for_win_decider' => 2,
            'points_for_loss_decider' => 1,
            'tiebreaker_preset' => 'points_set_point_won',
        ])->assertRedirect(route('internal.competitions.rules.index', $comp));

        $v2 = CompetitionRuleSet::where('competition_id', $comp->id)->where('version', 2)->firstOrFail();
        $this->assertSame('active', $v2->status);
        $this->assertSame('superseded', $v1->fresh()->status);
        $this->assertSame($v2->id, $comp->fresh()->active_rule_set_id);
        $this->assertSame(3, $v2->sport_config['best_of']);
        $this->assertSame(['points', 'set_ratio', 'point_ratio', 'won'], $v2->tiebreaker_order);
        // Existing match keeps original rule_set_id
        $this->assertSame($v1->id, $match->fresh()->rule_set_id);

        // Re-activate v1
        $this->post(route('internal.competitions.rules.activate', [$comp, $v1]))
            ->assertRedirect(route('internal.competitions.rules.index', $comp));
        $this->assertSame('active', $v1->fresh()->status);
        $this->assertSame('superseded', $v2->fresh()->status);
        $this->assertSame($v1->id, $comp->fresh()->active_rule_set_id);

        // Cross-event isolation
        $otherRule = CompetitionRuleSet::create([
            'competition_id' => $data['otherComp']->id,
            'version' => 1,
            'status' => 'active',
        ]);
        $this->get(route('internal.competitions.rules.index', $data['otherComp']))->assertForbidden();
        $this->post(route('internal.competitions.rules.store', $data['otherComp']), [
            'points_for_win' => 3,
            'points_for_draw' => 1,
            'points_for_loss' => 0,
            'periods' => 2,
            'period_minutes' => 45,
            'tiebreaker_preset' => 'points_gd_gf',
        ])->assertForbidden();
        $this->post(route('internal.competitions.rules.activate', [$comp, $otherRule]))->assertNotFound();
    }

    public function test_roster_management_reuses_global_masters_prevents_duplicates_and_preserves_lineup_history(): void
    {
        $data = $this->seedCompetitions();
        $compA = $data['footballComp'];
        $compB = $data['volleyballComp'];

        $teamOne = Team::factory()->create(['name' => 'Garuda Global', 'city' => 'Bandung', 'status' => 'active']);
        $teamTwo = Team::factory()->create(['name' => 'Elang Global', 'city' => 'Jakarta', 'status' => 'active']);
        $playerOne = Player::create(['full_name' => 'Rizky Global', 'status' => 'active']);
        $playerTwo = Player::create(['full_name' => 'Bagas Global', 'status' => 'active']);

        $this->actingAs($data['eventAdmin']);

        // Search global teams before enrolling
        $this->get(route('internal.competitions.roster.index', [$compA, 'team_q' => 'Garuda']))
            ->assertOk()
            ->assertSee('Garuda Global')
            ->assertDontSee('Elang Global');

        // Enroll both teams in Competition A and Team One also in Competition B
        $this->post(route('internal.competitions.teams.store', $compA), ['team_id' => $teamOne->id, 'seed_number' => 1])
            ->assertRedirect();
        $this->post(route('internal.competitions.teams.store', $compA), ['team_id' => $teamTwo->id, 'seed_number' => 2])
            ->assertRedirect();
        $this->post(route('internal.competitions.teams.store', $compB), ['team_id' => $teamOne->id])
            ->assertRedirect();

        // Search global players after team enrollment
        $this->get(route('internal.competitions.roster.index', [$compA, 'player_q' => 'Rizky']))
            ->assertOk()
            ->assertSee('Rizky Global')
            ->assertDontSee('Bagas Global');

        // Duplicate team enrollment in same competition rejected
        $this->post(route('internal.competitions.teams.store', $compA), ['team_id' => $teamOne->id])
            ->assertSessionHasErrors('team_id');

        $tcA1 = TeamCompetition::where('competition_id', $compA->id)->where('team_id', $teamOne->id)->firstOrFail();
        $tcA2 = TeamCompetition::where('competition_id', $compA->id)->where('team_id', $teamTwo->id)->firstOrFail();
        $tcB1 = TeamCompetition::where('competition_id', $compB->id)->where('team_id', $teamOne->id)->firstOrFail();

        // Add Rizky to Team One in Comp A (#10) and also Comp B (#7) -> allowed across competitions!
        $this->post(route('internal.competitions.roster.store', $compA), [
            'team_competition_id' => $tcA1->id,
            'player_id' => $playerOne->id,
            'jersey_number' => '10',
            'position' => 'Penyerang',
            'is_captain' => '1',
        ])->assertRedirect();

        $this->post(route('internal.competitions.roster.store', $compB), [
            'team_competition_id' => $tcB1->id,
            'player_id' => $playerOne->id,
            'jersey_number' => '7',
            'position' => 'Setter',
        ])->assertRedirect();

        $rosterA1 = CompetitionRoster::where('competition_id', $compA->id)->where('player_id', $playerOne->id)->firstOrFail();
        $rosterB1 = CompetitionRoster::where('competition_id', $compB->id)->where('player_id', $playerOne->id)->firstOrFail();
        $this->assertSame('10', $rosterA1->jersey_number);
        $this->assertSame('7', $rosterB1->jersey_number);
        $this->assertTrue($rosterA1->is_captain);
        $this->assertFalse($rosterB1->is_captain);

        // Same player cannot join second team in the SAME competition A
        $this->post(route('internal.competitions.roster.store', $compA), [
            'team_competition_id' => $tcA2->id,
            'player_id' => $playerOne->id,
            'jersey_number' => '9',
            'position' => 'Gelandang',
        ])->assertSessionHasErrors('player_id');

        // Duplicate jersey number in same team rejected
        $this->post(route('internal.competitions.roster.store', $compA), [
            'team_competition_id' => $tcA1->id,
            'player_id' => $playerTwo->id,
            'jersey_number' => '10',
            'position' => 'Kiper',
        ])->assertSessionHasErrors('jersey_number');

        // Add Bagas with #1 and make him captain -> clears Rizky's captaincy cleanly
        $this->post(route('internal.competitions.roster.store', $compA), [
            'team_competition_id' => $tcA1->id,
            'player_id' => $playerTwo->id,
            'jersey_number' => '1',
            'position' => 'Kiper',
            'is_captain' => '1',
        ])->assertRedirect();
        $this->assertFalse($rosterA1->fresh()->is_captain);

        // Attach a historical DSP lineup record to Rizky, then release Rizky -> lineup history preserved
        $stage = CompetitionStage::create(['competition_id' => $compA->id, 'name' => 'Grup', 'stage_type' => 'group']);
        $rule = CompetitionRuleSet::create(['competition_id' => $compA->id, 'version' => 1, 'status' => 'active']);
        $match = MatchGame::create([
            'competition_id' => $compA->id,
            'stage_id' => $stage->id,
            'rule_set_id' => $rule->id,
            'home_team_competition_id' => $tcA1->id,
            'away_team_competition_id' => $tcA2->id,
            'status' => 'finished',
        ]);
        $lineup = MatchLineup::create([
            'match_id' => $match->id,
            'team_competition_id' => $tcA1->id,
            'status' => 'submitted',
            'version' => 1,
        ]);
        $lineupPlayer = MatchLineupPlayer::create([
            'match_lineup_id' => $lineup->id,
            'team_competition_id' => $tcA1->id,
            'competition_roster_id' => $rosterA1->id,
            'full_name_snapshot' => 'Rizky Global',
            'jersey_number_snapshot' => '10',
            'position_snapshot' => 'Penyerang',
            'is_starter' => true,
        ]);

        $this->put(route('internal.competitions.roster.update', [$compA, $rosterA1]), [
            'jersey_number' => '10',
            'position' => 'Penyerang',
            'status' => 'released',
        ])->assertRedirect();

        $this->assertSame('released', $rosterA1->fresh()->status);
        $this->assertDatabaseHas('match_lineup_players', [
            'id' => $lineupPlayer->id,
            'competition_roster_id' => $rosterA1->id,
            'full_name_snapshot' => 'Rizky Global',
        ]);

        // Cross-event roster access is forbidden
        $this->get(route('internal.competitions.roster.index', $data['otherComp']))->assertForbidden();
        $this->post(route('internal.competitions.teams.store', $data['otherComp']), ['team_id' => $teamOne->id])->assertForbidden();
        $this->put(route('internal.competitions.roster.update', [$data['otherComp'], $rosterA1]), [
            'jersey_number' => '10',
            'position' => 'Penyerang',
            'status' => 'active',
        ])->assertNotFound();
    }

    public function test_read_only_roster_viewer_cannot_mutate_roster(): void
    {
        $data = $this->seedCompetitions();
        $team = Team::factory()->create(['status' => 'active']);
        $role = Role::create(['code' => 'roster_viewer', 'name' => 'Roster Viewer', 'scope' => 'event']);
        $role->permissions()->attach(Permission::where('code', 'rosters.view')->firstOrFail());

        $viewer = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $data['event']->id,
            'user_id' => $viewer->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($viewer);

        $this->get(route('internal.competitions.roster.index', $data['footballComp']))
            ->assertOk()
            ->assertDontSee('Daftarkan tim global');

        $this->post(route('internal.competitions.teams.store', $data['footballComp']), ['team_id' => $team->id])
            ->assertForbidden();
    }
}
