<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionGroup;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\Event;
use App\Models\GroupTeam;
use App\Models\MatchGame;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_future_published_event_shows_coming_soon_until_local_start_date(): void
    {
        $event = Event::factory()->create([
            'name' => 'Event Segera Dimulai',
            'status' => 'published',
            'published_at' => '2027-01-01 00:00:00',
            'timezone' => 'Asia/Jayapura',
            'starts_on' => '2027-02-02',
            'ends_on' => '2027-02-03',
        ]);

        $this->travelTo(Carbon::parse('2027-02-01 14:59:59', 'UTC'), function () use ($event): void {
            foreach (['public.home', 'public.event'] as $route) {
                $this->get(route($route))
                    ->assertOk()
                    ->assertSee($event->name)
                    ->assertSee('Segera hadir');
            }
        });

        $this->travelTo(Carbon::parse('2027-02-01 15:00:00', 'UTC'), function () use ($event): void {
            foreach (['public.home', 'public.event'] as $route) {
                $this->get(route($route))
                    ->assertOk()
                    ->assertSee($event->name)
                    ->assertDontSee('Segera hadir');
            }
        });

        $this->assertSame('published', $event->fresh()->status);
    }

    public function test_only_events_within_local_date_range_have_clickable_home_cards(): void
    {
        $event = Event::factory()->create([
            'name' => 'Event Dengan Batas Tanggal',
            'status' => 'published',
            'published_at' => '2027-01-01 00:00:00',
            'timezone' => 'Asia/Jayapura',
            'starts_on' => '2027-02-02',
            'ends_on' => '2027-02-03',
        ]);

        foreach ([
            ['2027-02-01 14:59:59', false],
            ['2027-02-01 15:00:00', true],
            ['2027-02-03 14:59:59', true],
            ['2027-02-03 15:00:00', false],
        ] as [$time, $isClickable]) {
            $this->travelTo(Carbon::parse($time, 'UTC'), function () use ($event, $isClickable): void {
                $response = $this->get(route('public.home'));

                $response->assertOk()->assertSee($event->name);
                $this->assertSame(
                    $isClickable ? route('public.event') : null,
                    $response->viewData('featuredEvents')[0]['url'],
                );
                $this->assertMatchesRegularExpression(
                    $isClickable
                        ? '/<a\s+href="[^"]+"[^>]*class="[^"]*card-interactive[^>]*>.*?Event Dengan Batas Tanggal.*?<\/a>/s'
                        : '/<article\s+class="[^"]*"\s*>.*?Event Dengan Batas Tanggal.*?<\/article>/s',
                    $response->getContent(),
                );
            });
        }
    }

    public function test_future_draft_and_archived_events_stay_hidden_from_public_pages(): void
    {
        $this->travelTo(Carbon::parse('2027-02-01 00:00:00', 'UTC'), function (): void {
            foreach (['draft', 'archived'] as $status) {
                Event::factory()->create([
                    'name' => 'Event Tersembunyi '.$status,
                    'status' => $status,
                    'starts_on' => '2027-02-02',
                    'ends_on' => '2027-02-03',
                ]);
            }

            foreach (['public.home', 'public.event'] as $route) {
                $this->get(route($route))
                    ->assertOk()
                    ->assertDontSee('Event Tersembunyi')
                    ->assertDontSee('Segera hadir');
            }
        });
    }

    public function test_home_shows_registration_button_when_competitions_open(): void
    {
        $event = Event::factory()->create(['status' => 'published']);
        $sport = Sport::factory()->create();
        $comp = Competition::factory()->create([
            'name' => 'Kompetisi Futsal Putra',
            'slug' => 'futsal-putra',
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'status' => 'registration_open',
            'format' => 'group_stage',
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addWeek(),
        ]);

        $response = $this->get(route('public.home'));
        $response->assertOk();
        $response->assertSee('Daftarkan Tim');
        $response->assertSee($comp->name);
        $response->assertSee(route('public.registrations.create', $comp));
    }

    public function test_home_hides_registration_button_when_no_open_competitions(): void
    {
        $response = $this->get(route('public.home'));
        $response->assertOk();
        $response->assertDontSee('Daftarkan Tim');
    }

    public function test_home_displays_published_events_live_match_upcoming_and_standings_while_hiding_drafts(): void
    {
        $sport = Sport::factory()->create([
            'code' => 'futsal',
            'name' => 'Futsal',
            'scoring_model' => 'goal_based',
        ]);

        $publishedEvent = Event::factory()->create([
            'name' => 'Bananu Cup Publik',
            'status' => 'published',
            'published_at' => now()->subDay(),
            'location' => 'GOR Jakarta',
        ]);
        $draftEvent = Event::factory()->create([
            'name' => 'Event Rahasia Draft',
            'status' => 'draft',
            'published_at' => null,
        ]);

        $pubCompetition = Competition::factory()->create([
            'event_id' => $publishedEvent->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Futsal Publik',
            'slug' => 'liga-futsal-publik',
            'status' => 'ongoing',
        ]);
        $pubStage = CompetitionStage::create([
            'competition_id' => $pubCompetition->id,
            'name' => 'Grup',
            'stage_type' => 'group',
        ]);
        $pubGroup = CompetitionGroup::create([
            'competition_id' => $pubCompetition->id,
            'stage_id' => $pubStage->id,
            'name' => 'Grup A',
        ]);
        $pubRuleSet = CompetitionRuleSet::create([
            'competition_id' => $pubCompetition->id,
            'version' => 1,
            'status' => 'active',
        ]);

        $teamAlpha = TeamCompetition::create([
            'competition_id' => $pubCompetition->id,
            'team_id' => Team::factory()->create(['name' => 'Alpha FC', 'short_name' => 'ALP'])->id,
            'status' => 'active',
        ]);
        $teamBeta = TeamCompetition::create([
            'competition_id' => $pubCompetition->id,
            'team_id' => Team::factory()->create(['name' => 'Beta FC', 'short_name' => 'BET'])->id,
            'status' => 'active',
        ]);
        GroupTeam::create([
            'competition_id' => $pubCompetition->id,
            'competition_group_id' => $pubGroup->id,
            'team_competition_id' => $teamAlpha->id,
        ]);
        GroupTeam::create([
            'competition_id' => $pubCompetition->id,
            'competition_group_id' => $pubGroup->id,
            'team_competition_id' => $teamBeta->id,
        ]);

        // Confirmed match for standings
        MatchGame::create([
            'competition_id' => $pubCompetition->id,
            'stage_id' => $pubStage->id,
            'group_id' => $pubGroup->id,
            'rule_set_id' => $pubRuleSet->id,
            'home_team_competition_id' => $teamAlpha->id,
            'away_team_competition_id' => $teamBeta->id,
            'starts_at' => now()->subDay(),
            'status' => 'finished',
            'home_score' => 3,
            'away_score' => 1,
            'is_result_confirmed' => true,
            'result_confirmed_at' => now()->subHours(12),
        ]);

        // Live match
        MatchGame::create([
            'competition_id' => $pubCompetition->id,
            'stage_id' => $pubStage->id,
            'group_id' => $pubGroup->id,
            'rule_set_id' => $pubRuleSet->id,
            'home_team_competition_id' => $teamAlpha->id,
            'away_team_competition_id' => $teamBeta->id,
            'starts_at' => now(),
            'status' => 'live',
            'home_score' => 2,
            'away_score' => 2,
            'is_result_confirmed' => false,
        ]);

        // Upcoming match
        MatchGame::create([
            'competition_id' => $pubCompetition->id,
            'stage_id' => $pubStage->id,
            'group_id' => $pubGroup->id,
            'rule_set_id' => $pubRuleSet->id,
            'home_team_competition_id' => $teamBeta->id,
            'away_team_competition_id' => $teamAlpha->id,
            'starts_at' => now()->addDay(),
            'status' => 'scheduled',
        ]);

        // Draft event live match must never leak
        $draftComp = Competition::factory()->create([
            'event_id' => $draftEvent->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Draft',
            'slug' => 'liga-draft',
            'status' => 'ongoing',
        ]);
        $draftStage = CompetitionStage::create([
            'competition_id' => $draftComp->id,
            'name' => 'Grup Draft',
            'stage_type' => 'group',
        ]);
        $draftRule = CompetitionRuleSet::create([
            'competition_id' => $draftComp->id,
            'version' => 1,
            'status' => 'active',
        ]);
        $draftHome = TeamCompetition::create([
            'competition_id' => $draftComp->id,
            'team_id' => Team::factory()->create(['name' => 'Secret Home FC'])->id,
            'status' => 'active',
        ]);
        $draftAway = TeamCompetition::create([
            'competition_id' => $draftComp->id,
            'team_id' => Team::factory()->create(['name' => 'Secret Away FC'])->id,
            'status' => 'active',
        ]);
        MatchGame::create([
            'competition_id' => $draftComp->id,
            'stage_id' => $draftStage->id,
            'rule_set_id' => $draftRule->id,
            'home_team_competition_id' => $draftHome->id,
            'away_team_competition_id' => $draftAway->id,
            'starts_at' => now()->addHours(2),
            'status' => 'scheduled',
        ]);

        $response = $this->get(route('public.home'));
        $response->assertOk();
        $response->assertSee('Bananu Cup Publik');
        $response->assertSee('Alpha FC');
        $response->assertSee('Beta FC');
        $response->assertSee('LIVE');
        $response->assertDontSee('Event Rahasia Draft');
        $response->assertDontSee('Secret Home FC');
    }

    public function test_about_page_renders_platform_information_without_placeholder(): void
    {
        $response = $this->get(route('public.tentang'));
        $response->assertOk();
        $response->assertSee('BANANUSPORTEVENT');
        $response->assertSee('Multi-Event');
        $response->assertDontSee('Kerangka tampilan Phase 2');
    }

    public function test_admin_can_upload_replace_and_remove_event_poster_and_published_poster_renders_on_home_and_event_page(): void
    {
        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        // Reject invalid non-image poster
        $this->actingAs($admin)
            ->post(route('internal.masters.store', 'events'), [
                'name' => 'Event Invalid Poster',
                'slug' => 'event-invalid-poster',
                'timezone' => 'Asia/Jakarta',
                'starts_on' => '2027-02-01',
                'ends_on' => '2027-02-02',
                'status' => 'published',
                'poster' => UploadedFile::fake()->create('bad.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('poster');

        // Create published event with valid poster
        $posterFile = UploadedFile::fake()->image('poster.jpg', 900, 1200);
        $this->actingAs($admin)
            ->post(route('internal.masters.store', 'events'), [
                'name' => 'Event Poster Resmi',
                'slug' => 'event-poster-resmi',
                'location' => 'Jakarta',
                'timezone' => 'Asia/Jakarta',
                'starts_on' => '2027-03-01',
                'ends_on' => '2027-03-05',
                'status' => 'published',
                'poster' => $posterFile,
            ])
            ->assertRedirect(route('internal.masters.index', 'events'));

        $event = Event::where('slug', 'event-poster-resmi')->firstOrFail();
        $this->assertNotNull($event->poster_path);
        Storage::disk('local')->assertExists($event->poster_path);

        // Public home & event list show poster URL; public poster route serves file
        $posterUrl = route('public.events.poster', $event);
        $this->get(route('public.home'))->assertOk()->assertSee($posterUrl, false);
        $this->get(route('public.event'))->assertOk()->assertSee($posterUrl, false);
        $this->get($posterUrl)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        // Draft event poster must never be exposed publicly
        $draftPoster = UploadedFile::fake()->image('draft.png', 600, 800);
        $this->actingAs($admin)
            ->post(route('internal.masters.store', 'events'), [
                'name' => 'Event Draft Poster',
                'slug' => 'event-draft-poster',
                'timezone' => 'Asia/Jakarta',
                'starts_on' => '2027-04-01',
                'ends_on' => '2027-04-02',
                'status' => 'draft',
                'poster' => $draftPoster,
            ])
            ->assertRedirect(route('internal.masters.index', 'events'));

        $draftEvent = Event::where('slug', 'event-draft-poster')->firstOrFail();
        $this->get(route('public.events.poster', $draftEvent))->assertNotFound();
        $this->actingAs($admin)->get(route('internal.masters.events.poster', $draftEvent))->assertOk();

        // Replacing poster deletes old file
        $oldPath = $event->poster_path;
        $this->actingAs($admin)
            ->put(route('internal.masters.update', ['events', $event->id]), [
                'name' => $event->name,
                'slug' => $event->slug,
                'timezone' => $event->timezone,
                'starts_on' => '2027-03-01',
                'ends_on' => '2027-03-05',
                'status' => 'published',
                'poster' => UploadedFile::fake()->image('poster-v2.webp', 900, 1200),
            ])
            ->assertRedirect(route('internal.masters.index', 'events'));

        $event->refresh();
        $this->assertNotSame($oldPath, $event->poster_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($event->poster_path);

        // Removing poster deletes file and clears poster_path
        $secondPath = $event->poster_path;
        $this->actingAs($admin)
            ->put(route('internal.masters.update', ['events', $event->id]), [
                'name' => $event->name,
                'slug' => $event->slug,
                'timezone' => $event->timezone,
                'starts_on' => '2027-03-01',
                'ends_on' => '2027-03-05',
                'status' => 'published',
                'remove_poster' => '1',
            ])
            ->assertRedirect(route('internal.masters.index', 'events'));

        $this->assertNull($event->fresh()->poster_path);
        Storage::disk('local')->assertMissing($secondPath);
    }
}
