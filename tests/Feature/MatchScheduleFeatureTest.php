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
use App\Models\MatchUserAssignment;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\User;
use App\Models\Venue;
use App\Support\BracketEngine;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchScheduleFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function createEventAdmin(Event $event): User
    {
        $user = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
        ]);

        return $user;
    }

    public function test_incomplete_readiness_checklist_items_link_directly_to_missing_sections(): void
    {
        $event = Event::factory()->create(['status' => 'draft', 'timezone' => 'Asia/Jakarta']);
        $sport = Sport::firstOrCreate(
            ['code' => 'football'],
            ['name' => 'Sepak Bola', 'scoring_model' => 'goal_based', 'is_active' => true],
        );
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Baru',
            'slug' => 'liga-baru',
            'status' => 'draft',
        ]);

        $admin = $this->createEventAdmin($event);

        $response = $this->actingAs($admin)->get(route('internal.competitions.matches.index', $competition));

        $response->assertOk()
            ->assertSee('0/5 terpenuhi')
            ->assertSee(route('internal.masters.edit', ['events', $event->id]).'#status', false)
            ->assertSee(route('internal.competitions.rules.index', $competition).'#ruleset-form-heading', false)
            ->assertSee(route('internal.competitions.roster.index', $competition).'#enroll-team-heading', false)
            ->assertSee(route('internal.competitions.structure', $competition).'#stages-heading', false)
            ->assertSee(route('internal.competitions.matches.index', $competition).'#buat-jadwal', false);

        // Once stage exists but venue is still missing, stage/venue checklist item links straight to #venues-heading.
        CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Penyisihan',
            'stage_type' => 'league',
        ]);

        $this->actingAs($admin)->get(route('internal.competitions.matches.index', $competition))
            ->assertOk()
            ->assertSee(route('internal.competitions.structure', $competition).'#venues-heading', false)
            ->assertSee('Tambah venue');
    }

    public function test_schedule_filters_by_stage_status_and_needs_attention(): void
    {
        $event = Event::factory()->create(['status' => 'published', 'timezone' => 'Asia/Jakarta']);
        $sport = Sport::firstOrCreate(
            ['code' => 'football'],
            ['name' => 'Sepak Bola', 'scoring_model' => 'goal_based', 'is_active' => true],
        );
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Piala Filter',
            'slug' => 'piala-filter',
            'status' => 'ready',
        ]);
        $stageA = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Fase Grup',
            'stage_type' => 'group',
        ]);
        $stageB = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Fase Gugur',
            'stage_type' => 'knockout',
        ]);
        $ruleSet = CompetitionRuleSet::create([
            'competition_id' => $competition->id,
            'version' => 1,
            'status' => 'active',
        ]);
        $venue = Venue::create(['event_id' => $event->id, 'name' => 'Stadion A', 'status' => 'active']);
        $compVenue = CompetitionVenue::create(['competition_id' => $competition->id, 'venue_id' => $venue->id, 'is_primary' => true]);

        $team1 = TeamCompetition::create(['competition_id' => $competition->id, 'team_id' => Team::factory()->create(['name' => 'Garuda FC'])->id, 'status' => 'active']);
        $team2 = TeamCompetition::create(['competition_id' => $competition->id, 'team_id' => Team::factory()->create(['name' => 'Elang FC'])->id, 'status' => 'active']);
        $team3 = TeamCompetition::create(['competition_id' => $competition->id, 'team_id' => Team::factory()->create(['name' => 'Rajawali FC'])->id, 'status' => 'active']);

        $admin = $this->createEventAdmin($event);
        $operator = User::factory()->create(['status' => 'active']);

        $completeMatch = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $stageA->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $team1->id,
            'away_team_competition_id' => $team2->id,
            'competition_venue_id' => $compVenue->id,
            'match_number' => 'G-01',
            'starts_at' => '2027-06-10 09:00:00',
            'status' => 'scheduled',
        ]);
        MatchUserAssignment::create([
            'match_id' => $completeMatch->id,
            'user_id' => $operator->id,
            'role_id' => Role::where('code', 'match_operator')->where('scope', 'match')->firstOrFail()->id,
            'assigned_by' => $admin->id,
            'status' => 'active',
        ]);

        MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $stageB->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $team2->id,
            'away_team_competition_id' => $team3->id,
            'match_number' => 'K-01',
            'starts_at' => null,
            'status' => 'postponed',
        ]);

        // Unfiltered view links the incomplete checklist item to ?perlu_dilengkapi=1#daftar-pertandingan.
        $this->actingAs($admin)->get(route('internal.competitions.matches.index', $competition))
            ->assertOk()
            ->assertSee('G-01')
            ->assertSee('K-01')
            ->assertDontSee('openCreator(@js(')
            ->assertSee('aria-label="Lihat pertandingan yang perlu dilengkapi"', false)
            ->assertSee(route('internal.competitions.matches.index', [$competition, 'perlu_dilengkapi' => 1]).'#daftar-pertandingan', false);

        // Filter by stage
        $this->actingAs($admin)->get(route('internal.competitions.matches.index', [$competition, 'tahap' => $stageA->id]))
            ->assertOk()
            ->assertSee('G-01')
            ->assertDontSee('K-01');

        // Filter by status
        $this->actingAs($admin)->get(route('internal.competitions.matches.index', [$competition, 'status' => 'postponed']))
            ->assertOk()
            ->assertSee('K-01')
            ->assertDontSee('G-01');

        // Filter by needs_attention
        $this->actingAs($admin)->get(route('internal.competitions.matches.index', [$competition, 'perlu_dilengkapi' => 1]))
            ->assertOk()
            ->assertSee('aria-label="Reset filter pertandingan"', false)
            ->assertSee('K-01')
            ->assertDontSee('G-01');
    }

    public function test_knockout_bracket_generation_view_downstream_scheduling_and_public_bracket(): void
    {
        $event = Event::factory()->create(['status' => 'published', 'timezone' => 'Asia/Jakarta']);
        $sport = Sport::firstOrCreate(
            ['code' => 'football'],
            ['name' => 'Sepak Bola', 'scoring_model' => 'goal_based', 'is_active' => true],
        );
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Piala Knockout',
            'slug' => 'piala-knockout',
            'status' => 'ready',
        ]);
        $knockoutStage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Babak Gugur',
            'stage_type' => 'knockout',
        ]);
        $ruleSet = CompetitionRuleSet::create([
            'competition_id' => $competition->id,
            'version' => 1,
            'status' => 'active',
        ]);
        $venue = Venue::create(['event_id' => $event->id, 'name' => 'Arena Final', 'status' => 'active']);
        $compVenue = CompetitionVenue::create(['competition_id' => $competition->id, 'venue_id' => $venue->id, 'is_primary' => true]);

        $teamIds = collect(['Alpha', 'Beta', 'Gamma', 'Delta'])
            ->map(fn (string $name, int $i) => TeamCompetition::create([
                'competition_id' => $competition->id,
                'team_id' => Team::factory()->create(['name' => $name])->id,
                'status' => 'active',
                'seed_number' => $i + 1,
            ])->id)
            ->all();

        $admin = $this->createEventAdmin($event);

        // Generating bracket redirects straight to the visual bracket view.
        $this->actingAs($admin)
            ->post(route('internal.competitions.matches.bracket.store', $competition), [
                'stage_id' => $knockoutStage->id,
                'team_ids' => $teamIds,
            ])
            ->assertRedirect(route('internal.competitions.matches.index', [$competition, 'tampilan' => 'bracket']))
            ->assertSessionHasNoErrors();

        $finalMatch = MatchGame::where('competition_id', $competition->id)
            ->where('bracket_round', 2)
            ->firstOrFail();

        // Admin bracket view displays rounds, downstream winner placeholders, and scheduling links.
        $this->actingAs($admin)
            ->get(route('internal.competitions.matches.index', [$competition, 'tampilan' => 'bracket']))
            ->assertOk()
            ->assertSee('Semi Final')
            ->assertSee('Final')
            ->assertSee('Alpha')
            ->assertSee('Pemenang R2-M1')
            ->assertSee('Atur jadwal');

        // Downstream final match can be scheduled (time & venue) even while its teams are still null.
        $this->actingAs($admin)
            ->put(route('internal.competitions.matches.update', [$competition, $finalMatch]), [
                'stage_id' => $knockoutStage->id,
                'rule_set_id' => $ruleSet->id,
                'home_team_competition_id' => '',
                'away_team_competition_id' => '',
                'competition_venue_id' => $compVenue->id,
                'round_name' => 'Final',
                'match_number' => $finalMatch->match_number,
                'status' => 'scheduled',
                'starts_at' => '2027-07-01T19:00',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $finalMatch->refresh();
        $this->assertSame($compVenue->id, $finalMatch->competition_venue_id);
        $this->assertNotNull($finalMatch->starts_at);

        // Public bracket page renders the visual bracket with rounds, teams, venue, and detail links.
        $this->get(route('public.bracket'))
            ->assertOk()
            ->assertSee('Piala Knockout')
            ->assertSee('Babak Gugur')
            ->assertSee('Semi Final')
            ->assertSee('Final')
            ->assertSee('Pemenang R2-M1')
            ->assertSee('Arena Final')
            ->assertSee('aria-label="Ronde Bracket Piala Knockout"', false)
            ->assertSee('data-source-home="'.$finalMatch->source_home_match_id.'"', false)
            ->assertSee('data-source-away="'.$finalMatch->source_away_match_id.'"', false)
            ->assertSee('data-bracket-connectors', false)
            ->assertSee(route('public.matches.show', $finalMatch), false);
    }

    public function test_standings_bracket_pairs_group_winners_with_opposite_runners_up(): void
    {
        [$competition, $source, $target, $teams] = $this->createStandingsBracketFixture();
        $catalog = app(BracketEngine::class)->buildStandingsQualificationCatalog($competition);
        $this->assertTrue($catalog['stages'][0]['is_complete']);
        $preview = $catalog['stages'][0]['plans']['2_0_cross_group'];
        $this->assertTrue($preview['valid']);
        $this->assertSame([$teams[0]->id, $teams[3]->id], [
            $preview['pairings'][0]['home_team_competition_id'],
            $preview['pairings'][0]['away_team_competition_id'],
        ]);

        $this->actingAs($this->createEventAdmin($competition->event))
            ->post(route('internal.competitions.matches.bracket.standings.store', $competition), [
                'source_stage_id' => $source->id,
                'stage_id' => $target->id,
                'qualifiers_per_group' => 2,
                'pairing_mode' => 'cross_group',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('internal.competitions.matches.index', [$competition, 'tampilan' => 'bracket']));

        $matches = MatchGame::where('stage_id', $target->id)->orderBy('bracket_round')->orderBy('bracket_position')->get();
        $this->assertCount(3, $matches);
        $this->assertSame([$teams[0]->id, $teams[3]->id], [$matches[0]->home_team_competition_id, $matches[0]->away_team_competition_id]);
        $this->assertSame([$teams[2]->id, $teams[1]->id], [$matches[1]->home_team_competition_id, $matches[1]->away_team_competition_id]);
        $this->assertSame($matches[0]->id, $matches[2]->source_home_match_id);
        $this->assertSame($matches[1]->id, $matches[2]->source_away_match_id);
    }

    public function test_standings_bracket_rejects_unconfirmed_results_without_creating_matches(): void
    {
        [$competition, $source, $target] = $this->createStandingsBracketFixture();
        MatchGame::where('stage_id', $source->id)->firstOrFail()->update(['is_result_confirmed' => false]);
        $catalog = app(BracketEngine::class)->buildStandingsQualificationCatalog($competition);
        $this->assertFalse($catalog['stages'][0]['is_complete']);
        $this->assertSame(1, $catalog['stages'][0]['pending_matches']);

        $this->actingAs($this->createEventAdmin($competition->event))
            ->post(route('internal.competitions.matches.bracket.standings.store', $competition), [
                'source_stage_id' => $source->id,
                'stage_id' => $target->id,
                'qualifiers_per_group' => 2,
                'pairing_mode' => 'cross_group',
            ])
            ->assertSessionHasErrors('source_stage_id');

        $this->assertDatabaseMissing('matches', ['stage_id' => $target->id]);
    }

    public function test_standings_bracket_rejects_duplicate_generation(): void
    {
        [$competition, $source, $target] = $this->createStandingsBracketFixture();
        $payload = [
            'source_stage_id' => $source->id,
            'stage_id' => $target->id,
            'qualifiers_per_group' => 2,
            'pairing_mode' => 'cross_group',
        ];
        $this->actingAs($this->createEventAdmin($competition->event))
            ->post(route('internal.competitions.matches.bracket.standings.store', $competition), $payload)
            ->assertSessionHasNoErrors();
        $originalIds = MatchGame::where('stage_id', $target->id)->pluck('id')->all();

        $this->post(route('internal.competitions.matches.bracket.standings.store', $competition), $payload)
            ->assertSessionHasErrors('bracket');

        $this->assertCount(3, $originalIds);
        $this->assertSame($originalIds, MatchGame::where('stage_id', $target->id)->pluck('id')->all());
    }

    /**
     * @return array{Competition, CompetitionStage, CompetitionStage, array<int, TeamCompetition>}
     */
    private function createStandingsBracketFixture(): array
    {
        $competition = Competition::factory()->create([
            'sport_id' => Sport::factory()->create(['code' => 'football', 'scoring_model' => 'goal_based'])->id,
        ]);
        $source = CompetitionStage::factory()->create(['competition_id' => $competition->id, 'name' => 'Fase Grup', 'stage_type' => 'group']);
        $target = CompetitionStage::factory()->create(['competition_id' => $competition->id, 'name' => 'Babak Gugur', 'stage_type' => 'knockout']);
        $rule = CompetitionRuleSet::factory()->create(['competition_id' => $competition->id, 'version' => 1, 'status' => 'active']);
        $teams = [];
        foreach (['A', 'B'] as $index => $name) {
            $group = CompetitionGroup::factory()->create(['competition_id' => $competition->id, 'stage_id' => $source->id, 'name' => 'Grup '.$name, 'sort_order' => $index]);
            foreach ([1, 2] as $rank) {
                $team = TeamCompetition::factory()->create(['competition_id' => $competition->id, 'team_id' => Team::factory()->create(['name' => $name.$rank])->id, 'status' => 'active']);
                GroupTeam::factory()->create(['competition_id' => $competition->id, 'competition_group_id' => $group->id, 'team_competition_id' => $team->id]);
                $teams[] = $team;
            }
            MatchGame::factory()->create([
                'competition_id' => $competition->id,
                'stage_id' => $source->id,
                'group_id' => $group->id,
                'rule_set_id' => $rule->id,
                'home_team_competition_id' => $teams[$index * 2]->id,
                'away_team_competition_id' => $teams[$index * 2 + 1]->id,
                'home_score' => 2,
                'away_score' => 0,
                'status' => 'finished',
                'is_result_confirmed' => true,
            ]);
        }

        return [$competition, $source, $target, $teams];
    }
}
