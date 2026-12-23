<?php

namespace Tests\Feature;

use App\Livewire\Public\LiveMatches;
use App\Models\Competition;
use App\Models\Event;
use App\Models\MatchGame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PublicCompetitionFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_and_live_refresh_keep_the_selected_competition(): void
    {
        $event = Event::factory()->create(['status' => 'published', 'published_at' => now()]);
        $other = Event::factory()->create(['status' => 'published', 'published_at' => now()]);
        $games = collect([$event, $event, $other])->map(function (Event $parent): MatchGame {
            $competition = Competition::factory()->for($parent)->create(['status' => 'ongoing']);

            return MatchGame::factory()->for($competition)->create([
                'status' => 'live', 'bracket_round' => 1, 'bracket_position' => 1,
            ]);
        });
        [$first, $second, $third] = $games;
        $params = ['event' => $event->id, 'competition' => $first->competition_id];
        $team = $first->homeTeam->team->name;
        $sibling = $second->homeTeam->team->name;
        $outside = $third->homeTeam->team->name;

        foreach (['pertandingan', 'live'] as $page) {
            $this->get(route('public.'.$page))->assertOk()->assertSee($team)->assertSee($outside);
            $this->get(route('public.'.$page, ['event' => $event]))
                ->assertOk()->assertSee($team)->assertSee($sibling)->assertDontSee($outside);
        }

        foreach (['klasemen', 'bracket'] as $page) {
            $this->get(route('public.'.$page))->assertOk()->assertSee('Pilih event')->assertDontSee($team);
        }

        $directory = $this->get(route('public.event'))->assertOk();
        foreach (['pertandingan', 'live', 'klasemen', 'bracket'] as $page) {
            $url = route('public.'.$page, $params);
            $directory->assertDontSee($url);
            $this->get($url)->assertOk()->assertSee($team)->assertDontSee($sibling)->assertDontSee($outside)
                ->assertSee(route('public.klasemen', $params))->assertSee(route('public.live', $params));
        }

        $this->getJson(route('public.live.poll', $params))->assertOk()
            ->assertJsonCount(1, 'matches')->assertJsonPath('matches.0.id', $first->id);
        $live = Livewire::test(LiveMatches::class, ['eventId' => $event->id, 'competitionId' => $first->competition_id]);
        $first->update(['home_score' => 3, 'away_score' => 0]);
        $this->get(route('public.pertandingan', $params))->assertOk()->assertSeeText('3 – 0');
        $first->update(['status' => 'finished']);
        $this->get(route('public.pertandingan', $params))->assertOk()->assertSeeText('Skor belum tersedia')->assertDontSeeText('3 – 0');
        $live->call('$refresh')->assertSee('Tidak ada pertandingan live')->assertDontSee($sibling)->assertDontSee($outside);
    }

    public function test_completed_event_remains_selectable_beyond_the_latest_hundred_matches(): void
    {
        $past = Event::factory()->create([
            'status' => 'published', 'published_at' => now()->subYear(),
            'starts_on' => now()->subMonths(3), 'ends_on' => now()->subMonths(2),
        ]);
        $old = Competition::factory()->for($past)->create(['status' => 'completed']);
        $match = MatchGame::factory()->for($old)->create(['starts_at' => now()->subMonths(3)]);
        $recent = Competition::factory()->for(Event::factory()->state(['status' => 'published']))
            ->create(['status' => 'ongoing', 'name' => $old->name]);
        $game = MatchGame::factory()->for($recent)->create(['starts_at' => now()]);
        MatchGame::factory()->count(99)->create($game->only([
            'competition_id', 'stage_id', 'rule_set_id', 'home_team_competition_id', 'away_team_competition_id', 'starts_at',
        ]));

        $this->get(route('public.pertandingan', ['event' => $past]))->assertOk()
            ->assertSee('label="Selesai"', false)->assertSee($match->homeTeam->team->name)
            ->assertDontSee($game->homeTeam->team->name);
    }

    public function test_selection_must_be_public_and_belong_to_the_event(): void
    {
        $event = Event::factory()->create(['status' => 'published', 'published_at' => now()]);
        $only = Competition::factory()->for($event)->create(['status' => 'completed', 'format' => 'league']);
        $params = ['event' => $event, 'competition' => $only];
        $hidden = Competition::factory()->for($event)->create(['status' => 'archived']);
        $unreleased = Competition::factory()->for($event)->create(['status' => 'draft']);
        $draft = Event::factory()->create();
        Competition::factory()->for($draft)->create(['status' => 'ongoing']);
        $this->get(route('public.bracket'))->assertOk()->assertSee(route('public.pertandingan', $params))
            ->assertDontSee('Cetak Bracket')
            ->assertSee('tanpa fase gugur')->assertDontSee($hidden->name)->assertDontSee($draft->name);
        $only->update(['format' => 'knockout']);
        $this->get(route('public.klasemen'))->assertOk()->assertSee('tanpa fase grup atau liga');

        $other = Event::factory()->create(['status' => 'published']);
        Competition::factory()->for($other)->create(['status' => 'ongoing']);
        foreach ([
            ['event' => $draft],
            ['event' => $other, 'competition' => $only],
            ['event' => $event, 'competition' => $hidden],
            ['event' => $event, 'competition' => $unreleased],
            ['event' => [$event->id]],
            ['event' => '1bad'],
        ] as $invalid) {
            $this->get(route('public.pertandingan', $invalid))->assertNotFound();
        }
    }
}
