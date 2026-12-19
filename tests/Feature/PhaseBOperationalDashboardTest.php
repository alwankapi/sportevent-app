<?php

namespace Tests\Feature;

use App\Livewire\Admin\EventSwitcher;
use App\Models\Competition;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\MatchGame;
use App\Models\MatchUserAssignment;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\TeamRegistrationSubmission;
use App\Models\User;
use App\Support\AdminEventContext;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PhaseBOperationalDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function createSuperAdmin(): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        return $user;
    }

    /**
     * @return array{event: Event, competition: Competition, match: MatchGame}
     */
    private function createEventWithMatch(string $eventName, string $teamHomeName, string $teamAwayName, string $matchStatus = 'live'): array
    {
        $sport = Sport::factory()->create(['name' => 'Futsal']);
        $event = Event::factory()->create([
            'name' => $eventName,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $competition = Competition::factory()->create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Kompetisi '.$eventName,
            'slug' => 'komp-'.uniqid(),
            'status' => 'ongoing',
        ]);
        $stage = CompetitionStage::create([
            'competition_id' => $competition->id,
            'name' => 'Penyisihan',
            'stage_type' => 'group',
        ]);
        $rule = CompetitionRuleSet::create([
            'competition_id' => $competition->id,
            'version' => 1,
            'status' => 'active',
        ]);
        $home = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create(['name' => $teamHomeName])->id,
            'status' => 'active',
        ]);
        $away = TeamCompetition::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create(['name' => $teamAwayName])->id,
            'status' => 'active',
        ]);
        $match = MatchGame::create([
            'competition_id' => $competition->id,
            'stage_id' => $stage->id,
            'rule_set_id' => $rule->id,
            'home_team_competition_id' => $home->id,
            'away_team_competition_id' => $away->id,
            'starts_at' => now()->addHour(),
            'status' => $matchStatus,
            'home_score' => 2,
            'away_score' => 1,
            'is_result_confirmed' => false,
        ]);

        return compact('event', 'competition', 'match');
    }

    public function test_dashboard_kpi_cards_link_to_accessible_pages(): void
    {
        $response = $this->actingAs($this->createSuperAdmin())
            ->get(route('internal.dashboard'))
            ->assertOk();

        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $links = (new \DOMXPath($document))->query('//section[@aria-label="Metrik operasional"]/a');
        $destinations = [
            'Pendaftaran menunggu' => route('internal.registration-submissions.index'),
            'Pertandingan live' => route('internal.operator.home'),
            'Event dipublikasikan' => route('internal.masters.index', 'events'),
            'Total kompetisi' => route('internal.competitions.index'),
        ];

        $this->assertCount(4, $links);

        foreach ($links as $link) {
            $label = trim($link->getElementsByTagName('p')->item(0)->textContent);
            $this->assertArrayHasKey($label, $destinations);
            $this->assertSame($destinations[$label], $link->getAttribute('href'));
            $this->get($link->getAttribute('href'))->assertOk();
        }
    }

    public function test_operational_dashboard_displays_real_metrics_and_scoping_via_event_switcher(): void
    {
        $admin = $this->createSuperAdmin();
        $first = $this->createEventWithMatch('Piala Satu', 'Garuda A', 'Elang B', 'live');
        $second = $this->createEventWithMatch('Piala Dua', 'Harimau C', 'Singa D', 'scheduled');

        TeamRegistrationSubmission::create([
            'competition_id' => $first['competition']->id,
            'team_name' => 'Tim Pending Satu',
            'contact_name' => 'Budi',
            'contact_phone' => '081234567890',
            'privacy_notice_version' => 'privacy-2026-11',
            'privacy_accepted_at' => now(),
            'status' => 'pending',
            'submitted_at' => now(),
            'idempotency_key' => 'key-1',
            'request_hash' => hash('sha256', 'key-1'),
        ]);
        TeamRegistrationSubmission::create([
            'competition_id' => $second['competition']->id,
            'team_name' => 'Tim Pending Dua',
            'contact_name' => 'Ani',
            'contact_phone' => '081234567891',
            'privacy_notice_version' => 'privacy-2026-11',
            'privacy_accepted_at' => now(),
            'status' => 'pending',
            'submitted_at' => now(),
            'idempotency_key' => 'key-2',
            'request_hash' => hash('sha256', 'key-2'),
        ]);

        $this->actingAs($admin)
            ->get(route('internal.dashboard'))
            ->assertOk()
            ->assertDontSee('Holding dashboard')
            ->assertSee('Tim Pending Satu')
            ->assertSee('Tim Pending Dua')
            ->assertSee('Garuda A')
            ->assertSee('Harimau C')
            ->assertSeeLivewire(EventSwitcher::class);

        Livewire::actingAs($admin)
            ->test(EventSwitcher::class)
            ->set('selectedEventId', (string) $first['event']->id);

        $this->assertSame($first['event']->id, session(AdminEventContext::SESSION_KEY));

        $this->actingAs($admin)
            ->get(route('internal.dashboard'))
            ->assertOk()
            ->assertSee('Tim Pending Satu')
            ->assertDontSee('Tim Pending Dua')
            ->assertSee('Garuda A')
            ->assertDontSee('Harimau C');

        $this->actingAs($admin)
            ->get(route('internal.competitions.index'))
            ->assertOk()
            ->assertSee($first['competition']->name)
            ->assertDontSee($second['competition']->name);

        Livewire::actingAs($admin)
            ->test(EventSwitcher::class)
            ->set('selectedEventId', '');

        $this->assertNull(session(AdminEventContext::SESSION_KEY));
    }

    public function test_event_switcher_blocks_unassigned_event_for_event_admin(): void
    {
        $assignedEvent = Event::factory()->create(['name' => 'Event Resmi Admin']);
        $otherEvent = Event::factory()->create(['name' => 'Event Orang Lain']);

        $eventAdmin = User::factory()->create(['status' => 'active']);
        EventUserAssignment::create([
            'user_id' => $eventAdmin->id,
            'event_id' => $assignedEvent->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
        ]);

        Livewire::actingAs($eventAdmin)
            ->test(EventSwitcher::class)
            ->assertSee('Event Resmi Admin')
            ->assertDontSee('Event Orang Lain')
            ->set('selectedEventId', (string) $otherEvent->id)
            ->assertForbidden();

        // Stale session event ID from revoked assignment must be cleared automatically
        $this->actingAs($eventAdmin)
            ->withSession([AdminEventContext::SESSION_KEY => $otherEvent->id]);
        $this->assertNull(AdminEventContext::activeEventId($eventAdmin));
    }

    public function test_match_operator_logs_in_to_operator_home_and_sees_only_assigned_matches(): void
    {
        $first = $this->createEventWithMatch('Piala Operator', 'Rajawali FC', 'Banteng FC', 'live');
        $second = $this->createEventWithMatch('Piala Lain', 'Kijang FC', 'Rusa FC', 'scheduled');

        $operator = User::factory()->create([
            'email' => 'operator@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $operatorRole = Role::where('code', 'match_operator')->firstOrFail();

        $assignment = MatchUserAssignment::create([
            'match_id' => $first['match']->id,
            'user_id' => $operator->id,
            'role_id' => $operatorRole->id,
            'status' => 'active',
        ]);

        $loginResponse = $this->post('/login', [
            'email' => 'operator@example.com',
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect(route('internal.operator.home'));

        $this->get(route('internal.operator.home'))
            ->assertOk()
            ->assertSee('aria-label="Pengelola"', false)
            ->assertSee('Rajawali FC')
            ->assertSee('Banteng FC')
            ->assertDontSee('Kijang FC')
            ->assertSee(route('internal.scores.show', $first['match']), false)
            ->assertSee(route('internal.competitions.matches.lineup', $first['match']), false);

        // Assigned operator can open score console and lineup
        $this->get(route('internal.scores.show', $first['match']))->assertOk();
        $this->get(route('internal.competitions.matches.lineup', $first['match']))->assertOk();

        // Unassigned match remains forbidden
        $this->get(route('internal.scores.show', $second['match']))->assertForbidden();
        $this->get('/admin')->assertForbidden();

        $first['match']->update(['status' => 'finished']);
        $second['match']->update(['status' => 'cancelled']);
        $this->get(route('internal.operator.home'))
            ->assertOk()
            ->assertSeeText('Tidak ada pertandingan aktif')
            ->assertDontSeeText('Rajawali FC');
        $this->get(route('internal.operator.home', ['tampilan' => 'riwayat']))
            ->assertOk()
            ->assertSeeText('Rajawali FC')
            ->assertSee(route('internal.scores.show', $first['match']), false)
            ->assertDontSeeText('Kijang FC');

        // Revocation immediately blocks operator home
        $assignment->update(['status' => 'revoked']);
        $this->get(route('internal.operator.home'))->assertForbidden();
    }

    public function test_operator_home_groups_matches_by_event_and_competition_beyond_the_first_thirty(): void
    {
        $first = $this->createEventWithMatch('Piala Utara', 'Elang', 'Garuda', 'live');
        $second = $this->createEventWithMatch('Piala Selatan', 'Singa', 'Harimau', 'break');
        $otherCompetition = Competition::factory()->for($first['event'])->create(['name' => 'Junior']);
        MatchGame::factory()->for($otherCompetition)->create(['match_number' => 'JR-01', 'status' => 'postponed']);
        MatchGame::factory()->for($first['competition'])->count(29)->create();

        $this->actingAs($this->createSuperAdmin())
            ->get(route('internal.operator.home'))
            ->assertOk()
            ->assertSeeTextInOrder([
                'Piala Utara', 'Kompetisi Piala Utara', '30 pertandingan', 'Elang',
                'Junior', '1 pertandingan', 'JR-01', 'Piala Selatan', 'Kompetisi Piala Selatan', 'Singa',
            ]);

        $this->withSession([AdminEventContext::SESSION_KEY => $second['event']->id])
            ->get(route('internal.operator.home'))
            ->assertOk()
            ->assertSeeText('Singa')
            ->assertDontSeeText('Kompetisi Piala Utara')
            ->assertDontSeeText('Junior');
    }

    public function test_operator_home_separates_history_by_event_and_returns_reopened_matches_to_active(): void
    {
        $first = $this->createEventWithMatch('Piala Barat', 'Merpati', 'Badak', 'finished');
        $this->createEventWithMatch('Piala Timur', 'Macan', 'Kancil', 'cancelled');
        $active = route('internal.operator.home');
        $history = route('internal.operator.home', ['tampilan' => 'riwayat']);

        $this->actingAs($this->createSuperAdmin())->get($active)
            ->assertOk()
            ->assertSee($history, false)
            ->assertSeeText('Tidak ada pertandingan aktif')
            ->assertDontSeeText('Kompetisi Piala Barat')
            ->assertDontSeeText('Kompetisi Piala Timur');
        $this->get($history)->assertOk()->assertSeeText('Merpati')->assertSeeText('Macan');

        $this->withSession([AdminEventContext::SESSION_KEY => $first['event']->id])
            ->get($history)->assertOk()->assertSeeText('Merpati')->assertDontSeeText('Macan');
        $first['match']->update(['status' => 'live']);
        $this->get($active)->assertOk()->assertSeeText('Merpati');
        $this->get($history)->assertOk()->assertSeeText('Belum ada riwayat pertandingan');
    }

    public function test_operator_home_only_shows_archived_groups_in_history(): void
    {
        $current = $this->createEventWithMatch('Piala Kota', 'Kuda', 'Gajah', 'suspended');
        $old = $this->createEventWithMatch('Piala Lama', 'Banteng', 'Rusa', 'scheduled');
        $old['event']->update(['status' => 'archived']);
        MatchGame::factory()->for($current['competition'])->create([
            'match_number' => 'KOTA-01', 'status' => 'finished', 'starts_at' => now()->subDay(),
        ]);
        $archived = Competition::factory()->for($current['event'])->create(['status' => 'archived', 'name' => 'Junior']);
        MatchGame::factory()->for($archived)->create(['match_number' => 'JR-02']);

        $this->actingAs($this->createSuperAdmin())->get(route('internal.operator.home'))
            ->assertOk()
            ->assertSeeText('Kuda')
            ->assertDontSeeText('KOTA-01')
            ->assertDontSeeText('Banteng')
            ->assertDontSeeText('JR-02');
        $this->get(route('internal.operator.home', ['tampilan' => 'riwayat']))
            ->assertOk()
            ->assertDontSeeText('Kuda')
            ->assertSeeTextInOrder(['Diarsipkan', 'Banteng', 'KOTA-01', 'Junior', 'Diarsipkan', 'JR-02']);
    }

    public function test_user_without_operator_access_is_denied_operator_home(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        $this->actingAs($user)
            ->get(route('internal.operator.home'))
            ->assertForbidden();
    }
}
