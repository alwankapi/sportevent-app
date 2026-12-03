<?php

namespace Tests\Feature;

use App\Livewire\Admin\MatchScoreConsole;
use App\Models\Competition;
use App\Models\CompetitionRoster;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\Event;
use App\Models\MatchGame;
use App\Models\MatchUserAssignment;
use App\Models\Player;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MatchScoreConsoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * @return array{match: MatchGame, home: TeamCompetition, away: TeamCompetition, homeRoster: CompetitionRoster, awayRoster: CompetitionRoster}
     */
    private function setupMatch(string $sportCode = 'futsal'): array
    {
        $event = Event::factory()->create(['status' => 'published', 'published_at' => now()]);
        $sport = Sport::factory()->create([
            'code' => $sportCode,
            'name' => ucfirst($sportCode),
            'scoring_model' => $sportCode === 'volleyball' ? 'set_based' : 'goal_based',
        ]);
        $competition = Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'slug' => 'comp-'.$sportCode.'-'.uniqid(),
            'status' => 'ongoing',
        ]);
        $stage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Grup',
            'stage_type' => 'group',
        ]);
        $rule = CompetitionRuleSet::create([
            'competition_id' => $competition->id,
            'version' => 1,
            'status' => 'active',
        ]);
        $home = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create(['name' => 'Garuda Utama'])->id,
            'status' => 'active',
        ]);
        $away = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create(['name' => 'Elang Jaya'])->id,
            'status' => 'active',
        ]);
        $match = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $stage->id,
            'rule_set_id' => $rule->id,
            'home_team_competition_id' => $home->id,
            'away_team_competition_id' => $away->id,
            'status' => 'scheduled',
        ]);

        $homeRoster = CompetitionRoster::create([
            'competition_id' => $competition->id,
            'team_competition_id' => $home->id,
            'player_id' => Player::create(['full_name' => 'Pemain Kandang', 'status' => 'active'])->id,
            'jersey_number' => '10',
            'position' => 'Pivot',
            'status' => 'active',
        ]);
        $awayRoster = CompetitionRoster::create([
            'competition_id' => $competition->id,
            'team_competition_id' => $away->id,
            'player_id' => Player::create(['full_name' => 'Pemain Tandang', 'status' => 'active'])->id,
            'jersey_number' => '7',
            'position' => 'Flank',
            'status' => 'active',
        ]);

        return compact('match', 'home', 'away', 'homeRoster', 'awayRoster');
    }

    public function test_assigned_operator_can_operate_futsal_match_console_via_livewire(): void
    {
        $data = $this->setupMatch('futsal');
        $operator = User::factory()->create(['status' => 'active']);
        $assignment = MatchUserAssignment::create([
            'match_id' => $data['match']->id,
            'user_id' => $operator->id,
            'role_id' => Role::where('code', 'match_operator')->firstOrFail()->id,
            'status' => 'active',
        ]);

        $this->actingAs($operator)
            ->get(route('internal.scores.show', $data['match']))
            ->assertOk()
            ->assertSeeLivewire(MatchScoreConsole::class);

        Livewire::actingAs($operator)
            ->test(MatchScoreConsole::class, ['match' => $data['match']])
            ->call('updateMatchStatus', 'live')
            ->assertSet('matchStatus', 'live')
            ->call('adjustScore', 'home', 1)
            ->call('adjustScore', 'home', 1)
            ->call('adjustScore', 'away', 1)
            ->assertSet('homeScore', 2)
            ->assertSet('awayScore', 1)
            ->set('eventTeamId', (string) $data['home']->id)
            ->set('eventType', 'goal')
            ->set('rosterId', (string) $data['homeRoster']->id)
            ->set('clockMinute', '14')
            ->set('eventNote', 'Tendangan keras')
            ->call('recordEvent')
            ->assertHasNoErrors()
            ->assertSee('Pemain Kandang')
            ->call('finalizeMatch')
            ->assertHasNoErrors();

        $fresh = $data['match']->fresh();
        $this->assertSame('finished', $fresh->status);
        $this->assertTrue($fresh->is_result_confirmed);
        $this->assertSame(2, $fresh->home_score);
        $this->assertSame(1, $fresh->away_score);
        $this->assertDatabaseHas('match_events', [
            'match_id' => $data['match']->id,
            'competition_roster_id' => $data['homeRoster']->id,
            'event_type' => 'goal',
            'clock_minute' => 14,
        ]);

        // Revocation must block subsequent Livewire calls even on an open component
        $component = Livewire::actingAs($operator)
            ->test(MatchScoreConsole::class, ['match' => $data['match']->fresh()]);
        $assignment->update(['status' => 'revoked']);
        $component->call('updateMatchStatus', 'scheduled')->assertForbidden();
    }

    public function test_volleyball_console_saves_sets_and_finalizes_without_reload(): void
    {
        $data = $this->setupMatch('volleyball');
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        $component = Livewire::actingAs($admin)
            ->test(MatchScoreConsole::class, ['match' => $data['match']]);

        foreach ([1, 2, 3] as $setNumber) {
            $component
                ->set("sets.{$setNumber}.home_points", 25)
                ->set("sets.{$setNumber}.away_points", 18)
                ->set("sets.{$setNumber}.status", 'finished')
                ->call('saveSet', $setNumber)
                ->assertHasNoErrors();
        }

        $component
            ->call('finalizeVolleyballMatch')
            ->assertHasNoErrors()
            ->assertDontSee('Simpan set');

        $fresh = $data['match']->fresh();
        $this->assertTrue($fresh->is_result_confirmed);
        $this->assertSame(3, $fresh->home_score);
        $this->assertSame(0, $fresh->away_score);

        // Super Admin can submit correction with audit trail
        $component
            ->set('correctionSets.0.home_points', 20)
            ->set('correctionSets.0.away_points', 25)
            ->set('correctionSets.1.home_points', 20)
            ->set('correctionSets.1.away_points', 25)
            ->set('correctionSets.2.home_points', 20)
            ->set('correctionSets.2.away_points', 25)
            ->set('correctionReason', 'Koreksi hasil set resmi panitia')
            ->call('submitCorrection')
            ->assertHasNoErrors();

        $fresh = $data['match']->fresh();
        $this->assertSame(0, $fresh->home_score);
        $this->assertSame(3, $fresh->away_score);
        $this->assertDatabaseHas('match_result_revisions', [
            'match_id' => $data['match']->id,
            'reason' => 'Koreksi hasil set resmi panitia',
        ]);
    }

    public function test_console_rejects_unassigned_user_and_cross_team_roster_event(): void
    {
        $data = $this->setupMatch('futsal');
        $stranger = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($stranger)
            ->test(MatchScoreConsole::class, ['match' => $data['match']])
            ->assertForbidden();

        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        Livewire::actingAs($admin)
            ->test(MatchScoreConsole::class, ['match' => $data['match']])
            ->set('eventTeamId', (string) $data['home']->id)
            ->set('eventType', 'goal')
            ->set('rosterId', (string) $data['awayRoster']->id)
            ->call('recordEvent')
            ->assertHasErrors(['rosterId']);
    }
}
