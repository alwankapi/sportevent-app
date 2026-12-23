<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionRoster;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\Event;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\MatchUserAssignment;
use App\Models\Permission;
use App\Models\Player;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DSPLineupTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        return $user;
    }

    private function setupMatch(): array
    {
        $event = Event::factory()->create(['status' => 'published']);
        $sport = Sport::factory()->create();
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'DSP Cup',
            'slug' => 'dsp-cup',
            'status' => 'ready',
        ]);
        $stage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Penyisihan',
            'stage_type' => 'group',
        ]);
        $rule = CompetitionRuleSet::create([
            'competition_id' => $competition->id,
            'version' => 1,
            'status' => 'active',
        ]);
        $home = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create()->id,
            'status' => 'active',
        ]);
        $away = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create()->id,
            'status' => 'active',
        ]);
        $match = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $stage->id,
            'rule_set_id' => $rule->id,
            'home_team_competition_id' => $home->id,
            'away_team_competition_id' => $away->id,
            'starts_at' => '2027-02-01 09:00:00',
            'status' => 'scheduled',
        ]);

        $player = Player::create(['full_name' => 'Nama Snapshot', 'status' => 'active']);
        $roster = CompetitionRoster::create([
            'competition_id' => $competition->id,
            'team_competition_id' => $home->id,
            'player_id' => $player->id,
            'jersey_number' => '10',
            'position' => 'Gelandang',
            'status' => 'active',
        ]);

        return compact('match', 'home', 'away', 'player', 'roster');
    }

    public function test_lineup_page_displays_both_team_names_and_eligible_rosters(): void
    {
        $data = $this->setupMatch();
        $data['roster']->update(['is_starter' => false]);
        $awayPlayer = Player::create(['full_name' => 'Pemain Tamu', 'status' => 'active']);
        CompetitionRoster::create([
            'competition_id' => $data['match']->competition_id,
            'team_competition_id' => $data['away']->id,
            'player_id' => $awayPlayer->id,
            'jersey_number' => '7',
            'position' => 'Penyerang',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('internal.competitions.matches.lineup', $data['match']))
            ->assertOk()
            ->assertSee($data['home']->team->name)
            ->assertSee($data['away']->team->name)
            ->assertSee('10 · Nama Snapshot')
            ->assertSee('7 · Pemain Tamu')
            ->assertSee('value="home" aria-controls="team-dsp-'.$data['home']->id.'"', false)
            ->assertSee('value="away" aria-controls="team-dsp-'.$data['away']->id.'"', false)
            ->assertSee('value="Gelandang"', false)
            ->assertSee('value="Penyerang"', false)
            ->assertSee('Pilih semua');

        $this->assertSame(2, substr_count($response->getContent(), '>Pilih semua</button>'));

        preg_match_all('/<input[^>]+name="players\[0\]\[is_starter\]"[^>]*>/', $response->getContent(), $starterInputs);
        $this->assertCount(2, $starterInputs[0]);
        $this->assertStringNotContainsString('checked', $starterInputs[0][0]);
        $this->assertStringContainsString('checked', $starterInputs[0][1]);
    }

    public function test_confirmed_match_rejects_dsp_writes_without_changing_saved_snapshot(): void
    {
        $data = $this->setupMatch();
        $lineup = MatchLineup::factory()->create([
            'match_id' => $data['match']->id,
            'team_competition_id' => $data['home']->id,
        ]);
        $snapshot = MatchLineupPlayer::factory()->create([
            'match_lineup_id' => $lineup->id,
            'team_competition_id' => $data['home']->id,
            'competition_roster_id' => $data['roster']->id,
            'full_name_snapshot' => 'Nama Snapshot',
            'jersey_number_snapshot' => '10',
            'position_snapshot' => 'Gelandang',
            'is_starter' => false,
        ]);
        $data['match']->update(['is_result_confirmed' => true]);

        $this->actingAs($this->admin())
            ->get(route('internal.competitions.matches.lineup', $data['match']))
            ->assertOk()
            ->assertDontSee('Pilih semua');

        $this->post(route('internal.competitions.matches.lineup.store', $data['match']), [
            'team_competition_id' => $data['home']->id,
            'players' => [[
                'selected' => '1',
                'competition_roster_id' => $data['roster']->id,
                'is_starter' => '1',
            ]],
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('players');

        $this->assertDatabaseHas('match_lineup_players', [
            'id' => $snapshot->id,
            'position_snapshot' => 'Gelandang',
            'is_starter' => false,
        ]);
        $this->assertSame($lineup->version, $lineup->fresh()->version);
    }

    public function test_selected_substitute_is_saved_without_is_starter(): void
    {
        $data = $this->setupMatch();

        $this->actingAs($this->admin())
            ->post(route('internal.competitions.matches.lineup.store', $data['match']), [
                'team_competition_id' => $data['home']->id,
                'players' => [[
                    'selected' => '1',
                    'competition_roster_id' => $data['roster']->id,
                ]],
            ])
            ->assertRedirect()
            ->assertSessionHas('dsp_team_id', $data['home']->id)
            ->assertSessionHasNoErrors();

        $lineup = MatchLineup::where('match_id', $data['match']->id)
            ->where('team_competition_id', $data['home']->id)
            ->firstOrFail();
        $this->assertDatabaseHas('match_lineup_players', [
            'match_lineup_id' => $lineup->id,
            'team_competition_id' => $data['home']->id,
            'competition_roster_id' => $data['roster']->id,
            'full_name_snapshot' => 'Nama Snapshot',
            'is_starter' => false,
        ]);
    }

    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_lineup_rejects_duplicate_roster_and_keeps_snapshot(): void
    {
        $data = $this->setupMatch();
        $lineup = MatchLineup::create([
            'match_id' => $data['match']->id,
            'team_competition_id' => $data['home']->id,
            'status' => 'draft',
            'version' => 1,
        ]);

        $player = MatchLineupPlayer::create([
            'match_lineup_id' => $lineup->id,
            'team_competition_id' => $data['home']->id,
            'competition_roster_id' => $data['roster']->id,
            'full_name_snapshot' => 'Nama Snapshot',
            'jersey_number_snapshot' => '10',
            'position_snapshot' => 'Gelandang',
            'is_starter' => true,
        ]);

        $this->expectException(QueryException::class);
        MatchLineupPlayer::create([
            'match_lineup_id' => $lineup->id,
            'team_competition_id' => $data['home']->id,
            'competition_roster_id' => $data['roster']->id,
            'full_name_snapshot' => 'Duplikat',
            'jersey_number_snapshot' => '10',
            'position_snapshot' => 'Gelandang',
            'is_starter' => false,
        ]);

        $data['player']->update(['full_name' => 'Nama Berubah']);
        $data['roster']->update(['jersey_number' => '99', 'position' => 'Bek']);
        $player->refresh();
        $this->assertSame('Nama Snapshot', $player->full_name_snapshot);
        $this->assertSame('10', $player->jersey_number_snapshot);
        $this->assertSame('Gelandang', $player->position_snapshot);
    }

    public function test_lineup_team_must_be_one_of_match_participants(): void
    {
        $data = $this->setupMatch();
        $otherTeam = TeamCompetition::create([
            'competition_id' => $data['match']->competition_id,
            'team_id' => Team::factory()->create()->id,
            'status' => 'active',
        ]);

        $lineup = MatchLineup::create([
            'match_id' => $data['match']->id,
            'team_competition_id' => $otherTeam->id,
            'status' => 'draft',
            'version' => 1,
        ]);

        $this->assertFalse($lineup->isTeamParticipant());
    }

    public function test_lineup_page_renders_empty_states_for_unassigned_team_slots_and_empty_rosters(): void
    {
        $data = $this->setupMatch();
        $admin = $this->admin();

        // Away team has no active roster yet -> shows empty roster state with roster management link
        $this->actingAs($admin)
            ->get(route('internal.competitions.matches.lineup', $data['match']))
            ->assertOk()
            ->assertSee('Belum ada daftar pemain aktif')
            ->assertSee(route('internal.competitions.roster.index', $data['match']->competition), false);

        // One slot unassigned -> shows slot empty state alongside assigned team
        $data['match']->update(['away_team_competition_id' => null]);
        $this->actingAs($admin)
            ->get(route('internal.competitions.matches.lineup', $data['match']))
            ->assertOk()
            ->assertSee('Tim Tandang belum ditetapkan')
            ->assertSee($data['home']->team->name);

        // Both slots unassigned -> shows match participants empty state
        $data['match']->update(['home_team_competition_id' => null]);
        $this->actingAs($admin)
            ->get(route('internal.competitions.matches.lineup', $data['match']))
            ->assertOk()
            ->assertSee('Tim peserta pertandingan belum ditetapkan');
    }

    public function test_locked_and_view_only_lineup_renders_grouped_snapshot_and_gates_score_console_link(): void
    {
        $data = $this->setupMatch();
        $admin = $this->admin();

        $benchPlayer = Player::create(['full_name' => 'Pemain Cadangan Resmi', 'status' => 'active']);
        $benchRoster = CompetitionRoster::create([
            'competition_id' => $data['match']->competition_id,
            'team_competition_id' => $data['home']->id,
            'player_id' => $benchPlayer->id,
            'jersey_number' => '22',
            'position' => 'Kiper',
            'status' => 'active',
        ]);

        $lineup = MatchLineup::create([
            'match_id' => $data['match']->id,
            'team_competition_id' => $data['home']->id,
            'status' => 'submitted',
            'version' => 3,
            'updated_by' => $admin->id,
        ]);
        MatchLineupPlayer::create([
            'match_lineup_id' => $lineup->id,
            'team_competition_id' => $data['home']->id,
            'competition_roster_id' => $data['roster']->id,
            'full_name_snapshot' => 'Nama Snapshot',
            'jersey_number_snapshot' => '10',
            'position_snapshot' => 'Gelandang',
            'is_starter' => true,
            'sequence_number' => 1,
        ]);
        MatchLineupPlayer::create([
            'match_lineup_id' => $lineup->id,
            'team_competition_id' => $data['home']->id,
            'competition_roster_id' => $benchRoster->id,
            'full_name_snapshot' => 'Pemain Cadangan Resmi',
            'jersey_number_snapshot' => '22',
            'position_snapshot' => 'Kiper',
            'is_starter' => false,
            'sequence_number' => 12,
        ]);

        // View-only match observer without score or manage permissions
        $observerRole = Role::create([
            'code' => 'dsp_observer',
            'name' => 'DSP Observer',
            'scope' => 'match',
            'is_system' => false,
        ]);
        $observerRole->permissions()->attach(Permission::where('code', 'match_lineups.view')->firstOrFail());

        $observer = User::factory()->create(['status' => 'active']);
        MatchUserAssignment::create([
            'match_id' => $data['match']->id,
            'user_id' => $observer->id,
            'role_id' => $observerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($observer)
            ->get(route('internal.competitions.matches.lineup', $data['match']))
            ->assertOk()
            ->assertSee('Mode Baca Saja')
            ->assertSee('Versi 3')
            ->assertSeeInOrder(['Pemain Inti', 'Nama Snapshot', 'Pemain Cadangan', 'Pemain Cadangan Resmi'])
            ->assertDontSee('Simpan DSP tim')
            ->assertDontSee(route('internal.scores.show', $data['match']), false);

        // Super admin on confirmed match sees locked badge AND score console cross-link
        $data['match']->update(['is_result_confirmed' => true]);
        $this->actingAs($admin)
            ->get(route('internal.competitions.matches.lineup', $data['match']))
            ->assertOk()
            ->assertSee('Hasil Dikunci · DSP Terkunci')
            ->assertSee(route('internal.scores.show', $data['match']), false)
            ->assertDontSee('Simpan DSP tim');
    }
}
