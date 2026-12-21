<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionGroup;
use App\Models\CompetitionRoster;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\GroupTeam;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\Permission;
use App\Models\Player;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\TeamRegistrationSubmission;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

    public function test_knockout_has_no_standings_and_cannot_disable_penalties_on_a_draw(): void
    {
        $data = $this->seedCompetitions();
        $competition = $data['footballComp'];
        $competition->update(['format' => 'knockout']);
        $this->actingAs($data['eventAdmin']);
        $store = route('internal.competitions.rules.store', $competition);
        $this->post($store, ['periods' => 2, 'period_minutes' => 45])->assertSessionHasNoErrors();
        $this->get(route('internal.competitions.rules.index', $competition))
            ->assertOk()->assertSee('Regulasi Pertandingan')->assertSee('Langsung adu penalti')
            ->assertDontSee('points_for_win')->assertDontSee('tiebreaker_preset')
            ->assertDontSee('Poin M / S / K')->assertDontSee('Poin 3/1/0');

        $this->post($store, [
            'periods' => 2, 'period_minutes' => 35, 'penalty_shootout_enabled' => 0,
            'points_for_win' => 17, 'tiebreaker_preset' => 'points_gf_gd', 'extra_time_minutes' => 12,
        ])->assertSessionHasNoErrors();
        $rules = $competition->fresh()->activeRuleSet;
        $this->assertSame(3, $rules->points_for_win);
        $this->assertNull($rules->tiebreaker_order);
        $this->assertTrue($rules->sport_config['penalty_shootout_enabled']);
        $this->assertFalse($rules->sport_config['extra_time_enabled']);
        $this->assertArrayNotHasKey('extra_time_minutes', $rules->sport_config);

        $extraTime = ['period_minutes' => 45, 'extra_time_enabled' => 1];
        $this->post($store, $extraTime + ['periods' => 2])->assertSessionHasErrors(['extra_time_minutes' => 'Isi durasi setiap babak tambahan.']);
        $this->post($store, $extraTime + ['periods' => 5, 'extra_time_minutes' => 31])->assertSessionHasErrors(['periods', 'extra_time_minutes']);
        $this->assertSame($rules->id, $competition->fresh()->active_rule_set_id);
    }

    public function test_league_requires_standings_and_ignores_knockout_settings(): void
    {
        $data = $this->seedCompetitions();
        $competition = $data['footballComp'];
        $this->actingAs($data['eventAdmin'])->get(route('internal.competitions.rules.index', $competition))
            ->assertOk()->assertSee('Liga · Klasemen')->assertSee('points_for_draw')->assertDontSee('extra_time_enabled');
        $store = route('internal.competitions.rules.store', $competition);
        $match = ['periods' => 2, 'period_minutes' => 45];
        $this->post($store, $match)->assertSessionHasErrors(['points_for_win', 'points_for_draw', 'points_for_loss', 'tiebreaker_preset']);
        $this->post($store, $match + [
            'points_for_win' => 2, 'points_for_draw' => 1, 'points_for_loss' => 0,
            'tiebreaker_preset' => 'points_gf_gd', 'extra_time_enabled' => 1, 'penalty_shootout_enabled' => 1,
        ])->assertSessionHasNoErrors();
        $rules = $competition->fresh()->activeRuleSet;
        $this->assertSame(2, $rules->points_for_win);
        $this->assertFalse($rules->sport_config['extra_time_enabled']);
        $this->assertFalse($rules->sport_config['penalty_shootout_enabled']);
    }

    public function test_volleyball_knockout_only_saves_set_rules(): void
    {
        $data = $this->seedCompetitions();
        $competition = $data['volleyballComp'];
        $competition->update(['format' => 'knockout']);
        $this->actingAs($data['eventAdmin'])->get(route('internal.competitions.rules.index', $competition))
            ->assertOk()->assertSee('Best of 3')->assertSee('Penentuan pemenang')
            ->assertDontSee('points_for_win_straight')->assertDontSee('tiebreaker_preset')->assertDontSee('penalti');
        $sets = ['best_of' => 3, 'points_per_set' => 21, 'deciding_set_points' => 15, 'minimum_point_difference' => 2];
        $this->post(route('internal.competitions.rules.store', $competition), $sets + [
            'penalty_shootout_enabled' => 1, 'extra_time_enabled' => 1, 'points_for_win_decider' => 7,
        ])->assertSessionHasNoErrors();
        $this->assertEquals($sets, $competition->fresh()->activeRuleSet->sport_config);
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
            ->assertDontSee('Tambah tim ke kompetisi')
            ->assertDontSee('Tambah pemain ke tim')
            ->assertDontSee('Edit profil tim')
            ->assertDontSee('/admin/masters/teams', false)
            ->assertDontSee('/admin/masters/players', false);

        $this->post(route('internal.competitions.teams.store', $data['footballComp']), ['team_id' => $team->id])
            ->assertForbidden();

        $tc = TeamCompetition::create([
            'competition_id' => $data['footballComp']->id,
            'team_id' => $team->id,
            'status' => 'approved',
        ]);

        $this->put(route('internal.competitions.teams.update', [$data['footballComp'], $tc]), [
            'team_name' => 'Tim Ubah Ditolak',
        ])->assertForbidden();
    }

    public function test_direct_team_and_player_input_creates_and_reuses_records_without_master_step(): void
    {
        Storage::fake('local');

        $data = $this->seedCompetitions();
        $compA = $data['footballComp'];
        $compB = $data['volleyballComp'];

        $this->actingAs($data['eventAdmin']);

        // Add team directly by name without pre-existing master record
        $this->post(route('internal.competitions.teams.store', $compA), [
            'team_name' => 'Rajawali Nusantara',
            'city' => 'Semarang',
            'seed_number' => 1,
        ])->assertRedirect()
            ->assertSessionHas('selected_team_id');

        $team = Team::where('name', 'Rajawali Nusantara')->firstOrFail();
        $this->assertSame('Semarang', $team->city);
        $tcA = TeamCompetition::where('competition_id', $compA->id)->where('team_id', $team->id)->firstOrFail();

        // Duplicate team name (case-insensitive) in same competition rejected
        $this->post(route('internal.competitions.teams.store', $compA), [
            'team_name' => 'rajawali nusantara',
        ])->assertSessionHasErrors('team_name');

        // Same team name in second competition reuses existing Team record
        $this->post(route('internal.competitions.teams.store', $compB), [
            'team_name' => 'Rajawali Nusantara',
        ])->assertRedirect();
        $this->assertSame(1, Team::where('name', 'Rajawali Nusantara')->count());
        $tcB = TeamCompetition::where('competition_id', $compB->id)->where('team_id', $team->id)->firstOrFail();

        // Direct player input requires NIK (16 digits), pas foto, and foto KTP
        $this->post(route('internal.competitions.roster.store', $compA), [
            'team_competition_id' => $tcA->id,
            'player_name' => 'Fajar Pratama',
            'jersey_number' => '9',
            'position' => 'Penyerang',
        ])->assertSessionHasErrors(['nik', 'photo', 'ktp']);

        // Add player directly by name with verified identity documents
        $this->post(route('internal.competitions.roster.store', $compA), [
            'team_competition_id' => $tcA->id,
            'player_name' => 'Fajar Pratama',
            'nik' => '3374012345670001',
            'photo' => UploadedFile::fake()->image('pas-foto.jpg', 300, 400),
            'ktp' => UploadedFile::fake()->image('ktp.jpg', 600, 400),
            'jersey_number' => '9',
            'position' => 'Penyerang',
            'is_captain' => '1',
        ])->assertRedirect()
            ->assertSessionHas('selected_team_id', $tcA->id);

        $player = Player::where('full_name', 'Fajar Pratama')->firstOrFail();
        $rosterA = CompetitionRoster::where('competition_id', $compA->id)
            ->where('player_id', $player->id)
            ->firstOrFail();

        $this->assertSame('9', $rosterA->jersey_number);
        $this->assertTrue($rosterA->is_captain);
        $this->assertTrue($rosterA->isVerified());
        $this->assertSame('3374012345670001', $rosterA->nik);
        $this->assertNotSame('3374012345670001', $rosterA->getRawOriginal('nik'));
        Storage::disk('local')->assertExists($rosterA->photo_path);
        Storage::disk('local')->assertExists($rosterA->ktp_path);

        // Authorized admin can view private player documents with private no-store header
        $this->get(route('internal.competitions.roster.document', [$compA, $rosterA, 'photo']))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('internal.competitions.roster.document', [$compA, $rosterA, 'ktp']))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Cross-competition document access denied
        $this->get(route('internal.competitions.roster.document', [$compB, $rosterA, 'ktp']))
            ->assertNotFound();

        // Duplicate player name in same competition rejected and uploaded files cleaned up
        $this->post(route('internal.competitions.roster.store', $compA), [
            'team_competition_id' => $tcA->id,
            'player_name' => 'fajar pratama',
            'nik' => '3374012345670002',
            'photo' => UploadedFile::fake()->image('dup-photo.jpg', 300, 400),
            'ktp' => UploadedFile::fake()->image('dup-ktp.jpg', 600, 400),
            'jersey_number' => '11',
            'position' => 'Gelandang',
        ])->assertSessionHasErrors('player_name');

        // Same player name in another competition reuses Player record
        $this->post(route('internal.competitions.roster.store', $compB), [
            'team_competition_id' => $tcB->id,
            'player_name' => 'Fajar Pratama',
            'nik' => '3374012345670001',
            'photo' => UploadedFile::fake()->image('pas-foto-b.jpg', 300, 400),
            'ktp' => UploadedFile::fake()->image('ktp-b.jpg', 600, 400),
            'jersey_number' => '4',
            'position' => 'Libero',
        ])->assertRedirect();
        $this->assertSame(1, Player::where('full_name', 'Fajar Pratama')->count());

        // Inline update can replace photo/ktp and clean up old unreferenced files
        $oldPhoto = $rosterA->photo_path;
        $this->put(route('internal.competitions.roster.update', [$compA, $rosterA]), [
            'jersey_number' => '9',
            'position' => 'Penyerang',
            'status' => 'active',
            'is_captain' => '1',
            'photo' => UploadedFile::fake()->image('pas-foto-baru.jpg', 300, 400),
        ])->assertRedirect();

        $rosterA->refresh();
        $this->assertNotSame($oldPhoto, $rosterA->photo_path);
        Storage::disk('local')->assertMissing($oldPhoto);
        Storage::disk('local')->assertExists($rosterA->photo_path);
    }

    public function test_event_admin_and_super_admin_can_edit_team_profile_and_manage_logo_from_roster_page(): void
    {
        Storage::fake('local');

        $data = $this->seedCompetitions();
        $compA = $data['footballComp'];
        $compB = $data['volleyballComp'];
        $data['event']->update(['status' => 'draft']);

        $teamOne = Team::factory()->create([
            'name' => 'Garuda Susulan',
            'city' => 'Bandung',
            'organization_name' => null,
            'manager_name' => null,
            'contact_phone' => null,
            'contact_email' => null,
            'logo_path' => null,
            'status' => 'active',
        ]);
        $teamTwo = Team::factory()->create(['name' => 'Elang Nusantara', 'status' => 'active']);

        $tcA1 = TeamCompetition::create([
            'competition_id' => $compA->id,
            'team_id' => $teamOne->id,
            'status' => 'approved',
            'seed_number' => 2,
        ]);
        $tcA2 = TeamCompetition::create([
            'competition_id' => $compA->id,
            'team_id' => $teamTwo->id,
            'status' => 'approved',
        ]);
        $tcB1 = TeamCompetition::create([
            'competition_id' => $compB->id,
            'team_id' => $teamOne->id,
            'status' => 'approved',
            'seed_number' => 5,
        ]);

        // 1. Event admin sees Edit profil tim and completes profile + uploads logo
        $this->actingAs($data['eventAdmin']);

        $this->get(route('internal.competitions.roster.index', $compA))
            ->assertOk()
            ->assertSee('Edit profil tim')
            ->assertSee('Logo belum diunggah');

        $this->put(route('internal.competitions.teams.update', [$compA, $tcA1]), [
            'editing_team_id' => $tcA1->id,
            'team_name' => 'Garuda Muda FC',
            'organization_name' => 'PB Garuda Jaya',
            'city' => 'Kota Bandung',
            'manager_name' => 'Budi Santoso',
            'contact_phone' => '0812-3456-7890',
            'contact_email' => 'budi@garuda.id',
            'seed_number' => 1,
            'team_logo' => UploadedFile::fake()->image('logo-garuda.png', 240, 240),
        ])->assertRedirect(route('internal.competitions.roster.index', $compA))
            ->assertSessionHas('selected_team_id', $tcA1->id);

        $teamOne->refresh();
        $tcA1->refresh();
        $tcB1->refresh();

        $this->assertSame('Garuda Muda FC', $teamOne->name);
        $this->assertSame('PB Garuda Jaya', $teamOne->organization_name);
        $this->assertSame('Kota Bandung', $teamOne->city);
        $this->assertSame('Budi Santoso', $teamOne->manager_name);
        $this->assertSame('0812-3456-7890', $teamOne->contact_phone);
        $this->assertSame('budi@garuda.id', $teamOne->contact_email);
        $this->assertSame(1, $tcA1->seed_number);
        $this->assertSame(5, $tcB1->seed_number);
        $this->assertNotNull($teamOne->logo_path);
        Storage::disk('local')->assertExists($teamOne->logo_path);

        // Audit log records update without leaking raw private contacts
        $audit = DB::table('activity_logs')
            ->where('action', 'competition.team.updated')
            ->where('subject_id', $tcA1->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($audit);
        $this->assertStringNotContainsString('0812-3456-7890', (string) $audit->after_data);
        $this->assertStringNotContainsString('budi@garuda.id', (string) $audit->after_data);
        $this->assertStringNotContainsString('Budi Santoso', (string) $audit->after_data);

        // Admin logo endpoint works even when event is draft and sends private headers
        $this->get(route('internal.competitions.teams.logo', [$compA, $tcA1]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // 2. Replacing unreferenced logo removes the old file
        $firstLogoPath = $teamOne->logo_path;
        $this->put(route('internal.competitions.teams.update', [$compA, $tcA1]), [
            'editing_team_id' => $tcA1->id,
            'team_name' => 'Garuda Muda FC',
            'team_logo' => UploadedFile::fake()->image('logo-baru.png', 240, 240),
        ])->assertRedirect();

        $teamOne->refresh();
        $this->assertNotSame($firstLogoPath, $teamOne->logo_path);
        Storage::disk('local')->assertMissing($firstLogoPath);
        Storage::disk('local')->assertExists($teamOne->logo_path);

        // 3. Preserves historical logo file if still referenced by a registration submission
        $sharedLogoPath = $teamOne->logo_path;
        TeamRegistrationSubmission::create([
            'competition_id' => $compA->id,
            'idempotency_key' => (string) Str::uuid(),
            'reference_code' => 'REG-TESTLOGO',
            'request_hash' => hash('sha256', 'test-logo'),
            'team_name' => 'Garuda Muda FC',
            'logo_path' => $sharedLogoPath,
            'contact_name' => 'Budi Santoso',
            'contact_phone' => '081234567890',
            'privacy_notice_version' => 'v1',
            'privacy_accepted_at' => now(),
            'status' => 'approved',
            'submitted_at' => now(),
        ]);

        // Super admin removes the team logo; team.logo_path becomes null but submission file stays intact
        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        $this->actingAs($superAdmin)->put(route('internal.competitions.teams.update', [$compA, $tcA1]), [
            'editing_team_id' => $tcA1->id,
            'team_name' => 'Garuda Muda FC',
            'remove_logo' => '1',
        ])->assertRedirect();

        $this->assertNull($teamOne->fresh()->logo_path);
        Storage::disk('local')->assertExists($sharedLogoPath);
        $this->get(route('internal.competitions.teams.logo', [$compA, $tcA1]))->assertNotFound();

        // 4. Duplicate team name in the same competition is rejected and uploaded logo is cleaned up
        $this->actingAs($data['eventAdmin']);
        $filesBefore = Storage::disk('local')->files('registration-logos');

        $this->put(route('internal.competitions.teams.update', [$compA, $tcA1]), [
            'editing_team_id' => $tcA1->id,
            'team_name' => 'elang nusantara',
            'team_logo' => UploadedFile::fake()->image('dup-logo.png', 200, 200),
        ])->assertSessionHasErrors('team_name');

        $this->assertSame($filesBefore, Storage::disk('local')->files('registration-logos'));

        // 5. Validation errors for invalid email/phone/file
        $this->put(route('internal.competitions.teams.update', [$compA, $tcA1]), [
            'editing_team_id' => $tcA1->id,
            'team_name' => 'Garuda Muda FC',
            'contact_phone' => 'abc',
            'contact_email' => 'bukan-email',
            'team_logo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors(['contact_phone', 'contact_email', 'team_logo']);

        // 6. Cross-competition IDOR and cross-event access are blocked
        $this->put(route('internal.competitions.teams.update', [$compB, $tcA1]), [
            'team_name' => 'IDOR Blocked',
        ])->assertNotFound();

        $this->get(route('internal.competitions.teams.logo', [$compB, $tcA1]))
            ->assertNotFound();

        $otherTc = TeamCompetition::create([
            'competition_id' => $data['otherComp']->id,
            'team_id' => $teamTwo->id,
            'status' => 'approved',
        ]);
        $this->put(route('internal.competitions.teams.update', [$data['otherComp'], $otherTc]), [
            'team_name' => 'Cross Event Blocked',
        ])->assertForbidden();
        $this->get(route('internal.competitions.teams.logo', [$data['otherComp'], $otherTc]))
            ->assertForbidden();
    }

    public function test_custom_rosters_manage_role_without_events_update_can_edit_team_profile(): void
    {
        $data = $this->seedCompetitions();
        $comp = $data['footballComp'];
        $team = Team::factory()->create(['name' => 'Bintang Timur', 'status' => 'active']);
        $tc = TeamCompetition::create([
            'competition_id' => $comp->id,
            'team_id' => $team->id,
            'status' => 'approved',
        ]);

        $role = Role::create(['code' => 'roster_manager', 'name' => 'Roster Manager', 'scope' => 'event']);
        $role->permissions()->attach(
            Permission::whereIn('code', ['rosters.view', 'rosters.manage'])->pluck('id'),
        );

        $manager = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $data['event']->id,
            'user_id' => $manager->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($manager)->put(route('internal.competitions.teams.update', [$comp, $tc]), [
            'team_name' => 'Bintang Timur FC',
            'manager_name' => 'Andi Wijaya',
            'contact_phone' => '08199887766',
        ])->assertRedirect();

        $team->refresh();
        $this->assertSame('Bintang Timur FC', $team->name);
        $this->assertSame('Andi Wijaya', $team->manager_name);
        $this->assertSame('08199887766', $team->contact_phone);
    }

    public function test_admin_can_delete_team_without_match_history_and_preserves_other_competitions_and_submission_files(): void
    {
        Storage::fake('local');

        $data = $this->seedCompetitions();
        $compA = $data['footballComp'];
        $compB = $data['volleyballComp'];

        $team = Team::factory()->create(['name' => 'Tim Batal FC', 'status' => 'active']);
        $player = Player::create(['full_name' => 'Pemain Batal', 'status' => 'active']);

        $tcA = TeamCompetition::create([
            'competition_id' => $compA->id,
            'team_id' => $team->id,
            'status' => 'approved',
        ]);
        $tcB = TeamCompetition::create([
            'competition_id' => $compB->id,
            'team_id' => $team->id,
            'status' => 'approved',
        ]);

        // Place team in a group (no matches yet)
        $stage = CompetitionStage::create(['competition_id' => $compA->id, 'name' => 'Grup', 'stage_type' => 'group']);
        $group = CompetitionGroup::create(['competition_id' => $compA->id, 'stage_id' => $stage->id, 'name' => 'Grup A']);
        GroupTeam::create([
            'competition_id' => $compA->id,
            'competition_group_id' => $group->id,
            'team_competition_id' => $tcA->id,
        ]);

        // Add roster with one unreferenced doc and one shared with registration submission
        $privatePhotoPath = UploadedFile::fake()->image('private-photo.jpg', 200, 200)->store('registration-players', 'local');
        $sharedKtpPath = UploadedFile::fake()->image('shared-ktp.jpg', 200, 200)->store('registration-players', 'local');

        $roster = CompetitionRoster::create([
            'competition_id' => $compA->id,
            'team_competition_id' => $tcA->id,
            'player_id' => $player->id,
            'jersey_number' => '8',
            'position' => 'Gelandang',
            'status' => 'active',
            'photo_path' => $privatePhotoPath,
            'ktp_path' => $sharedKtpPath,
        ]);

        $submission = TeamRegistrationSubmission::create([
            'competition_id' => $compA->id,
            'idempotency_key' => (string) Str::uuid(),
            'reference_code' => 'REG-DELTEAM',
            'request_hash' => hash('sha256', 'del-team'),
            'team_name' => 'Tim Batal FC',
            'contact_name' => 'Manajer Batal',
            'contact_phone' => '08123456789',
            'privacy_notice_version' => 'v1',
            'privacy_accepted_at' => now(),
            'status' => 'approved',
            'approved_team_competition_id' => $tcA->id,
            'submitted_at' => now(),
        ]);
        $submission->players()->create([
            'full_name' => 'Pemain Batal',
            'jersey_number' => '8',
            'position' => 'Gelandang',
            'approved_competition_roster_id' => $roster->id,
            'ktp_path' => $sharedKtpPath,
        ]);

        $this->actingAs($data['eventAdmin']);

        // Confirmation checkbox is required
        $this->delete(route('internal.competitions.teams.destroy', [$compA, $tcA]))
            ->assertSessionHasErrors('confirm_delete_team');
        $this->assertDatabaseHas('team_competitions', ['id' => $tcA->id]);

        // Cross-competition IDOR denied with 404
        $this->delete(route('internal.competitions.teams.destroy', [$compB, $tcA]), [
            'confirm_delete_team' => '1',
        ])->assertNotFound();

        // Cross-event access denied with 403
        $otherTeam = Team::factory()->create(['status' => 'active']);
        $otherTc = TeamCompetition::create([
            'competition_id' => $data['otherComp']->id,
            'team_id' => $otherTeam->id,
            'status' => 'approved',
        ]);
        $this->delete(route('internal.competitions.teams.destroy', [$data['otherComp'], $otherTc]), [
            'confirm_delete_team' => '1',
        ])->assertForbidden();

        // Confirmed delete removes team from compA cleanly
        $this->delete(route('internal.competitions.teams.destroy', [$compA, $tcA]), [
            'deleting_team_id' => $tcA->id,
            'confirm_delete_team' => '1',
        ])->assertRedirect(route('internal.competitions.roster.index', $compA));

        $this->assertDatabaseMissing('team_competitions', ['id' => $tcA->id]);
        $this->assertDatabaseMissing('competition_rosters', ['id' => $roster->id]);
        $this->assertDatabaseMissing('group_teams', ['team_competition_id' => $tcA->id]);

        // Global masters, other competition enrollment, and submission record remain intact
        $this->assertDatabaseHas('teams', ['id' => $team->id]);
        $this->assertDatabaseHas('players', ['id' => $player->id]);
        $this->assertDatabaseHas('team_competitions', ['id' => $tcB->id]);
        $this->assertNull($submission->fresh()->approved_team_competition_id);

        // Unreferenced doc removed, submission-referenced doc preserved
        Storage::disk('local')->assertMissing($privatePhotoPath);
        Storage::disk('local')->assertExists($sharedKtpPath);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'competition.team.removed',
            'subject_id' => $tcA->id,
        ]);
    }

    public function test_team_with_match_history_cannot_be_deleted_and_can_be_marked_withdrawn_or_reactivated(): void
    {
        $data = $this->seedCompetitions();
        $comp = $data['footballComp'];

        $teamHome = Team::factory()->create(['name' => 'Garuda Utama', 'status' => 'active']);
        $teamAway = Team::factory()->create(['name' => 'Elang Utama', 'status' => 'active']);
        $player = Player::create(['full_name' => 'Pemain Baru', 'status' => 'active']);

        $tcHome = TeamCompetition::create([
            'competition_id' => $comp->id,
            'team_id' => $teamHome->id,
            'status' => 'approved',
        ]);
        $tcAway = TeamCompetition::create([
            'competition_id' => $comp->id,
            'team_id' => $teamAway->id,
            'status' => 'approved',
        ]);

        $stage = CompetitionStage::create(['competition_id' => $comp->id, 'name' => 'Liga', 'stage_type' => 'league']);
        $rule = CompetitionRuleSet::create(['competition_id' => $comp->id, 'version' => 1, 'status' => 'active']);
        $match = MatchGame::create([
            'competition_id' => $comp->id,
            'stage_id' => $stage->id,
            'rule_set_id' => $rule->id,
            'home_team_competition_id' => $tcHome->id,
            'away_team_competition_id' => $tcAway->id,
            'status' => 'scheduled',
        ]);

        $this->actingAs($data['eventAdmin']);

        // UI explains why deletion is unavailable for a team with matches
        $this->get(route('internal.competitions.roster.index', $comp))
            ->assertOk()
            ->assertSee('Hapus tim dari kompetisi tidak tersedia')
            ->assertSee('Tim sudah tercantum pada jadwal atau hasil pertandingan.');

        // Backend also blocks hard deletion
        $this->delete(route('internal.competitions.teams.destroy', [$comp, $tcHome]), [
            'deleting_team_id' => $tcHome->id,
            'confirm_delete_team' => '1',
        ])->assertSessionHasErrors('delete_team');

        $this->assertDatabaseHas('team_competitions', ['id' => $tcHome->id]);

        // Admin marks the team as withdrawn instead -> match history stays intact
        $this->put(route('internal.competitions.teams.update', [$comp, $tcHome]), [
            'editing_team_id' => $tcHome->id,
            'team_name' => 'Garuda Utama',
            'status' => 'withdrawn',
        ])->assertRedirect(route('internal.competitions.roster.index', $comp));

        $this->assertSame('withdrawn', $tcHome->fresh()->status);
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'home_team_competition_id' => $tcHome->id]);

        // UI reflects withdrawn status and roster additions are blocked
        $this->get(route('internal.competitions.roster.index', $comp))
            ->assertOk()
            ->assertSee('Tim mundur')
            ->assertSee('Mundur');

        $this->post(route('internal.competitions.roster.store', $comp), [
            'team_competition_id' => $tcHome->id,
            'player_id' => $player->id,
            'jersey_number' => '10',
            'position' => 'Penyerang',
        ])->assertSessionHasErrors('team_competition_id');

        // Admin can reactivate the team back to approved
        $this->put(route('internal.competitions.teams.update', [$comp, $tcHome]), [
            'editing_team_id' => $tcHome->id,
            'team_name' => 'Garuda Utama',
            'status' => 'approved',
        ])->assertRedirect();

        $this->assertSame('approved', $tcHome->fresh()->status);

        // Read-only viewer cannot delete teams
        $role = Role::create(['code' => 'roster_viewer_del', 'name' => 'Roster Viewer Del', 'scope' => 'event']);
        $role->permissions()->attach(Permission::where('code', 'rosters.view')->firstOrFail());
        $viewer = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $data['event']->id,
            'user_id' => $viewer->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($viewer)->delete(route('internal.competitions.teams.destroy', [$comp, $tcHome]), [
            'confirm_delete_team' => '1',
        ])->assertForbidden();
    }
}
