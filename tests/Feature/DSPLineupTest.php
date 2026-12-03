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
        $awayPlayer = Player::create(['full_name' => 'Pemain Tamu', 'status' => 'active']);
        CompetitionRoster::create([
            'competition_id' => $data['match']->competition_id,
            'team_competition_id' => $data['away']->id,
            'player_id' => $awayPlayer->id,
            'jersey_number' => '7',
            'position' => 'Penyerang',
            'status' => 'approved',
        ]);

        $this->actingAs($this->admin())
            ->get(route('internal.competitions.matches.lineup', $data['match']))
            ->assertOk()
            ->assertSee($data['home']->team->name)
            ->assertSee($data['away']->team->name)
            ->assertSee('10 · Nama Snapshot · Gelandang')
            ->assertSee('7 · Pemain Tamu · Penyerang');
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
}
