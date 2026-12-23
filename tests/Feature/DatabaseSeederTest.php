<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Event;
use App\Models\MatchGame;
use App\Models\Player;
use App\Models\Sport;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\DemoPublicSeeder;
use Database\Seeders\PurwabaktiCupIIRosterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_football_reseeding_preserves_matches_and_complete_squads(): void
    {
        $this->seed([CoreMasterSeeder::class, DemoPublicSeeder::class]);
        $competition = Competition::where('slug', 'demo-liga-sepak-bola')->sole();
        $matches = MatchGame::where('competition_id', $competition->id)->orderBy('match_number');
        $ids = $matches->pluck('id', 'match_number')->all();
        $competition->update(['status' => 'competition_active']);
        $competition->stages()->update(['stage_type' => 'group_stage']);

        $this->seed(DemoPublicSeeder::class);

        $this->assertDatabaseCount('competitions', 1);
        $this->assertSame('ongoing', $competition->refresh()->status);
        $this->assertSame('group', $competition->stages()->sole()->stage_type);
        $this->assertSame(['D-001', 'D-002'], array_keys($ids));
        $this->assertSame($ids, $matches->pluck('id', 'match_number')->all());
        $this->assertCount(8, $competition->groups);
        $this->assertSame([4], $competition->groupTeams->countBy('competition_group_id')->unique()->values()->all());
        $this->assertDatabaseCount('players', 704);
        $teams = $competition->teamCompetitions()->with('rosters')->get();
        $this->assertCount(32, $teams);
        foreach ($teams as $team) {
            $this->assertCount(22, $team->rosters);
            $this->assertCount(11, $team->rosters->where('is_starter', true));
            $this->assertCount(11, $team->rosters->where('is_starter', false));
            $this->assertTrue($team->rosters->where('is_captain', true)->sole()->is_starter);
        }
    }

    public function test_cup_reuses_demo_squads_and_preserves_manual_captain_on_reseed(): void
    {
        $this->seed([CoreMasterSeeder::class, DemoPublicSeeder::class]);
        $demo = Competition::where('slug', 'demo-liga-sepak-bola')->sole();
        $cup = Competition::factory()->create(['slug' => 'purwabakti-cup-ii-2026']);
        $sources = $demo->teamCompetitions()->orderBy('team_id')->get();
        foreach ($sources->take(26) as $source) {
            $cup->teamCompetitions()->create(['team_id' => $source->team_id]);
        }
        foreach (Team::factory()->count(6)->create() as $team) {
            $cup->teamCompetitions()->create(['team_id' => $team->id]);
        }
        $manual = $cup->teamCompetitions()->first()->rosters()->create([
            'competition_id' => $cup->id, 'player_id' => Player::factory()->create()->id,
            'jersey_number' => '10', 'position' => 'Penyerang', 'is_captain' => true, 'status' => 'active',
        ]);

        $this->seed(PurwabaktiCupIIRosterSeeder::class);
        $this->seed(PurwabaktiCupIIRosterSeeder::class);

        $this->assertDatabaseCount('players', 705);
        $this->assertSame(704, $cup->rosters()->distinct()->count('player_id'));
        $this->assertDatabaseHas('competition_rosters', $manual->getAttributes());
        $this->assertSame($sources->first()->rosters()->where('jersey_number', '1')->value('player_id'),
            $manual->teamCompetition->rosters()->where('jersey_number', '1')->value('player_id'));
        foreach ($cup->teamCompetitions()->with('rosters')->get() as $team) {
            $this->assertCount(22, $team->rosters);
            $this->assertCount(11, $team->rosters->where('is_starter', true));
            $this->assertTrue($team->rosters->where('is_captain', true)->sole()->is_starter);
        }
    }

    public function test_non_local_seeding_creates_reference_data_without_demo_records(): void
    {
        $this->seed();

        $this->assertTrue(Sport::where('code', 'football')->exists());
        $this->assertFalse(Event::where('slug', 'demo-liga-bananu-2026')->exists());
        $this->assertSame(0, User::count());
    }
}
