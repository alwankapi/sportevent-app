<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\Event;
use App\Models\MatchGame;
use App\Models\MatchSet;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\User;
use App\Support\BracketEngine;
use App\Support\SportEngine;
use App\Support\StandingEngine;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SportEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_volleyball_correction_audits_sets_and_rebuilds_scheduled_bracket(): void
    {
        [$match, $actor] = $this->confirmedVolleyball();
        $confirmedAt = $match->result_confirmed_at->toISOString();
        $previousSets = $match->sets->map(fn ($set) => $set->only([
            'set_number', 'home_points', 'away_points', 'status',
            'winner_team_competition_id', 'started_at', 'ended_at',
        ]))->all();
        $final = $match->replicate();
        $final->forceFill([
            'source_home_match_id' => $match->id,
            'status' => 'scheduled', 'is_result_confirmed' => false,
            'home_score' => null, 'away_score' => null,
            'winner_team_competition_id' => null, 'result_confirmed_at' => null,
        ])->save();
        CompetitionRuleSet::create([
            'competition_id' => $match->competition_id, 'version' => 2,
            'status' => 'active', 'sport_config' => ['best_of' => 3],
        ]);

        $this->actingAs($actor)->post(route('internal.scores.matches.score.correct', $match), [
            'sets' => [
                ...$this->replacementSets(),
                ['set_number' => 4, 'home_points' => null, 'away_points' => null],
                ['set_number' => 5, 'home_points' => null, 'away_points' => null],
            ],
            'reason' => '  Koreksi berdasarkan rekaman resmi  ',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $match->refresh();
        $this->assertSame(0, $match->home_score);
        $this->assertSame(3, $match->away_score);
        $this->assertSame($match->away_team_competition_id, $match->winner_team_competition_id);
        $this->assertSame('finished', $match->status);
        $this->assertTrue($match->is_result_confirmed);
        $this->assertSame($confirmedAt, $match->result_confirmed_at->toISOString());
        $this->assertSame($match->away_team_competition_id, $final->fresh()->home_team_competition_id);
        $this->assertSame([1, 2, 3], $match->sets->pluck('set_number')->all());
        $this->assertSame([20, 20, 20], $match->sets->pluck('home_points')->all());
        $this->assertSame([25, 25, 25], $match->sets->pluck('away_points')->all());
        $this->assertSame(['finished'], $match->sets->pluck('status')->unique()->values()->all());
        $this->assertSame([$match->away_team_competition_id], $match->sets->pluck('winner_team_competition_id')->unique()->values()->all());
        $this->assertDatabaseCount('match_result_revisions', 2);
        $revision = $match->resultRevisions()->orderByDesc('id')->firstOrFail();
        $this->assertSame($actor->id, $revision->corrected_by);
        $this->assertSame('Koreksi berdasarkan rekaman resmi', $revision->reason);
        $this->assertSame(3, $revision->previous_result['home_score']);
        $this->assertSame(1, $revision->previous_result['away_score']);
        $this->assertSame($match->home_team_competition_id, $revision->previous_result['winner_team_competition_id']);
        $this->assertSame($this->sortSetKeys($previousSets), $this->sortSetKeys($revision->previous_result['sets']));
        $this->assertSame(0, $revision->new_result['home_score']);
        $this->assertSame(3, $revision->new_result['away_score']);
        $this->assertSame($match->away_team_competition_id, $revision->new_result['winner_team_competition_id']);
        $this->assertTrue($revision->new_result['is_result_confirmed']);
        $this->assertSame([20, 20, 20], array_column($revision->new_result['sets'], 'home_points'));
        $this->assertSame([25, 25, 25], array_column($revision->new_result['sets'], 'away_points'));
        $this->get(route('internal.scores.show', $match))->assertOk()
            ->assertSee('name="sets[0][set_number]"', false)
            ->assertDontSee('name="home_score"', false)
            ->assertDontSee('name="away_score"', false);
    }

    #[TestWith([[['set_number' => 1, 'home_points' => 25, 'away_points' => 24], ['set_number' => 2, 'home_points' => 25, 'away_points' => 20], ['set_number' => 3, 'home_points' => 25, 'away_points' => 20]], 'result'])]
    #[TestWith([[['set_number' => 2, 'home_points' => 25, 'away_points' => 20], ['set_number' => 1, 'home_points' => 25, 'away_points' => 20], ['set_number' => 3, 'home_points' => 25, 'away_points' => 20]], 'sets'])]
    #[TestWith([[['set_number' => 1, 'home_points' => -1, 'away_points' => 25], ['set_number' => 2, 'home_points' => 20, 'away_points' => 25]], 'sets.0.home_points'])]
    #[TestWith([[['set_number' => 1, 'home_points' => 1.5, 'away_points' => 25], ['set_number' => 2, 'home_points' => 20, 'away_points' => 25]], 'sets.0.home_points'])]
    #[TestWith([[['home_points' => 20, 'away_points' => 25], ['set_number' => 2, 'home_points' => 20, 'away_points' => 25]], 'sets.0.set_number'])]
    #[TestWith([[['set_number' => 1, 'home_points' => 20], ['set_number' => 2, 'home_points' => 20, 'away_points' => 25]], 'sets.0.away_points'])]
    #[TestWith([[['set_number' => 1, 'home_points' => 20, 'away_points' => 25], ['set_number' => 1, 'home_points' => 20, 'away_points' => 25]], 'sets.0.set_number'])]
    #[TestWith([[['set_number' => 1, 'home_points' => 20, 'away_points' => 25], ['set_number' => 2, 'home_points' => 20, 'away_points' => 25]], 'result'])]
    #[TestWith([[['set_number' => 1, 'home_points' => 20, 'away_points' => 25], ['set_number' => 2, 'home_points' => 20, 'away_points' => 25], ['set_number' => 3, 'home_points' => 20, 'away_points' => 25], ['set_number' => 4, 'home_points' => 25, 'away_points' => 20]], 'result'])]
    public function test_invalid_volleyball_correction_leaves_sets_result_and_audit_unchanged(array $sets, string $error): void
    {
        [$match, $actor] = $this->confirmedVolleyball();
        $before = $match->getAttributes();
        $beforeSets = $match->sets->toArray();
        $beforeRevisions = $match->resultRevisions->toArray();

        $this->actingAs($actor)->postJson(route('internal.scores.matches.score.correct', $match), [
            'sets' => $sets, 'reason' => 'Koreksi hasil resmi',
        ])->assertUnprocessable()->assertJsonValidationErrors($error);

        $this->assertSame($before, $match->fresh()->getAttributes());
        $this->assertSame($beforeSets, $match->fresh()->sets->toArray());
        $this->assertSame($beforeRevisions, $match->fresh()->resultRevisions->toArray());
    }

    #[TestWith([''])]
    #[TestWith(['abcd'])]
    #[TestWith(['     '])]
    #[TestWith([2001])]
    public function test_volleyball_correction_requires_valid_reason(string|int $reason): void
    {
        [$match, $actor] = $this->confirmedVolleyball();
        $before = $match->getAttributes();
        $beforeSets = $match->sets->toArray();

        $this->actingAs($actor)->postJson(route('internal.scores.matches.score.correct', $match), [
            'sets' => $this->replacementSets(),
            'reason' => is_int($reason) ? str_repeat('x', $reason) : $reason,
        ])->assertUnprocessable()->assertJsonValidationErrors('reason');

        $this->assertSame($before, $match->fresh()->getAttributes());
        $this->assertSame($beforeSets, $match->fresh()->sets->toArray());
        $this->assertDatabaseCount('match_result_revisions', 1);
    }

    public function test_volleyball_winner_correction_rolls_back_when_downstream_is_live(): void
    {
        [$match, $actor] = $this->confirmedVolleyball();
        $final = $match->replicate();
        $final->forceFill([
            'source_home_match_id' => $match->id,
            'status' => 'live', 'is_result_confirmed' => false,
            'home_score' => null, 'away_score' => null,
            'winner_team_competition_id' => null, 'result_confirmed_at' => null,
        ])->save();
        $before = $match->getAttributes();
        $beforeSets = $match->sets->toArray();
        $beforeFinal = $final->fresh()->getAttributes();
        $beforeRevisions = $match->resultRevisions->toArray();

        $this->actingAs($actor)->postJson(route('internal.scores.matches.score.correct', $match), [
            'sets' => $this->replacementSets(), 'reason' => 'Koreksi hasil resmi',
        ])->assertUnprocessable()->assertJsonValidationErrors('result');

        $this->assertSame($before, $match->fresh()->getAttributes());
        $this->assertSame($beforeSets, $match->fresh()->sets->toArray());
        $this->assertSame($beforeFinal, $final->fresh()->getAttributes());
        $this->assertSame($beforeRevisions, $match->fresh()->resultRevisions->toArray());
    }

    public function test_volleyball_correction_rejects_user_without_correction_permission(): void
    {
        [$match] = $this->confirmedVolleyball();
        $actor = User::factory()->create();
        $actor->roles()->attach(Role::where('code', 'super_admin')->where('scope', 'platform')->firstOrFail());
        $actor->roles->first()->permissions()->detach(
            Permission::where('code', 'matches.result.correct')->firstOrFail()->id,
        );
        $before = $match->getAttributes();
        $beforeSets = $match->sets->toArray();

        $this->actingAs($actor)->postJson(route('internal.scores.matches.score.correct', $match), [
            'sets' => $this->replacementSets(), 'reason' => 'Koreksi hasil resmi',
        ])->assertForbidden();

        $this->assertSame($before, $match->fresh()->getAttributes());
        $this->assertSame($beforeSets, $match->fresh()->sets->toArray());
        $this->assertDatabaseCount('match_result_revisions', 1);
    }

    /**
     * Normalize set snapshots because JSON columns (e.g. MySQL) may reorder object keys.
     *
     * @param  list<array<string, mixed>>  $sets
     * @return list<array<string, mixed>>
     */
    private function sortSetKeys(array $sets): array
    {
        return array_map(function (array $set): array {
            ksort($set);

            return $set;
        }, $sets);
    }

    private function confirmedVolleyball(): array
    {
        $this->seed(RolePermissionSeeder::class);
        $actor = User::factory()->create();
        $actor->roles()->attach(Role::where('code', 'super_admin')->where('scope', 'platform')->firstOrFail());
        [$match] = $this->matchForSport('volleyball');
        foreach ([[25, 20], [20, 25], [25, 20], [25, 20]] as $index => [$home, $away]) {
            $match->sets()->create([
                'set_number' => $index + 1, 'home_points' => $home, 'away_points' => $away,
                'status' => 'finished',
                'winner_team_competition_id' => $home > $away ? $match->home_team_competition_id : $match->away_team_competition_id,
            ]);
        }

        return [app(SportEngine::class)->finalizeVolleyball($match, $actor->id), $actor];
    }

    private function replacementSets(): array
    {
        return array_map(fn (int $number): array => [
            'set_number' => $number, 'home_points' => 20, 'away_points' => 25,
        ], [1, 2, 3]);
    }

    #[TestWith(['volleyball', 3, 0])]
    #[TestWith(['football', -1, 0])]
    public function test_unsafe_aggregate_corrections_leave_result_unchanged(string $sport, int $home, int $away): void
    {
        [$match] = $this->matchForSport($sport);
        $match->update(['is_result_confirmed' => true, 'home_score' => 3, 'away_score' => 1]);
        $actor = User::factory()->create();
        $before = $match->fresh()->getAttributes();
        try {
            app(SportEngine::class)->correct($match, $home, $away, $actor->id, 'Koreksi hasil resmi');
            $this->fail('Unsafe aggregate correction accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('result', $exception->errors());
            $this->assertSame($before, $match->fresh()->getAttributes());
            $this->assertDatabaseCount('match_result_revisions', 0);
        }
    }

    #[TestWith([['best_of' => 7], [1, 2, 3], 'finished'])]
    #[TestWith([['points_per_set' => 0], [1, 2, 3], 'finished'])]
    #[TestWith([['minimum_point_difference' => 0], [1, 2, 3], 'finished'])]
    #[TestWith([[], [1, 3, 4], 'finished'])]
    #[TestWith([[], [1, 2, 3], 'live'])]
    public function test_invalid_volleyball_configuration_or_sequence_is_rejected(array $config, array $numbers, string $status): void
    {
        [$match] = $this->matchForSport('volleyball');
        $match->ruleSet->update(['sport_config' => $config]);
        $actor = User::factory()->create();
        foreach ($numbers as $number) {
            MatchSet::create([
                'match_id' => $match->id, 'set_number' => $number,
                'home_points' => 25, 'away_points' => 20, 'status' => $status,
            ]);
        }
        $this->expectException(ValidationException::class);
        app(SportEngine::class)->finalizeVolleyball($match, $actor->id);
    }

    #[TestWith([5, [[25, 20], [25, 20], [25, 20]], true])]
    #[TestWith([3, [[25, 20], [25, 20]], true])]
    #[TestWith([3, [[25, 20], [20, 25], [15, 13]], true])]
    #[TestWith([5, [[25, 20], [20, 25], [25, 20], [20, 25], [16, 14]], true])]
    #[TestWith([5, [[26, 24], [25, 20], [25, 20]], true])]
    #[TestWith([5, [[1, 0], [1, 0], [1, 0]], false])]
    #[TestWith([5, [[25, 24], [25, 20], [25, 20]], false])]
    #[TestWith([5, [[28, 20], [25, 20], [25, 20]], false])]
    #[TestWith([5, [[25, 20], [25, 20]], false])]
    #[TestWith([5, [[25, 20], [25, 20], [25, 20], [20, 25]], false])]
    #[TestWith([3, [[25, 20], [20, 25], [25, 20]], false])]
    public function test_volleyball_finalization_validates_rules(int $bestOf, array $scores, bool $valid): void
    {
        [$match] = $this->matchForSport('volleyball');
        $match->ruleSet->update(['sport_config' => ['best_of' => $bestOf]]);
        $actor = User::factory()->create();
        foreach ($scores as $index => [$home, $away]) {
            MatchSet::create([
                'match_id' => $match->id, 'set_number' => $index + 1,
                'home_points' => $home, 'away_points' => $away, 'status' => 'finished',
            ]);
        }
        try {
            $result = app(SportEngine::class)->finalizeVolleyball($match, $actor->id);
            $this->assertTrue($valid, 'Invalid sets accepted.');
            $this->assertTrue($result->is_result_confirmed);
        } catch (ValidationException $exception) {
            $this->assertFalse($valid);
            $this->assertArrayHasKey('result', $exception->errors());
            $this->assertFalse($match->fresh()->is_result_confirmed);
            $this->assertDatabaseCount('match_result_revisions', 0);
        }
    }

    #[TestWith(['scheduled', false, true])]
    #[TestWith(['live', false, false])]
    #[TestWith(['finished', true, false])]
    public function test_correction_preserves_started_downstream_matches(string $status, bool $confirmed, bool $allowed): void
    {
        [$match, $home, $away] = $this->matchForSport('football');
        $actor = User::factory()->create();
        $engine = app(SportEngine::class);
        $engine->finalize($match, 2, 0, $actor->id);
        $opponent = TeamCompetition::create([
            'competition_id' => $match->competition_id,
            'team_id' => Team::factory()->create()->id,
            'status' => 'active',
        ]);
        $final = $match->replicate();
        $final->forceFill([
            'source_home_match_id' => $match->id,
            'away_team_competition_id' => $opponent->id,
            'status' => $status, 'is_result_confirmed' => $confirmed,
        ])->save();
        $before = $match->fresh()->getAttributes();
        try {
            $engine->correct($match, 0, 2, $actor->id, 'Koreksi hasil resmi');
            $this->assertTrue($allowed, 'Started bracket participant changed.');
            $this->assertSame($away->id, $final->fresh()->home_team_competition_id);
            $this->assertSame($opponent->id, $final->fresh()->away_team_competition_id);
        } catch (ValidationException $exception) {
            $this->assertFalse($allowed);
            $this->assertArrayHasKey('result', $exception->errors());
            $this->assertSame($before, $match->fresh()->getAttributes());
            $this->assertSame($home->id, $final->fresh()->home_team_competition_id);
            $this->assertDatabaseCount('match_result_revisions', 0);
        }
    }

    #[TestWith([false, 1, 302])]
    #[TestWith([true, 1, 422])]
    #[TestWith([true, 2, 422])]
    public function test_set_updates_respect_result_lock(bool $confirmed, int $setNumber, int $status): void
    {
        $this->seed(RolePermissionSeeder::class);
        $actor = User::factory()->create();
        $actor->roles()->attach(Role::where('code', 'super_admin')->where('scope', 'platform')->firstOrFail());
        [$match] = $this->matchForSport('volleyball');
        $match->update(['is_result_confirmed' => $confirmed]);
        MatchSet::create([
            'match_id' => $match->id,
            'set_number' => 1,
            'home_points' => 25,
            'away_points' => 20,
            'status' => 'finished',
            'winner_team_competition_id' => $match->home_team_competition_id,
        ]);
        $before = $match->fresh()->getAttributes();

        $this->actingAs($actor)->post(route('internal.scores.matches.score.set', $match), [
            'set_number' => $setNumber,
            'home_points' => 30,
            'away_points' => 28,
            'status' => 'finished',
        ])->assertStatus($status);

        $this->assertDatabaseCount('match_sets', 1);
        $this->assertDatabaseHas('match_sets', [
            'match_id' => $match->id,
            'set_number' => 1,
            'home_points' => $confirmed ? 25 : 30,
            'away_points' => $confirmed ? 20 : 28,
        ]);
        $this->assertSame($before, $match->fresh()->getAttributes());
        $this->assertDatabaseCount('match_result_revisions', 0);
        if ($confirmed) {
            $this->get(route('internal.scores.show', $match))->assertOk()->assertDontSee('Simpan set');
        }
    }

    private function matchForSport(string $sportCode): array
    {
        $event = Event::factory()->create(['status' => 'published']);
        $sport = Sport::factory()->create([
            'code' => $sportCode,
            'scoring_model' => $sportCode === 'volleyball' ? 'set_based' : 'goal_based',
        ]);
        $competition = Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Tes '.$sportCode,
            'slug' => 'tes-'.$sportCode,
            'status' => 'ready',
        ]);
        $stage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Tahap Utama',
            'stage_type' => 'league',
        ]);
        $ruleSet = CompetitionRuleSet::create([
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
            'rule_set_id' => $ruleSet->id,
            'home_team_competition_id' => $home->id,
            'away_team_competition_id' => $away->id,
            'starts_at' => '2027-03-01 09:00:00',
            'status' => 'scheduled',
        ]);

        return [$match, $home, $away];
    }

    public function test_football_result_is_finalized_and_locked(): void
    {
        [$match] = $this->matchForSport('football');
        $actor = User::factory()->create();

        $final = app(SportEngine::class)->finalize($match, 3, 1, $actor->id);

        $this->assertTrue($final->is_result_confirmed);
        $this->assertSame('finished', $final->status);
        $this->assertSame(3, $final->home_score);
        $this->assertSame(1, $final->away_score);

        try {
            app(SportEngine::class)->finalize($final, 4, 1, $actor->id);
            $this->fail('Hasil yang sudah dikunci dapat difinalisasi lagi');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('result', $exception->errors());
        }
    }

    public function test_volleyball_result_is_derived_from_finished_sets(): void
    {
        [$match] = $this->matchForSport('volleyball');
        $actor = User::factory()->create();

        foreach ([
            [1, 25, 20], [2, 23, 25], [3, 25, 21], [4, 25, 18],
        ] as [$setNumber, $homePoints, $awayPoints]) {
            MatchSet::create([
                'match_id' => $match->id,
                'set_number' => $setNumber,
                'home_points' => $homePoints,
                'away_points' => $awayPoints,
                'status' => 'finished',
                'winner_team_competition_id' => $homePoints > $awayPoints
                    ? $match->home_team_competition_id
                    : $match->away_team_competition_id,
            ]);
        }

        $final = app(SportEngine::class)->finalizeVolleyball($match, $actor->id);

        $this->assertSame(3, $final->home_score);
        $this->assertSame(1, $final->away_score);
        $this->assertSame($match->home_team_competition_id, $final->winner_team_competition_id);
    }

    public function test_confirmed_result_can_be_corrected_with_revision(): void
    {
        [$match] = $this->matchForSport('futsal');
        $actor = User::factory()->create();
        $engine = app(SportEngine::class);

        $engine->finalize($match, 2, 2, $actor->id);
        $corrected = $engine->correct($match, 3, 2, $actor->id, 'Koreksi berdasarkan rekaman resmi');

        $this->assertSame(3, $corrected->home_score);
        $this->assertSame(2, $corrected->away_score);
        $this->assertDatabaseCount('match_result_revisions', 1);
    }

    public function test_four_team_bracket_advances_winner_to_final(): void
    {
        [$match, $home, $away] = $this->matchForSport('football');
        $competition = $match->competition;
        $stage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Knockout',
            'stage_type' => 'knockout',
        ]);
        CompetitionRuleSet::create([
            'competition_id' => $competition->id,
            'version' => 2,
            'status' => 'active',
            'points_for_win' => 3,
            'points_for_draw' => 1,
            'points_for_loss' => 0,
        ]);

        $teams = [$home, $away];
        for ($index = 0; $index < 2; $index++) {
            $teams[] = TeamCompetition::create([
                'competition_id' => $competition->id,
                'team_id' => Team::factory()->create()->id,
                'status' => 'active',
                'seed_number' => count($teams) + 1,
            ]);
        }

        app(BracketEngine::class)->generate($competition, $stage, array_map(fn (TeamCompetition $team) => $team->id, $teams));

        $semiFinals = MatchGame::where('stage_id', $stage->id)->where('bracket_round', 1)->get();
        $this->assertCount(2, $semiFinals);

        $actor = User::factory()->create();
        $semiFinal = $semiFinals->first();
        app(SportEngine::class)->finalize($semiFinal, 2, 0, $actor->id);

        $semiFinal = $semiFinal->fresh();
        $final = MatchGame::where('stage_id', $stage->id)->where('bracket_round', 2)->firstOrFail();
        $this->assertSame($semiFinal->id, $final->source_home_match_id);
        $this->assertSame($semiFinal->winner_team_competition_id, $final->fresh()->home_team_competition_id);

        $this->assertDatabaseCount('matches', 4);
    }

    public function test_standing_engine_calculates_confirmed_match_result(): void
    {
        [$match, $home, $away] = $this->matchForSport('football');
        $match->update([
            'status' => 'finished',
            'home_score' => 3,
            'away_score' => 1,
            'is_result_confirmed' => true,
            'result_confirmed_at' => now(),
        ]);

        $rows = app(StandingEngine::class)->calculate($match->competition);

        $homeRow = $rows->firstWhere('team_competition_id', $home->id);
        $awayRow = $rows->firstWhere('team_competition_id', $away->id);

        $this->assertSame(1, $homeRow['played']);
        $this->assertSame(1, $homeRow['won']);
        $this->assertSame(3, $homeRow['points']);
        $this->assertSame(2, $homeRow['goal_difference']);
        $this->assertSame(1, $awayRow['played']);
        $this->assertSame(1, $awayRow['lost']);
        $this->assertSame(0, $awayRow['points']);
    }
}
