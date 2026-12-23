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
use App\Support\SportEngine;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TournamentAutoFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    #[TestWith([32])]
    #[TestWith([64])]
    #[TestWith([128])]
    public function test_direct_knockout_builds_seeded_rounds_and_advances_winners(int $size): void
    {
        [$competition, $admin, [$groupStage], $ruleSet, $venue] = $this->createMultiStageCompetition();
        $groupStage->update(['stage_type' => 'knockout']);
        $teams = $competition->teamCompetitions()->orderBy('id')->get();
        foreach ($teams as $index => $team) {
            $team->update(['seed_number' => $index + 1]);
        }
        for ($seed = 7; $seed <= $size; $seed++) {
            $teams->push($competition->teamCompetitions()->create([
                'team_id' => Team::factory()->create()->id, 'seed_number' => $seed,
            ]));
        }

        $this->actingAs($admin)->post(route('internal.competitions.matches.auto-flow.store', $competition), [
            'starts_at' => '2027-08-01T09:00', 'match_duration_minutes' => 90, 'interval_minutes' => 120,
            'rule_set_id' => $ruleSet->id, 'competition_venue_id' => $venue->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $matches = MatchGame::where('competition_id', $competition->id)->orderBy('id')->get();
        $this->assertCount($size - 1, $matches);
        $first = $matches->where('bracket_round', 1);
        $this->assertCount(intdiv($size, 2), $first);
        $this->assertSame($size.' Besar', $first->first()->round_name);
        $this->assertSame('Final', $matches->last()->round_name);
        $this->assertEqualsCanonicalizing($teams->modelKeys(), $first->pluck('home_team_competition_id')->merge($first->pluck('away_team_competition_id'))->all());
        $this->assertSame($teams->first()->id, $first->first()->home_team_competition_id);
        $this->assertSame($teams->last()->id, $first->first()->away_team_competition_id);
        app(SportEngine::class)->finalize($first->first(), 0, 1, $admin->id);
        $this->assertSame($teams->last()->id, $matches->firstWhere('bracket_round', 2)->refresh()->home_team_competition_id);

        $competition->update(['status' => 'ongoing']);
        $html = $this->get(route('public.bracket', ['event' => $competition->event_id, 'competition' => $competition->id]))
            ->assertOk()->assertSee('onclick="window.print()"', false)->assertSee('Cetak Bracket')->getContent();
        $this->assertStringContainsString('Zona waktu: WIB', $html);
        $this->assertStringContainsString('Dicetak <time data-zone="Asia/Jakarta"', $html);
        $this->assertStringContainsString('1 Agt 2027<br>09.00</time>', $html);
        $this->assertSame($size - 1, substr_count($html, 'class="print-game"'));
        $this->assertSame([32 => 1, 64 => 3, 128 => 5][$size], substr_count($html, 'class="print-tree"'));
    }

    public function test_one_click_auto_flow_progresses_from_group_stage_through_semifinal_to_final_champion(): void
    {
        [$competition, $admin, $stages, $ruleSet, $compVenue] = $this->createMultiStageCompetition();
        [$groupStage, $semiStage, $finalStage] = $stages;

        // 1. One-click creation builds all group matches + Semi Final + Final at once.
        $this->actingAs($admin)
            ->post(route('internal.competitions.matches.auto-flow.store', $competition), [
                'starts_at' => '2027-08-01T09:00',
                'match_duration_minutes' => 90,
                'interval_minutes' => 120,
                'rule_set_id' => $ruleSet->id,
                'competition_venue_id' => $compVenue->id,
                'include_knockout' => '1',
                'qualifiers_per_group' => 2,
                'pairing_mode' => 'cross_group',
            ])
            ->assertRedirect(route('internal.competitions.matches.index', $competition))
            ->assertSessionHasNoErrors();

        $groupMatches = MatchGame::where('stage_id', $groupStage->id)->orderBy('id')->get();
        $semiMatches = MatchGame::where('stage_id', $semiStage->id)->orderBy('bracket_position')->get();
        $finalMatch = MatchGame::where('stage_id', $finalStage->id)->firstOrFail();

        $this->assertCount(6, $groupMatches);
        $this->assertCount(2, $semiMatches);
        $this->assertSame('active', $groupStage->fresh()->status);
        $this->assertSame('pending', $semiStage->fresh()->status);
        $this->assertSame('pending', $finalStage->fresh()->status);
        $this->assertNull($semiMatches[0]->home_team_competition_id);
        $this->assertSame($semiMatches[0]->id, $finalMatch->source_home_match_id);
        $this->assertSame($semiMatches[1]->id, $finalMatch->source_away_match_id);

        // Duplicate auto-flow creation is rejected (one-time only).
        $this->actingAs($admin)
            ->post(route('internal.competitions.matches.auto-flow.store', $competition), [
                'starts_at' => '2027-08-01T09:00',
                'match_duration_minutes' => 90,
                'interval_minutes' => 120,
                'rule_set_id' => $ruleSet->id,
                'include_knockout' => '1',
                'qualifiers_per_group' => 2,
                'pairing_mode' => 'cross_group',
            ])
            ->assertSessionHasErrors('flow');

        // Bracket view already shows slot labels before group matches finish.
        $this->actingAs($admin)
            ->get(route('internal.competitions.matches.index', [$competition, 'tampilan' => 'bracket']))
            ->assertOk()
            ->assertSee('Juara Grup A')
            ->assertSee('Peringkat 2 Grup B');

        // 2. Finalize all 6 group matches (home team wins each -> deterministic standings).
        $sportEngine = app(SportEngine::class);
        foreach ($groupMatches as $idx => $match) {
            $sportEngine->finalize($match, $idx % 2 === 0 ? 2 : 1, 0, $admin->id);
        }

        $this->assertSame('completed', $groupStage->fresh()->status);
        $this->assertSame('active', $semiStage->fresh()->status);
        $this->assertSame('pending', $finalStage->fresh()->status);

        $semiMatches = MatchGame::where('stage_id', $semiStage->id)->orderBy('bracket_position')->get();
        $this->assertNotNull($semiMatches[0]->home_team_competition_id);
        $this->assertNotNull($semiMatches[0]->away_team_competition_id);
        $this->assertNotNull($semiMatches[1]->home_team_competition_id);
        $this->assertNotNull($semiMatches[1]->away_team_competition_id);

        // UI marks completed group stage with strikethrough and Selesai.
        $this->actingAs($admin)
            ->get(route('internal.competitions.matches.index', $competition))
            ->assertOk()
            ->assertSee('line-through')
            ->assertSee('Selesai');

        // 3. Finalize both Semi Final matches -> automatically populates Final & activates Final stage.
        $sportEngine->finalize($semiMatches[0], 3, 1, $admin->id);
        $sportEngine->finalize($semiMatches[1], 2, 0, $admin->id);

        $this->assertSame('completed', $semiStage->fresh()->status);
        $this->assertSame('active', $finalStage->fresh()->status);

        $finalMatch->refresh();
        $this->assertSame($semiMatches[0]->home_team_competition_id, $finalMatch->home_team_competition_id);
        $this->assertSame($semiMatches[1]->home_team_competition_id, $finalMatch->away_team_competition_id);

        // 4. Finalize Final match -> completes Final stage & crowns champion automatically.
        $sportEngine->finalize($finalMatch, 2, 1, $admin->id);

        $this->assertSame('completed', $finalStage->fresh()->status);
        $championName = $finalMatch->fresh()->homeTeam->team->name;

        $this->actingAs($admin)
            ->get(route('internal.competitions.matches.index', [$competition, 'tampilan' => 'bracket']))
            ->assertOk()
            ->assertSee($championName)
            ->assertSee('Juara');
    }

    public function test_auto_flow_populates_third_place_match_with_semifinal_losers(): void
    {
        [$competition, $admin, $stages, $ruleSet, $compVenue] = $this->createMultiStageCompetition();
        [$groupStage, $semiStage, $finalStage] = $stages;
        $finalStage->update(['sort_order' => 4]);

        $placementStage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Perebutan Juara 3',
            'stage_type' => 'placement',
            'sort_order' => 3,
        ]);

        $this->actingAs($admin)
            ->post(route('internal.competitions.matches.auto-flow.store', $competition), [
                'starts_at' => '2027-08-01T09:00',
                'match_duration_minutes' => 90,
                'interval_minutes' => 120,
                'rule_set_id' => $ruleSet->id,
                'competition_venue_id' => $compVenue->id,
                'include_knockout' => '1',
                'qualifiers_per_group' => 2,
                'pairing_mode' => 'cross_group',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $thirdPlaceMatch = MatchGame::where('stage_id', $placementStage->id)->firstOrFail();
        $sportEngine = app(SportEngine::class);

        foreach (MatchGame::where('stage_id', $groupStage->id)->orderBy('id')->get() as $idx => $match) {
            $sportEngine->finalize($match, $idx % 2 === 0 ? 2 : 1, 0, $admin->id);
        }

        $semiMatches = MatchGame::where('stage_id', $semiStage->id)->orderBy('bracket_position')->get();
        $sportEngine->finalize($semiMatches[0], 3, 1, $admin->id);
        $sportEngine->finalize($semiMatches[1], 2, 0, $admin->id);

        $thirdPlaceMatch->refresh();
        $this->assertSame('active', $placementStage->fresh()->status);
        $this->assertSame($semiMatches[0]->away_team_competition_id, $thirdPlaceMatch->home_team_competition_id);
        $this->assertSame($semiMatches[1]->away_team_competition_id, $thirdPlaceMatch->away_team_competition_id);
    }

    public function test_legacy_knockout_stage_with_embedded_final_marks_semifinal_completed_and_final_active(): void
    {
        [$competition, $admin, $stages, $ruleSet] = $this->createMultiStageCompetition();
        [$groupStage, $semiStage, $finalStage] = $stages;
        $teams = TeamCompetition::where('competition_id', $competition->id)->orderBy('id')->get();

        // Simulate legacy bracket where both Semi Final and Final live on $semiStage while $finalStage has 0 matches.
        $sf1 = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $semiStage->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $teams[0]->id,
            'away_team_competition_id' => $teams[3]->id,
            'round_name' => 'Semi Final',
            'match_number' => 'R2-M1',
            'bracket_round' => 1,
            'bracket_position' => 1,
            'home_score' => 2,
            'away_score' => 0,
            'winner_team_competition_id' => $teams[0]->id,
            'status' => 'finished',
            'is_result_confirmed' => true,
        ]);
        $sf2 = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $semiStage->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $teams[1]->id,
            'away_team_competition_id' => $teams[4]->id,
            'round_name' => 'Semi Final',
            'match_number' => 'R2-M2',
            'bracket_round' => 1,
            'bracket_position' => 2,
            'home_score' => 1,
            'away_score' => 0,
            'winner_team_competition_id' => $teams[1]->id,
            'status' => 'finished',
            'is_result_confirmed' => true,
        ]);
        MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $semiStage->id,
            'rule_set_id' => $ruleSet->id,
            'source_home_match_id' => $sf1->id,
            'source_away_match_id' => $sf2->id,
            'home_team_competition_id' => $teams[0]->id,
            'away_team_competition_id' => $teams[1]->id,
            'round_name' => 'Final',
            'match_number' => 'R1-M1',
            'bracket_round' => 2,
            'bracket_position' => 1,
            'status' => 'scheduled',
            'is_result_confirmed' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('internal.competitions.matches.index', $competition));
        $response->assertOk();

        $timeline = $response->viewData('stageTimeline');
        $byStage = collect($timeline)->keyBy(fn (array $item): int => $item['stage']->id);

        $this->assertSame('completed', $byStage[$semiStage->id]['state']);
        $this->assertSame(2, $byStage[$semiStage->id]['total_matches']);
        $this->assertSame(2, $byStage[$semiStage->id]['confirmed_matches']);

        $this->assertSame('active', $byStage[$finalStage->id]['state']);
        $this->assertSame(1, $byStage[$finalStage->id]['total_matches']);
        $this->assertSame(0, $byStage[$finalStage->id]['confirmed_matches']);
    }

    public function test_one_click_third_place_creation_for_existing_bracket_populates_semifinal_losers(): void
    {
        [$competition, $admin, $stages, $ruleSet] = $this->createMultiStageCompetition();
        [$groupStage, $semiStage, $finalStage] = $stages;
        $finalStage->update(['sort_order' => 4]);

        $placementStage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Perebutan Juara 3',
            'stage_type' => 'placement',
            'sort_order' => 3,
        ]);

        $teams = TeamCompetition::where('competition_id', $competition->id)->orderBy('id')->get();
        $sf1 = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $semiStage->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $teams[0]->id,
            'away_team_competition_id' => $teams[3]->id,
            'round_name' => 'Semi Final',
            'match_number' => 'R2-M1',
            'bracket_round' => 1,
            'bracket_position' => 1,
            'home_score' => 2,
            'away_score' => 0,
            'winner_team_competition_id' => $teams[0]->id,
            'status' => 'finished',
            'is_result_confirmed' => true,
        ]);
        $sf2 = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $semiStage->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $teams[1]->id,
            'away_team_competition_id' => $teams[4]->id,
            'round_name' => 'Semi Final',
            'match_number' => 'R2-M2',
            'bracket_round' => 1,
            'bracket_position' => 2,
            'home_score' => 1,
            'away_score' => 0,
            'winner_team_competition_id' => $teams[1]->id,
            'status' => 'finished',
            'is_result_confirmed' => true,
        ]);
        MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $semiStage->id,
            'rule_set_id' => $ruleSet->id,
            'source_home_match_id' => $sf1->id,
            'source_away_match_id' => $sf2->id,
            'home_team_competition_id' => $teams[0]->id,
            'away_team_competition_id' => $teams[1]->id,
            'round_name' => 'Final',
            'match_number' => 'R1-M1',
            'bracket_round' => 2,
            'bracket_position' => 1,
            'status' => 'scheduled',
            'is_result_confirmed' => false,
        ]);

        // Prompt appears on Jadwal & Bracket page.
        $this->actingAs($admin)
            ->get(route('internal.competitions.matches.index', $competition))
            ->assertOk()
            ->assertSee('Buat laga Perebutan Juara 3');

        // One click creates the 3RD match with the exact two Semi Final losers and activates placement stage.
        $this->actingAs($admin)
            ->post(route('internal.competitions.matches.third-place.store', $competition))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $thirdPlace = MatchGame::where('stage_id', $placementStage->id)->firstOrFail();
        $this->assertSame('3RD', $thirdPlace->match_number);
        $this->assertSame($teams[3]->id, $thirdPlace->home_team_competition_id);
        $this->assertSame($teams[4]->id, $thirdPlace->away_team_competition_id);
        $this->assertSame('active', $placementStage->fresh()->status);

        // Prompt disappears and duplicate creation is rejected.
        $this->actingAs($admin)
            ->get(route('internal.competitions.matches.index', $competition))
            ->assertOk()
            ->assertDontSee('Buat laga Perebutan Juara 3');

        $this->actingAs($admin)
            ->post(route('internal.competitions.matches.third-place.store', $competition))
            ->assertSessionHasErrors('placement');

        // Third-place match appears on both admin bracket and public /bracket page.
        $this->get(route('public.bracket'))
            ->assertOk()
            ->assertSee('Perebutan Juara 3')
            ->assertSee('3RD')
            ->assertSee($teams[3]->team->name)
            ->assertSee($teams[4]->team->name);

        // Finalizing third-place match shows Juara 3 on public bracket.
        app(SportEngine::class)->finalize($thirdPlace, 2, 1, $admin->id);

        $this->get(route('public.bracket'))
            ->assertOk()
            ->assertSee('Juara 3')
            ->assertSee($teams[3]->team->name);
    }

    public function test_knockout_draw_with_penalty_shootout_advances_winner_and_displays_pk_scores(): void
    {
        [$competition, $admin, $stages, $ruleSet] = $this->createMultiStageCompetition();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        [$groupStage, $semiStage, $finalStage] = $stages;
        $teams = TeamCompetition::where('competition_id', $competition->id)->orderBy('id')->get();

        $sf1 = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $semiStage->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $teams[0]->id,
            'away_team_competition_id' => $teams[3]->id,
            'round_name' => 'Semi Final',
            'match_number' => 'SF-1',
            'bracket_round' => 1,
            'bracket_position' => 1,
            'status' => 'live',
        ]);
        $sf2 = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $semiStage->id,
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $teams[1]->id,
            'away_team_competition_id' => $teams[4]->id,
            'round_name' => 'Semi Final',
            'match_number' => 'SF-2',
            'bracket_round' => 1,
            'bracket_position' => 2,
            'status' => 'live',
        ]);
        $finalMatch = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $finalStage->id,
            'rule_set_id' => $ruleSet->id,
            'source_home_match_id' => $sf1->id,
            'source_away_match_id' => $sf2->id,
            'round_name' => 'Final',
            'match_number' => 'FINAL',
            'bracket_round' => 2,
            'bracket_position' => 1,
            'status' => 'scheduled',
        ]);

        // Knockout draw without PK is rejected.
        $this->actingAs($admin)
            ->post(route('internal.scores.finalize', $sf1), [
                'home_score' => 1,
                'away_score' => 1,
            ])
            ->assertSessionHasErrors('penalty');

        // Knockout draw with equal PK is rejected.
        $this->actingAs($admin)
            ->post(route('internal.scores.finalize', $sf1), [
                'home_score' => 1,
                'away_score' => 1,
                'home_penalty_score' => 4,
                'away_penalty_score' => 4,
            ])
            ->assertSessionHasErrors('penalty');

        // Non-draw with PK is rejected.
        $this->actingAs($admin)
            ->post(route('internal.scores.finalize', $sf1), [
                'home_score' => 2,
                'away_score' => 1,
                'home_penalty_score' => 5,
                'away_penalty_score' => 4,
            ])
            ->assertSessionHasErrors('penalty');

        // Valid draw + PK finalizes match, sets winner, and advances to Final.
        $this->actingAs($admin)
            ->post(route('internal.scores.finalize', $sf1), [
                'home_score' => 1,
                'away_score' => 1,
                'home_penalty_score' => 5,
                'away_penalty_score' => 4,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $sf1->refresh();
        $finalMatch->refresh();
        $this->assertSame(5, $sf1->home_penalty_score);
        $this->assertSame(4, $sf1->away_penalty_score);
        $this->assertSame($teams[0]->id, $sf1->winner_team_competition_id);
        $this->assertSame($teams[0]->id, $finalMatch->home_team_competition_id);

        // Public bracket, admin bracket, admin schedule, and match detail display PK below main score.
        $this->get(route('public.bracket'))
            ->assertOk()
            ->assertSee('PK 5')
            ->assertSee('PK 4')
            ->assertSee('Adu penalti (PK) 5 – 4');

        $this->get(route('public.matches.show', $sf1))
            ->assertOk()
            ->assertSee('Adu penalti (PK)')
            ->assertSee('5 – 4');

        $this->actingAs($admin)
            ->get(route('internal.competitions.matches.index', $competition))
            ->assertOk()
            ->assertSee('PK 5 – 4');

        // Correcting PK flips winner and rebuilds Final automatically.
        app(SportEngine::class)->correct($sf1, 1, 1, $admin->id, 'Koreksi hasil adu penalti resmi', 4, 5);
        $this->assertSame($teams[3]->id, $sf1->fresh()->winner_team_competition_id);
        $this->assertSame($teams[3]->id, $finalMatch->fresh()->home_team_competition_id);
    }

    /**
     * @return array{Competition, User, array<int, CompetitionStage>, CompetitionRuleSet, CompetitionVenue}
     */
    private function createMultiStageCompetition(): array
    {
        $event = Event::factory()->create(['status' => 'published', 'timezone' => 'Asia/Jakarta']);
        $sport = Sport::firstOrCreate(
            ['code' => 'football'],
            ['name' => 'Sepak Bola', 'scoring_model' => 'goal_based', 'is_active' => true],
        );
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Piala Otomatis',
            'slug' => 'piala-otomatis',
            'status' => 'ready',
        ]);

        $ruleSet = CompetitionRuleSet::create([
            'competition_id' => $competition->id,
            'version' => 1,
            'status' => 'active',
            'points_for_win' => 3,
            'points_for_draw' => 1,
            'points_for_loss' => 0,
            'sport_config' => ['periods' => 2, 'period_minutes' => 45],
        ]);
        $competition->forceFill(['active_rule_set_id' => $ruleSet->id])->save();

        $venue = Venue::create(['event_id' => $event->id, 'name' => 'Stadion Utama', 'status' => 'active']);
        $compVenue = CompetitionVenue::create(['competition_id' => $competition->id, 'venue_id' => $venue->id, 'is_primary' => true]);

        $groupStage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Babak Penyisihan',
            'stage_type' => 'group',
            'sort_order' => 1,
        ]);
        $semiStage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Semi Final',
            'stage_type' => 'knockout',
            'sort_order' => 2,
        ]);
        $finalStage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Final',
            'stage_type' => 'final',
            'sort_order' => 3,
        ]);

        foreach (['A', 'B'] as $gIdx => $letter) {
            $group = CompetitionGroup::create([
                'competition_id' => $competition->id,
                'stage_id' => $groupStage->id,
                'name' => 'Grup '.$letter,
                'sort_order' => $gIdx + 1,
            ]);

            foreach ([1, 2, 3] as $seed) {
                $tc = TeamCompetition::create([
                    'competition_id' => $competition->id,
                    'team_id' => Team::factory()->create(['name' => 'Tim '.$letter.$seed])->id,
                    'status' => 'active',
                    'seed_number' => $seed,
                ]);
                GroupTeam::create([
                    'competition_id' => $competition->id,
                    'competition_group_id' => $group->id,
                    'team_competition_id' => $tc->id,
                    'seed_number' => $seed,
                ]);
            }
        }

        $admin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'event_id' => $event->id,
            'user_id' => $admin->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
        ]);

        return [$competition, $admin, [$groupStage, $semiStage, $finalStage], $ruleSet, $compVenue];
    }
}
