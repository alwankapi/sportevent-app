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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_a_complete_headline_without_animation_controls(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSeeTextInOrder(['Satu platform', 'semua kompetisi', 'Jelajahi Event'])
            ->assertSee('href="https://www.instagram.com/bananusportevent_org/"', false)
            ->assertSeeText('@bananusportevent_org')
            ->assertDontSeeText(['Jeda animasi', 'Lanjutkan animasi']);
    }

    public function test_public_layout_lists_open_competitions_for_registration(): void
    {
        $event = Event::factory()->create([
            'name' => 'Piala Nusantara',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
        $sport = Sport::factory()->create(['name' => 'Futsal']);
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

        $response = $this->get(route('public.tentang'));
        $response->assertOk();
        $response->assertSee('Daftarkan Tim');
        $response->assertSee($comp->name);
        $response->assertSee($event->name);
        $response->assertSee($sport->name);
        $response->assertSee(route('public.registrations.create', $comp));
        $response->assertDontSee('Lihat semua Event');

        $this->get(route('public.registrations.create', $comp))
            ->assertOk()
            ->assertSee($comp->name)
            ->assertSee($event->name);
    }

    public function test_public_registration_menu_shows_two_competitions_then_event_link(): void
    {
        $event = Event::factory()->create([
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
        $sport = Sport::factory()->create();
        $competitions = [];

        foreach ([1, 2, 3] as $index) {
            $competitions[] = Competition::factory()->create([
                'name' => 'Kompetisi Terbuka '.$index,
                'slug' => 'kompetisi-terbuka-'.$index,
                'event_id' => $event->id,
                'sport_id' => $sport->id,
                'status' => 'registration_open',
                'registration_opens_at' => now()->subDay(),
                'registration_closes_at' => now()->addDays($index),
            ]);
        }

        $response = $this->get(route('public.tentang'));

        $response->assertOk()
            ->assertSee($competitions[0]->name)
            ->assertSee($competitions[1]->name)
            ->assertDontSee($competitions[2]->name)
            ->assertSee('Lihat semua Event')
            ->assertSee('href="'.route('public.event').'"', false);
    }

    public function test_public_layout_shows_empty_state_when_no_competitions_are_open_for_registration(): void
    {
        $response = $this->get(route('public.tentang'));
        $response->assertOk();
        $response->assertSee('Daftarkan Tim');
        $response->assertSee('Belum ada kompetisi dengan pendaftaran dibuka.');
    }

    public function test_event_card_opens_the_registration_form_for_its_single_open_competition(): void
    {
        $event = Event::factory()->create([
            'name' => 'Piala Nusantara',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
        $competition = Competition::factory()->create([
            'name' => 'Kompetisi Futsal Putra',
            'event_id' => $event->id,
            'status' => 'registration_open',
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addWeek(),
        ]);

        $this->get(route('public.event'))
            ->assertOk()
            ->assertSee('href="'.route('public.events.registration', $event).'"', false)
            ->assertSee('Daftarkan Tim');

        $this->get(route('public.events.registration', $event))
            ->assertRedirect(route('public.registrations.create', $competition));
    }

    public function test_event_registration_page_lists_only_open_competitions_from_that_event(): void
    {
        $event = Event::factory()->create([
            'name' => 'Piala Nusantara',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
        $otherEvent = Event::factory()->create([
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
        $sport = Sport::factory()->create();
        $firstCompetition = Competition::factory()->create([
            'name' => 'Kompetisi Futsal Putra',
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'status' => 'registration_open',
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDays(2),
        ]);
        $secondCompetition = Competition::factory()->create([
            'name' => 'Kompetisi Futsal Putri',
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'status' => 'registration_open',
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDays(3),
        ]);
        Competition::factory()->create([
            'name' => 'Kompetisi di Event Lain',
            'event_id' => $otherEvent->id,
            'sport_id' => $sport->id,
            'status' => 'registration_open',
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDays(4),
        ]);

        $this->get(route('public.events.registration', $event))
            ->assertOk()
            ->assertSee($event->name)
            ->assertSee($firstCompetition->name)
            ->assertSee($secondCompetition->name)
            ->assertSee(route('public.registrations.create', $firstCompetition))
            ->assertSee(route('public.registrations.create', $secondCompetition))
            ->assertDontSee('Kompetisi di Event Lain');
    }

    public function test_event_registration_page_shows_empty_state_and_rejects_non_public_events(): void
    {
        $event = Event::factory()->create([
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
        $draftEvent = Event::factory()->create(['status' => 'draft', 'published_at' => null]);

        $this->get(route('public.events.registration', $event))
            ->assertOk()
            ->assertSee('Belum ada pendaftaran yang dibuka');

        $this->get(route('public.events.registration', $draftEvent))
            ->assertNotFound();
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
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee($posterUrl, false)
            ->assertSee('Event Poster Resmi');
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
