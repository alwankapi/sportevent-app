<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionGroup;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\CompetitionVenue;
use App\Models\Event;
use App\Models\MatchGame;
use App\Models\MatchUserAssignment;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6MatchScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function competitionWithScheduleData(): array
    {
        $event = Event::factory()->create(['status' => 'published']);
        $sport = Sport::factory()->create();
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Piala Jadwal',
            'slug' => 'piala-jadwal',
            'status' => 'ready',
        ]);
        $stage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Penyisihan',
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
        $venue = Venue::create([
            'event_id' => $event->id,
            'name' => 'Lapangan Utama',
            'status' => 'active',
        ]);
        $competitionVenue = CompetitionVenue::create([
            'competition_id' => $competition->id,
            'venue_id' => $venue->id,
            'is_primary' => true,
        ]);

        $homeTeam = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create()->id,
            'status' => 'active',
        ]);
        $awayTeam = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create()->id,
            'status' => 'active',
        ]);

        return compact('competition', 'stage', 'group', 'ruleSet', 'competitionVenue', 'homeTeam', 'awayTeam');
    }

    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_match_can_be_scheduled_with_valid_composite_scope(): void
    {
        $data = $this->competitionWithScheduleData();
        $match = MatchGame::create([
            'competition_id' => $data['competition']->id,
            'stage_id' => $data['stage']->id,
            'group_id' => $data['group']->id,
            'rule_set_id' => $data['ruleSet']->id,
            'home_team_competition_id' => $data['homeTeam']->id,
            'away_team_competition_id' => $data['awayTeam']->id,
            'competition_venue_id' => $data['competitionVenue']->id,
            'starts_at' => '2027-01-10 09:00:00',
            'ends_at' => '2027-01-10 11:00:00',
            'status' => 'scheduled',
        ]);

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'competition_id' => $data['competition']->id,
            'home_team_competition_id' => $data['homeTeam']->id,
            'away_team_competition_id' => $data['awayTeam']->id,
        ]);
    }

    public function test_cross_competition_stage_team_and_rule_are_rejected(): void
    {
        $data = $this->competitionWithScheduleData();
        $other = $this->competitionWithScheduleData();

        try {
            MatchGame::create([
                'competition_id' => $data['competition']->id,
                'stage_id' => $other['stage']->id,
                'rule_set_id' => $other['ruleSet']->id,
                'home_team_competition_id' => $other['homeTeam']->id,
                'away_team_competition_id' => $data['awayTeam']->id,
                'starts_at' => '2027-01-10 09:00:00',
            ]);
            $this->fail('Match lintas kompetisi diterima');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('FOREIGN KEY', strtoupper($exception->getMessage()));
        }
    }

    public function test_match_assignment_must_use_match_role_and_is_active(): void
    {
        $data = $this->competitionWithScheduleData();
        $match = MatchGame::create([
            'competition_id' => $data['competition']->id,
            'stage_id' => $data['stage']->id,
            'rule_set_id' => $data['ruleSet']->id,
            'home_team_competition_id' => $data['homeTeam']->id,
            'away_team_competition_id' => $data['awayTeam']->id,
            'starts_at' => '2027-01-10 09:00:00',
        ]);
        $operator = User::factory()->create();
        $role = Role::create([
            'code' => 'match_operator_test',
            'name' => 'Match Operator Test',
            'scope' => 'match',
            'is_system' => false,
        ]);
        $assignment = MatchUserAssignment::create([
            'match_id' => $match->id,
            'user_id' => $operator->id,
            'role_id' => $role->id,
            'assigned_by' => $operator->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('match_user_assignments', [
            'id' => $assignment->id,
            'match_id' => $match->id,
            'status' => 'active',
        ]);
    }
}
