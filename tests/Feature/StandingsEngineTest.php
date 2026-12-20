<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\Event;
use App\Models\MatchGame;
use App\Models\MatchSet;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\User;
use App\Support\SportEngine;
use App\Support\StandingEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StandingsEngineTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, string>  $teamNames
     * @param  array<string, mixed>  $sportConfig
     * @param  array<int, string>|null  $tiebreakerOrder
     * @return array{competition: Competition, stage: CompetitionStage, ruleSet: CompetitionRuleSet, teams: array<int, TeamCompetition>}
     */
    private function createVolleyballCompetition(
        array $teamNames,
        array $sportConfig = ['best_of' => 5],
        ?array $tiebreakerOrder = null,
        string $eventStatus = 'published',
    ): array {
        $event = Event::factory()->create([
            'status' => $eventStatus,
            'published_at' => $eventStatus === 'published' ? now() : null,
        ]);
        $sport = Sport::firstOrCreate(
            ['code' => 'volleyball'],
            ['name' => 'Voli', 'scoring_model' => 'set_based', 'is_active' => true],
        );
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Voli Uji '.uniqid(),
            'slug' => 'liga-voli-'.uniqid(),
            'format' => 'league',
            'status' => 'ongoing',
        ]);
        $stage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Penyisihan',
            'stage_type' => 'league',
        ]);
        $ruleSet = CompetitionRuleSet::create([
            'competition_id' => $competition->id,
            'version' => 1,
            'status' => 'active',
            'points_for_win' => 3,
            'points_for_draw' => 1,
            'points_for_loss' => 0,
            'tiebreaker_order' => $tiebreakerOrder,
            'sport_config' => $sportConfig,
        ]);

        $teams = [];
        foreach ($teamNames as $name) {
            $teams[] = TeamCompetition::create([
                'competition_id' => $competition->id,
                'team_id' => Team::factory()->create(['name' => $name])->id,
                'status' => 'active',
            ]);
        }

        return compact('competition', 'stage', 'ruleSet', 'teams');
    }

    /**
     * @param  array<int, array{0: int, 1: int}>  $setScores
     */
    private function recordConfirmedVolleyballMatch(
        Competition $competition,
        CompetitionStage $stage,
        CompetitionRuleSet $ruleSet,
        TeamCompetition $home,
        TeamCompetition $away,
        array $setScores,
        int $actorId,
    ): MatchGame {
        $match = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $stage->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $home->id,
            'away_team_competition_id' => $away->id,
            'status' => 'live',
        ]);

        foreach ($setScores as $index => [$homePoints, $awayPoints]) {
            MatchSet::create([
                'match_id' => $match->id,
                'set_number' => $index + 1,
                'home_points' => $homePoints,
                'away_points' => $awayPoints,
                'status' => 'finished',
                'winner_team_competition_id' => $homePoints > $awayPoints ? $home->id : $away->id,
            ]);
        }

        return app(SportEngine::class)->finalizeVolleyball($match, $actorId);
    }

    public function test_volleyball_standings_award_3_0_and_2_1_points_with_set_and_point_ratios(): void
    {
        $setup = $this->createVolleyballCompetition(['Tim A', 'Tim B', 'Tim C']);
        $actor = User::factory()->create();
        [$teamA, $teamB, $teamC] = $setup['teams'];

        // A beats B 3-0 -> A: 3 pts, B: 0 pts (75-54)
        $this->recordConfirmedVolleyballMatch(
            $setup['competition'],
            $setup['stage'],
            $setup['ruleSet'],
            $teamA,
            $teamB,
            [[25, 18], [25, 19], [25, 17]],
            $actor->id,
        );

        // B beats C 3-2 -> B: +2 pts (total 2), C: +1 pt (total 1)
        $this->recordConfirmedVolleyballMatch(
            $setup['competition'],
            $setup['stage'],
            $setup['ruleSet'],
            $teamB,
            $teamC,
            [[25, 20], [20, 25], [25, 22], [18, 25], [15, 11]],
            $actor->id,
        );

        // Live unconfirmed match must be ignored
        $liveMatch = MatchGame::create([
            'competition_id' => $setup['competition']->id,
            'stage_id' => $setup['stage']->id,
            'rule_set_id' => $setup['ruleSet']->id,
            'home_team_competition_id' => $teamC->id,
            'away_team_competition_id' => $teamA->id,
            'status' => 'live',
            'home_score' => 2,
            'away_score' => 0,
            'is_result_confirmed' => false,
        ]);
        MatchSet::create([
            'match_id' => $liveMatch->id,
            'set_number' => 1,
            'home_points' => 25,
            'away_points' => 10,
            'status' => 'finished',
        ]);

        // Knockout match must be excluded from league standings
        $knockoutStage = CompetitionStage::create([
            'competition_id' => $setup['competition']->id,
            'name' => 'Final',
            'stage_type' => 'knockout',
        ]);
        $this->recordConfirmedVolleyballMatch(
            $setup['competition'],
            $knockoutStage,
            $setup['ruleSet'],
            $teamC,
            $teamA,
            [[25, 15], [25, 15], [25, 15]],
            $actor->id,
        );

        $engine = app(StandingEngine::class);
        $rowsFirst = $engine->calculate($setup['competition']);
        $rowsSecond = $engine->calculate($setup['competition']);
        $this->assertSame(
            $engine->tableRows($setup['competition']),
            $engine->tableRows($setup['competition']),
        );
        $this->assertEquals($rowsFirst->toArray(), $rowsSecond->toArray());

        $this->assertSame([$teamA->id, $teamB->id, $teamC->id], $rowsFirst->pluck('team_competition_id')->all());

        $rowA = $rowsFirst[0];
        $this->assertSame(1, $rowA['played']);
        $this->assertSame(1, $rowA['won']);
        $this->assertSame(0, $rowA['lost']);
        $this->assertSame(3, $rowA['sets_for']);
        $this->assertSame(0, $rowA['sets_against']);
        $this->assertNull($rowA['set_ratio']);
        $this->assertSame('∞', $rowA['set_ratio_display']);
        $this->assertSame(75, $rowA['points_for']);
        $this->assertSame(54, $rowA['points_against']);
        $this->assertSame(round(75 / 54, 3), $rowA['point_ratio']);
        $this->assertSame(3, $rowA['points']);

        $rowB = $rowsFirst[1];
        $this->assertSame(2, $rowB['played']);
        $this->assertSame(1, $rowB['won']);
        $this->assertSame(1, $rowB['lost']);
        $this->assertSame(3, $rowB['sets_for']);
        $this->assertSame(5, $rowB['sets_against']);
        $this->assertSame(0.6, $rowB['set_ratio']);
        $this->assertSame(157, $rowB['points_for']);
        $this->assertSame(178, $rowB['points_against']);
        $this->assertSame(2, $rowB['points']);

        $rowC = $rowsFirst[2];
        $this->assertSame(1, $rowC['played']);
        $this->assertSame(0, $rowC['won']);
        $this->assertSame(1, $rowC['lost']);
        $this->assertSame(2, $rowC['sets_for']);
        $this->assertSame(3, $rowC['sets_against']);
        $this->assertSame(round(2 / 3, 3), $rowC['set_ratio']);
        $this->assertSame(103, $rowC['points_for']);
        $this->assertSame(103, $rowC['points_against']);
        $this->assertSame(1.0, $rowC['point_ratio']);
        $this->assertSame(1, $rowC['points']);
    }

    public function test_volleyball_best_of_three_and_tiebreakers_order_correctly(): void
    {
        $setup = $this->createVolleyballCompetition(
            ['Tim Alpha', 'Tim Beta', 'Tim Gamma', 'Tim Delta'],
            ['best_of' => 3],
        );
        $actor = User::factory()->create();
        [$alpha, $beta, $gamma, $delta] = $setup['teams'];

        // Alpha beats Gamma 2-0 (50-30 -> set ratio INF, point ratio 1.667) -> Alpha 3 pts, Gamma 0 pts
        $this->recordConfirmedVolleyballMatch(
            $setup['competition'],
            $setup['stage'],
            $setup['ruleSet'],
            $alpha,
            $gamma,
            [[25, 15], [25, 15]],
            $actor->id,
        );

        // Beta beats Delta 2-1 -> Beta 2 pts, Delta 1 pt
        $this->recordConfirmedVolleyballMatch(
            $setup['competition'],
            $setup['stage'],
            $setup['ruleSet'],
            $beta,
            $delta,
            [[25, 20], [20, 25], [15, 10]],
            $actor->id,
        );

        // Give Delta a 2-0 win vs Gamma (50-40) -> Delta 4 pts? Wait: test tiebreak with equal points (3 pts)
        // Instead let Beta win 2-0 vs Gamma? Let's verify tie on points (3 vs 3) separated by set_ratio / point_ratio:
        $setupTie = $this->createVolleyballCompetition(
            ['Tim Satu', 'Tim Dua', 'Tim Tiga', 'Tim Empat'],
            ['best_of' => 3],
        );
        [$t1, $t2, $t3, $t4] = $setupTie['teams'];

        // Tim Satu beats Tim Tiga 2-0 (50-40 -> SR INF, PR 1.250) -> 3 pts
        $this->recordConfirmedVolleyballMatch(
            $setupTie['competition'],
            $setupTie['stage'],
            $setupTie['ruleSet'],
            $t1,
            $t3,
            [[25, 20], [25, 20]],
            $actor->id,
        );
        // Tim Dua beats Tim Empat 2-0 (50-30 -> SR INF, PR 1.667) -> 3 pts
        $this->recordConfirmedVolleyballMatch(
            $setupTie['competition'],
            $setupTie['stage'],
            $setupTie['ruleSet'],
            $t2,
            $t4,
            [[25, 15], [25, 15]],
            $actor->id,
        );

        $rows = app(StandingEngine::class)->calculate($setupTie['competition']);

        // Equal points (3), equal wins (1), equal set_ratio (INF) -> higher point_ratio (Tim Dua) ranks 1st
        $this->assertSame([$t2->id, $t1->id, $t3->id, $t4->id], $rows->pluck('team_competition_id')->all());

        // Check Best-of-3 2-1 points in first setup (Beta=2, Delta=1)
        $firstRows = app(StandingEngine::class)->calculate($setup['competition']);
        $this->assertSame(3, $firstRows->firstWhere('team_competition_id', $alpha->id)['points']);
        $this->assertSame(2, $firstRows->firstWhere('team_competition_id', $beta->id)['points']);
        $this->assertSame(1, $firstRows->firstWhere('team_competition_id', $delta->id)['points']);
        $this->assertSame(0, $firstRows->firstWhere('team_competition_id', $gamma->id)['points']);
    }

    public function test_volleyball_result_correction_rebuilds_standings(): void
    {
        $setup = $this->createVolleyballCompetition(['Voli Tuan Rumah', 'Voli Tamu']);
        $actor = User::factory()->create();
        [$home, $away] = $setup['teams'];

        $match = $this->recordConfirmedVolleyballMatch(
            $setup['competition'],
            $setup['stage'],
            $setup['ruleSet'],
            $home,
            $away,
            [[25, 20], [25, 20], [25, 20]],
            $actor->id,
        );

        $before = app(StandingEngine::class)->calculate($setup['competition']);
        $this->assertSame($home->id, $before[0]['team_competition_id']);
        $this->assertSame(3, $before[0]['points']);

        // Correct result to 2-3 win for away team
        app(SportEngine::class)->correctVolleyball($match, [
            ['set_number' => 1, 'home_points' => 25, 'away_points' => 20],
            ['set_number' => 2, 'home_points' => 25, 'away_points' => 20],
            ['set_number' => 3, 'home_points' => 20, 'away_points' => 25],
            ['set_number' => 4, 'home_points' => 20, 'away_points' => 25],
            ['set_number' => 5, 'home_points' => 12, 'away_points' => 15],
        ], $actor->id, 'Koreksi resmi panitia pertandingan');

        $after = app(StandingEngine::class)->calculate($setup['competition']);
        $this->assertSame($away->id, $after[0]['team_competition_id']);
        $this->assertSame(2, $after[0]['points']);
        $this->assertSame(1, $after[1]['points']);
        $this->assertSame(2, $after[1]['sets_for']);
        $this->assertSame(3, $after[1]['sets_against']);
    }

    public function test_public_standings_page_renders_sport_specific_columns_and_hides_drafts(): void
    {
        $actor = User::factory()->create();

        // Published Volleyball Competition
        $volley = $this->createVolleyballCompetition(['Spike Jaya', 'Block Hebat']);
        $this->recordConfirmedVolleyballMatch(
            $volley['competition'],
            $volley['stage'],
            $volley['ruleSet'],
            $volley['teams'][0],
            $volley['teams'][1],
            [[25, 19], [25, 21], [25, 17]],
            $actor->id,
        );

        // Draft Volleyball Competition (must not appear)
        $draftVolley = $this->createVolleyballCompetition(['Tim Rahasia Voli', 'Tim Gelap Voli'], ['best_of' => 5], null, 'draft');
        $this->recordConfirmedVolleyballMatch(
            $draftVolley['competition'],
            $draftVolley['stage'],
            $draftVolley['ruleSet'],
            $draftVolley['teams'][0],
            $draftVolley['teams'][1],
            [[25, 15], [25, 15], [25, 15]],
            $actor->id,
        );

        // Published Football Competition
        $footballEvent = Event::factory()->create(['status' => 'published', 'published_at' => now()]);
        $footballSport = Sport::firstOrCreate(
            ['code' => 'football'],
            ['name' => 'Sepak Bola', 'scoring_model' => 'goal_based', 'is_active' => true],
        );
        $footballComp = Competition::create([
            'event_id' => $footballEvent->id,
            'sport_id' => $footballSport->id,
            'name' => 'Liga Bola Uji',
            'slug' => 'liga-bola-uji',
            'format' => 'league',
            'status' => 'ongoing',
        ]);
        $footballStage = CompetitionStage::create([
            'competition_id' => $footballComp->id,
            'name' => 'Liga',
            'stage_type' => 'league',
        ]);
        $footballRule = CompetitionRuleSet::create([
            'competition_id' => $footballComp->id,
            'version' => 1,
            'status' => 'active',
        ]);
        $fHome = TeamCompetition::create([
            'competition_id' => $footballComp->id,
            'team_id' => Team::factory()->create(['name' => 'Garuda Bola'])->id,
            'status' => 'active',
        ]);
        $fAway = TeamCompetition::create([
            'competition_id' => $footballComp->id,
            'team_id' => Team::factory()->create(['name' => 'Elang Bola'])->id,
            'status' => 'active',
        ]);
        MatchGame::create([
            'competition_id' => $footballComp->id,
            'stage_id' => $footballStage->id,
            'rule_set_id' => $footballRule->id,
            'home_team_competition_id' => $fHome->id,
            'away_team_competition_id' => $fAway->id,
            'status' => 'finished',
            'home_score' => 2,
            'away_score' => 0,
            'is_result_confirmed' => true,
            'result_confirmed_at' => now(),
        ]);

        $this->get(route('public.klasemen', ['event' => $volley['competition']->event_id]))
            ->assertOk()
            ->assertSee('Spike Jaya')
            ->assertSee('Block Hebat')
            ->assertDontSee('Garuda Bola')
            ->assertSee('>SF<', false)
            ->assertSee('>SA<', false)
            ->assertSee('>SR<', false)
            ->assertSee('>PF<', false)
            ->assertSee('>PA<', false)
            ->assertSee('>PR<', false)
            ->assertSee('∞')
            ->assertDontSee('Tim Rahasia Voli')
            ->assertDontSee('>M<', false);

        $this->get(route('public.klasemen', ['event' => $footballEvent]))
            ->assertOk()
            ->assertSee('Garuda Bola')
            ->assertSee('Elang Bola')
            ->assertDontSee('Spike Jaya')
            ->assertSee('>GF<', false)
            ->assertSee('>GA<', false)
            ->assertSee('>GD<', false)
            ->assertDontSee('Tim Rahasia Voli')
            ->assertDontSee('>M<', false);
    }
}
