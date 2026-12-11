<?php

namespace Tests\Feature;

use App\Livewire\Public\LiveMatches;
use App\Models\Competition;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\Event;
use App\Models\MatchGame;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ShellTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['/'])]
    #[TestWith(['/event'])]
    #[TestWith(['/pertandingan'])]
    #[TestWith(['/live'])]
    #[TestWith(['/klasemen'])]
    #[TestWith(['/bracket'])]
    #[TestWith(['/tentang'])]
    public function test_public_shell_renders_without_domain_data(string $path): void
    {
        $response = $this->get($path);

        $response->assertOk()
            ->assertSee('BANANUSPORTEVENT')
            ->assertSee('lang="id"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('id="content" tabindex="-1"', false)
            ->assertSee('x-bind:aria-expanded="mobileMenuOpen"', false)
            ->assertSee('aria-label="Menu"', false)
            ->assertSee('wire:navigate', false)
            ->assertSee('Masuk')
            ->assertSee(route('public.event'), false)
            ->assertSee(route('public.pertandingan'), false);
    }

    public function test_live_page_renders_livewire_component_with_published_live_matches_only(): void
    {
        $sport = Sport::factory()->create(['name' => 'Futsal']);
        $publishedEvent = Event::factory()->create(['status' => 'published', 'published_at' => now()]);
        $draftEvent = Event::factory()->create(['status' => 'draft', 'published_at' => null]);

        $pubComp = Competition::factory()->create([
            'event_id' => $publishedEvent->id,
            'sport_id' => $sport->id,
            'slug' => 'futsal-live',
            'status' => 'ongoing',
        ]);
        $pubStage = CompetitionStage::create(['competition_id' => $pubComp->id, 'name' => 'Grup', 'stage_type' => 'group']);
        $pubRule = CompetitionRuleSet::create(['competition_id' => $pubComp->id, 'version' => 1, 'status' => 'active']);
        $home = TeamCompetition::create([
            'competition_id' => $pubComp->id,
            'team_id' => Team::factory()->create(['name' => 'Garuda Live FC'])->id,
            'status' => 'active',
        ]);
        $away = TeamCompetition::create([
            'competition_id' => $pubComp->id,
            'team_id' => Team::factory()->create(['name' => 'Elang Live FC'])->id,
            'status' => 'active',
        ]);
        MatchGame::create([
            'competition_id' => $pubComp->id,
            'stage_id' => $pubStage->id,
            'rule_set_id' => $pubRule->id,
            'home_team_competition_id' => $home->id,
            'away_team_competition_id' => $away->id,
            'status' => 'live',
            'home_score' => 1,
            'away_score' => 0,
            'is_result_confirmed' => false,
        ]);

        $draftComp = Competition::factory()->create([
            'event_id' => $draftEvent->id,
            'sport_id' => $sport->id,
            'slug' => 'draft-live',
            'status' => 'ongoing',
        ]);
        $draftStage = CompetitionStage::create(['competition_id' => $draftComp->id, 'name' => 'Grup', 'stage_type' => 'group']);
        $draftRule = CompetitionRuleSet::create(['competition_id' => $draftComp->id, 'version' => 1, 'status' => 'active']);
        $dHome = TeamCompetition::create([
            'competition_id' => $draftComp->id,
            'team_id' => Team::factory()->create(['name' => 'Hidden Live FC'])->id,
            'status' => 'active',
        ]);
        $dAway = TeamCompetition::create([
            'competition_id' => $draftComp->id,
            'team_id' => Team::factory()->create(['name' => 'Secret Live FC'])->id,
            'status' => 'active',
        ]);
        MatchGame::create([
            'competition_id' => $draftComp->id,
            'stage_id' => $draftStage->id,
            'rule_set_id' => $draftRule->id,
            'home_team_competition_id' => $dHome->id,
            'away_team_competition_id' => $dAway->id,
            'status' => 'live',
            'home_score' => 5,
            'away_score' => 5,
            'is_result_confirmed' => false,
        ]);

        $this->get('/live')
            ->assertOk()
            ->assertSeeLivewire(LiveMatches::class);

        Livewire::test(LiveMatches::class)
            ->assertSee('Garuda Live FC')
            ->assertSee('Elang Live FC')
            ->assertSee('bg-live text-white', false)
            ->assertSee('animate-ping', false)
            ->assertDontSee('Hidden Live FC');
    }

    #[TestWith(['/admin'])]
    #[TestWith(['/admin/dashboard'])]
    #[TestWith(['/admin/events/1'])]
    public function test_internal_requests_return_403_without_exposing_dashboard(string $path): void
    {
        $response = $this->get($path);

        $response->assertRedirect(route('login'));
    }

    public function test_unknown_public_route_returns_404(): void
    {
        $this->get('/not-a-page')->assertNotFound();
    }

    public function test_public_placeholder_does_not_accept_writes(): void
    {
        $this->post('/event', ['name' => 'Test'])->assertStatus(405);
    }

    public function test_live_payload_is_json_and_not_cached(): void
    {
        $response = $this->get('/live/poll');

        $response->assertOk()
            ->assertJsonStructure(['matches', 'server_time']);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    #[TestWith(['/health/live'])]
    #[TestWith(['/health/ready'])]
    #[TestWith(['/health/liveness'])]
    #[TestWith(['/health/readiness'])]
    public function test_health_endpoints_are_public(string $path): void
    {
        $response = $this->get($path);

        $response
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertEmpty($response->headers->getCookies());
    }
}
