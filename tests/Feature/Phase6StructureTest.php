<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionGroup;
use App\Models\CompetitionStage;
use App\Models\CompetitionVenue;
use App\Models\Event;
use App\Models\GroupTeam;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\Venue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6StructureTest extends TestCase
{
    use RefreshDatabase;

    private function competition(): Competition
    {
        $event = Event::factory()->create(['status' => 'published']);
        $sport = Sport::factory()->create();

        return Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Utama',
            'slug' => 'liga-utama',
            'status' => 'ready',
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

    public function test_stage_group_venue_and_team_placement_are_created_in_same_competition(): void
    {
        $competition = $this->competition();
        $stage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Babak Penyisihan',
            'stage_type' => 'group',
        ]);
        $group = CompetitionGroup::create([
            'competition_id' => $competition->id,
            'stage_id' => $stage->id,
            'name' => 'Grup A',
        ]);
        $team = Team::factory()->create();
        $teamCompetition = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => $team->id,
            'status' => 'active',
            'registered_at' => now(),
        ]);
        $venue = Venue::create([
            'event_id' => $competition->event_id,
            'name' => 'Arena Utama',
            'status' => 'active',
        ]);
        $competitionVenue = CompetitionVenue::create([
            'competition_id' => $competition->id,
            'venue_id' => $venue->id,
            'is_primary' => true,
        ]);
        $placement = GroupTeam::create([
            'competition_id' => $competition->id,
            'competition_group_id' => $group->id,
            'team_competition_id' => $teamCompetition->id,
            'seed_number' => 1,
        ]);

        $this->assertDatabaseHas('competition_stages', ['id' => $stage->id, 'competition_id' => $competition->id]);
        $this->assertDatabaseHas('competition_groups', ['id' => $group->id, 'stage_id' => $stage->id]);
        $this->assertTrue($competitionVenue->is_primary);
        $this->assertDatabaseHas('group_teams', ['id' => $placement->id, 'team_competition_id' => $teamCompetition->id]);
    }

    public function test_cross_competition_group_and_team_scope_are_rejected(): void
    {
        $competitionA = $this->competition();
        $competitionB = $this->competition();
        $competitionB->update(['slug' => 'liga-kedua']);

        $stage = CompetitionStage::create([
            'competition_id' => $competitionA->id,
            'name' => 'Penyisihan',
            'stage_type' => 'group',
        ]);
        $team = Team::factory()->create();
        $teamCompetition = TeamCompetition::create([
            'competition_id' => $competitionA->id,
            'team_id' => $team->id,
            'status' => 'active',
        ]);

        try {
            CompetitionGroup::create([
                'competition_id' => $competitionB->id,
                'stage_id' => $stage->id,
                'name' => 'Grup Silang',
            ]);
            $this->fail('Group lintas kompetisi diterima');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('FOREIGN KEY', strtoupper($exception->getMessage()));
        }

        $group = CompetitionGroup::create([
            'competition_id' => $competitionA->id,
            'stage_id' => $stage->id,
            'name' => 'Grup A',
        ]);

        try {
            GroupTeam::create([
                'competition_id' => $competitionB->id,
                'competition_group_id' => $group->id,
                'team_competition_id' => $teamCompetition->id,
            ]);
            $this->fail('Penempatan lintas kompetisi diterima');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('FOREIGN KEY', strtoupper($exception->getMessage()));
        }
    }
}
