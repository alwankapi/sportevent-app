<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Event;
use App\Models\Role;
use App\Models\Sport;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCompetitionCascadeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $this->actingAs($admin);
    }

    public function test_archiving_event_cascades_to_competitions(): void
    {
        $event = Event::factory()->create(['status' => 'published']);
        $sport = Sport::factory()->create();
        
        $comp1 = Competition::factory()->create(['event_id' => $event->id, 'sport_id' => $sport->id, 'status' => 'draft']);
        $comp2 = Competition::factory()->create(['event_id' => $event->id, 'sport_id' => $sport->id, 'status' => 'completed']);
        $comp3 = Competition::factory()->create(['event_id' => $event->id, 'sport_id' => $sport->id, 'status' => 'archived']);

        $this->postJson("/admin/core/v1/events/{$event->id}/archive")
            ->assertOk();

        $this->assertDatabaseHas('events', ['id' => $event->id, 'status' => 'archived']);
        $this->assertDatabaseHas('competitions', ['id' => $comp1->id, 'status' => 'archived', 'status_before_archive' => 'draft']);
        $this->assertDatabaseHas('competitions', ['id' => $comp2->id, 'status' => 'archived', 'status_before_archive' => 'completed']);
        $this->assertDatabaseHas('competitions', ['id' => $comp3->id, 'status' => 'archived']);
    }

    public function test_restoring_event_cascades_to_competitions(): void
    {
        $event = Event::factory()->create(['status' => 'archived', 'status_before_archive' => 'published']);
        $sport = Sport::factory()->create();
        
        $comp1 = Competition::factory()->create(['event_id' => $event->id, 'sport_id' => $sport->id, 'status' => 'archived', 'status_before_archive' => 'draft']);
        $comp2 = Competition::factory()->create(['event_id' => $event->id, 'sport_id' => $sport->id, 'status' => 'archived', 'status_before_archive' => 'completed']);

        $this->post(route('internal.archives.restore', ['events', $event]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('events', ['id' => $event->id, 'status' => 'published']);
        $this->assertDatabaseHas('competitions', ['id' => $comp1->id, 'status' => 'draft', 'status_before_archive' => null]);
        $this->assertDatabaseHas('competitions', ['id' => $comp2->id, 'status' => 'completed', 'status_before_archive' => null]);
    }

    public function test_deleting_event_removes_archived_competitions_first(): void
    {
        $event = Event::factory()->create(['status' => 'archived']);
        $sport = Sport::factory()->create();
        
        $comp = Competition::factory()->create(['event_id' => $event->id, 'sport_id' => $sport->id, 'status' => 'archived']);

        $this->delete(route('internal.archives.destroy', ['events', $event]), ['confirm_name' => $event->name])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('competitions', ['id' => $comp->id]);
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }
}
