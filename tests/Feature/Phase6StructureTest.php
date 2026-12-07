<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionGroup;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\CompetitionVenue;
use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\GroupTeam;
use App\Models\MatchGame;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\RolePermissionSeeder;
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

    public function test_admin_can_update_and_safely_delete_competition_structure_elements(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $competition = $this->competition();
        $otherCompetition = $this->competition();
        $otherCompetition->update(['slug' => 'liga-lain-edit']);

        $eventAdmin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $competition->event_id,
            'user_id' => $eventAdmin->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
        ]);

        $teamA = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create(['name' => 'Tim Struktur A'])->id,
            'status' => 'approved',
        ]);
        $teamB = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create(['name' => 'Tim Struktur B'])->id,
            'status' => 'approved',
        ]);

        $this->actingAs($eventAdmin);

        // Create stage, two groups, venue, and placement
        $this->post(route('internal.competitions.stages.store', $competition), [
            'name' => 'Penyisihan Lama',
            'stage_type' => 'group',
            'sort_order' => 1,
        ])->assertRedirect();
        $stage = CompetitionStage::where('competition_id', $competition->id)->firstOrFail();

        $this->post(route('internal.competitions.groups.store', $competition), [
            'stage_id' => $stage->id,
            'name' => 'Grup Lama',
            'sort_order' => 1,
        ])->assertRedirect();
        $this->post(route('internal.competitions.groups.store', $competition), [
            'stage_id' => $stage->id,
            'name' => 'Grup Dua',
            'sort_order' => 2,
        ])->assertRedirect();
        $group1 = CompetitionGroup::where('stage_id', $stage->id)->where('name', 'Grup Lama')->firstOrFail();
        $group2 = CompetitionGroup::where('stage_id', $stage->id)->where('name', 'Grup Dua')->firstOrFail();

        $this->post(route('internal.competitions.venues.store', $competition), [
            'name' => 'GOR Lama',
            'address' => 'Jl. Satu',
            'capacity' => 500,
            'is_primary' => '1',
        ])->assertRedirect();
        $compVenue = CompetitionVenue::where('competition_id', $competition->id)->firstOrFail();

        $this->post(route('internal.competitions.group-teams.store', $competition), [
            'competition_group_id' => $group1->id,
            'team_competition_id' => $teamA->id,
            'seed_number' => 1,
        ])->assertRedirect();
        $placement = GroupTeam::where('competition_group_id', $group1->id)->firstOrFail();

        // Update stage, group, venue, and placement
        $this->put(route('internal.competitions.stages.update', [$competition, $stage]), [
            'name' => 'Penyisihan Baru',
            'stage_type' => 'group',
            'sort_order' => 2,
            'status' => 'active',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Penyisihan Baru', $stage->fresh()->name);
        $this->assertSame('active', $stage->fresh()->status);

        $this->put(route('internal.competitions.groups.update', [$competition, $group1]), [
            'name' => 'Grup A Baru',
            'sort_order' => 3,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Grup A Baru', $group1->fresh()->name);

        $this->put(route('internal.competitions.venues.update', [$competition, $compVenue]), [
            'name' => 'GOR Baru',
            'address' => 'Jl. Dua',
            'capacity' => 1200,
            'timezone' => 'Asia/Jakarta',
            'notes' => 'Renovasi selesai',
            'is_primary' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('GOR Baru', $compVenue->fresh()->venue->name);
        $this->assertSame(1200, $compVenue->fresh()->venue->capacity);

        $this->put(route('internal.competitions.group-teams.update', [$competition, $placement]), [
            'competition_group_id' => $group2->id,
            'seed_number' => 4,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($group2->id, $placement->fresh()->competition_group_id);
        $this->assertSame(4, $placement->fresh()->seed_number);

        // Structure page renders edit controls
        $this->get(route('internal.competitions.structure', $competition))
            ->assertOk()
            ->assertSee('Ubah tahap Penyisihan Baru')
            ->assertSee('Ubah grup Grup A Baru')
            ->assertSee('Ubah venue GOR Baru')
            ->assertSee('Ubah penempatan Tim Struktur A');

        // Deleting stage with groups is rejected safely
        $this->delete(route('internal.competitions.stages.destroy', [$competition, $stage]))
            ->assertSessionHasErrors('stage');

        // Deleting venue used in a match is rejected safely
        $ruleSet = CompetitionRuleSet::create([
            'competition_id' => $competition->id,
            'version' => 1,
            'status' => 'active',
        ]);
        $match = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $stage->id,
            'group_id' => $group2->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $teamA->id,
            'away_team_competition_id' => $teamB->id,
            'competition_venue_id' => $compVenue->id,
            'status' => 'scheduled',
        ]);
        $this->delete(route('internal.competitions.venues.destroy', [$competition, $compVenue]))
            ->assertSessionHasErrors('venue');
        $this->delete(route('internal.competitions.group-teams.destroy', [$competition, $placement]))
            ->assertSessionHasErrors('placement');

        // Group1 (empty) can be deleted cleanly
        $this->delete(route('internal.competitions.groups.destroy', [$competition, $group1]))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('competition_groups', ['id' => $group1->id]);

        // Cross-event edit/delete is forbidden
        $this->put(route('internal.competitions.stages.update', [$otherCompetition, $stage]), [
            'name' => 'Ilegal',
            'stage_type' => 'group',
            'sort_order' => 1,
            'status' => 'active',
        ])->assertNotFound();

        $otherStage = CompetitionStage::create([
            'competition_id' => $otherCompetition->id,
            'name' => 'Stage Lain',
            'stage_type' => 'group',
        ]);
        $this->put(route('internal.competitions.stages.update', [$otherCompetition, $otherStage]), [
            'name' => 'Ilegal',
            'stage_type' => 'group',
            'sort_order' => 1,
            'status' => 'active',
        ])->assertForbidden();
        $this->assertNotNull($match->fresh());
    }
}
