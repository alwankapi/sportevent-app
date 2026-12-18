<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\MatchGame;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $this->actingAs($admin);
    }

    public function test_archiving_competition_hides_public_history_and_restore_brings_it_back(): void
    {
        $event = Event::factory()->create(['status' => 'published', 'published_at' => now()]);
        $competition = Competition::factory()->for($event)->create(['status' => 'completed']);
        $match = MatchGame::factory()->for($competition)->create(['status' => 'finished', 'is_result_confirmed' => true]);
        $archive = route('internal.competitions.archive', $competition);
        $this->get(route('internal.competitions.index'))->assertOk()->assertSee($archive);
        $this->post($archive)->assertSessionHasErrors('confirm_archive');
        $this->post($archive, ['confirm_archive' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('archived', $competition->refresh()->status);
        $this->get(route('public.klasemen'))->assertOk()->assertDontSee($competition->name);
        $this->get(route('public.matches.show', $match))->assertNotFound();
        $this->get(route('public.registrations.create', $competition))->assertNotFound();
        $this->put(route('internal.competitions.update', $competition), [
            ...$competition->only('event_id', 'sport_id', 'name', 'format'), 'status' => 'draft',
        ])->assertForbidden();
        $this->delete(route('internal.archives.destroy', ['competitions', $competition]), ['confirm_name' => $competition->name])
            ->assertSessionHasErrors('status');
        $this->assertModelExists($match);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'competitions.delete']);
        $this->post(route('internal.archives.restore', ['competitions', $competition]))->assertSessionHasNoErrors();
        $this->assertSame('completed', $competition->refresh()->status);
        $this->get(route('public.klasemen'))->assertOk()->assertSee($competition->name);
        $this->assertDatabaseHas('activity_logs', ['action' => 'competitions.restore', 'subject_id' => $competition->id]);
    }

    public function test_event_restores_original_status_and_deletion_preserves_audit(): void
    {
        $event = Event::factory()->create(['status' => 'completed', 'poster_path' => 'event-posters/test.jpg']);
        Storage::disk('local')->put($event->poster_path, 'poster');
        $archive = route('internal.masters.archive', ['events', $event]);
        $restore = route('internal.archives.restore', ['events', $event]);
        $delete = route('internal.archives.destroy', ['events', $event]);
        $this->post($restore)->assertSessionHasErrors('status');
        $this->post($archive, ['confirm_archive' => 1])->assertSessionHasNoErrors();
        $this->get(route('internal.masters.index', 'events'))->assertOk()->assertDontSee($event->name);
        $this->get(route('internal.masters.index', ['events', 'archived' => 1]))->assertOk()->assertSee($restore)->assertSee($delete);
        $this->post($restore)->assertSessionHasNoErrors();
        $this->assertSame('completed', $event->refresh()->status);
        $this->post($archive, ['confirm_archive' => 1])->assertSessionHasNoErrors();
        $this->delete($delete, ['confirm_name' => $event->name])->assertSessionHasNoErrors();
        $this->assertModelMissing($event);
        Storage::disk('local')->assertMissing($event->poster_path);
        foreach (['archive', 'restore', 'delete'] as $action) {
            $this->assertDatabaseHas('activity_logs', ['action' => 'events.'.$action, 'subject_id' => $event->id, 'event_id' => null]);
        }
    }

    public function test_event_with_competition_cannot_be_deleted_and_legacy_restore_is_private(): void
    {
        $event = Event::factory()->create(['status' => 'archived', 'published_at' => now()]);
        $competition = Competition::factory()->for($event)->create(['status' => 'ongoing']);
        $this->delete(route('internal.archives.destroy', ['events', $event]), ['confirm_name' => $event->name])
            ->assertSessionHasErrors('status');
        $this->post(route('internal.competitions.archive', $competition), ['confirm_archive' => 1])->assertSessionHasErrors('status');
        $this->assertSame('ongoing', $competition->refresh()->status);
        $this->post(route('internal.archives.restore', ['events', $event]))->assertSessionHasNoErrors();
        $this->assertSame('draft', $event->refresh()->status);
        $this->assertNull($event->published_at);
    }

    public function test_teams_and_pending_submissions_prevent_deletion_even_without_matches(): void
    {
        $first = Competition::factory()->create(['status' => 'archived']);
        $second = Competition::factory()->create(['status' => 'archived']);
        $team = $first->teamCompetitions()->create(['team_id' => Team::factory()->create()->id]);
        $submission = $second->submissions()->create([
            'idempotency_key' => fake()->uuid(), 'request_hash' => hash('sha256', 'test'),
            'team_name' => 'Tim Tamu', 'contact_name' => fake()->name(), 'contact_phone' => '08123456789',
            'privacy_notice_version' => 'v1', 'privacy_accepted_at' => now(), 'submitted_at' => now(),
        ]);
        foreach ([$first, $second] as $competition) {
            $this->delete(route('internal.archives.destroy', ['competitions', $competition]), ['confirm_name' => $competition->name])
                ->assertSessionHasErrors('status');
            $this->assertModelExists($competition);
        }
        $this->assertModelExists($team);
        $this->assertModelExists($submission);
    }

    public function test_event_admin_can_only_manage_own_archives_and_never_delete(): void
    {
        $user = User::factory()->create();
        $competition = Competition::factory()->create();
        $other = Competition::factory()->create();
        EventUserAssignment::create([
            'event_id' => $competition->event_id, 'user_id' => $user->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
        ]);
        $this->actingAs($user);
        $this->post(route('internal.competitions.archive', $other), ['confirm_archive' => 1])->assertForbidden();
        $this->post(route('internal.archives.restore', ['events', $other->event]))->assertForbidden();
        $this->post(route('internal.competitions.archive', $competition), ['confirm_archive' => 1])->assertSessionHasNoErrors();
        $this->get(route('internal.competitions.index', ['archived' => 1]))->assertOk()->assertSee('Pulihkan')->assertDontSee('Hapus permanen');
        $this->delete(route('internal.archives.destroy', ['competitions', $competition]), ['confirm_name' => $competition->name])->assertForbidden();
        $this->post(route('internal.archives.restore', ['competitions', $competition]))->assertSessionHasNoErrors();
        $this->assertSame('draft', $competition->refresh()->status);
    }

    public function test_only_empty_archived_competition_can_be_deleted_with_exact_confirmation(): void
    {
        $competition = Competition::factory()->create();
        $stage = $competition->stages()->create(['name' => 'Penyisihan', 'stage_type' => 'group']);
        $group = $competition->groups()->create(['stage_id' => $stage->id, 'name' => 'A']);
        $rule = $competition->ruleSets()->create(['version' => 1, 'status' => 'active']);
        $competition->forceFill(['active_rule_set_id' => $rule->id])->save();
        $other = Competition::factory()->for($competition->event)->create();
        $url = route('internal.archives.destroy', ['competitions', $competition]);
        $payload = ['confirm_name' => $competition->name];
        $this->delete($url, $payload)->assertSessionHasErrors('status');
        $this->post(route('internal.competitions.archive', $competition), ['confirm_archive' => 1])->assertSessionHasNoErrors();
        $this->get(route('internal.competitions.index'))->assertOk()->assertDontSee($competition->name)->assertSee($other->name);
        $this->get(route('internal.competitions.index', ['archived' => 1]))->assertOk()->assertSee($url)->assertSee('Hapus permanen')->assertDontSee($other->name);
        $this->delete($url, ['confirm_name' => 'salah'])->assertSessionHasErrors('confirm_name');
        $this->assertModelExists($rule);
        $this->delete($url, $payload)->assertSessionHasNoErrors()->assertRedirect(route('internal.competitions.index'));
        $this->assertModelMissing($competition);
        $this->assertModelMissing($rule);
        $this->assertModelMissing($group);
        $this->assertModelMissing($stage);
        $this->assertModelExists($other);
        $this->assertModelExists($competition->event);
        $this->assertDatabaseHas('activity_logs', ['action' => 'competitions.delete', 'subject_id' => $competition->id]);
    }
}
