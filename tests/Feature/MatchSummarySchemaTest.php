<?php

namespace Tests\Feature;

use App\Models\CompetitionRoster;
use App\Models\MatchEvent;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\MatchOfficial;
use App\Models\MatchPeriod;
use App\Models\MatchSummary;
use App\Models\MatchTeamDetail;
use App\Models\MatchTeamStaff;
use App\Models\Player;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MatchSummarySchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_foundation_persists_casts_and_relationships_without_changing_result(): void
    {
        $this->travelTo(now()->startOfSecond());
        $match = MatchGame::factory()->create([
            'match_number' => 'M-09', 'weather' => 'Cerah', 'temperature_c' => '27.50',
            'attendance' => 150, 'home_score' => 2, 'away_score' => 1,
        ]);
        $actor = User::factory()->create();
        $period = MatchPeriod::factory()->for($match, 'match')->create(['started_at' => now(), 'ended_at' => now()->addMinutes(45)]);
        $detail = MatchTeamDetail::factory()->for($match, 'match')->create(['shirt_color' => 'Biru']);
        $staff = MatchTeamStaff::factory()->for($match, 'match')->create();
        $official = MatchOfficial::factory()->for($match, 'match')->create(['organization' => 'PSSI']);
        $summary = MatchSummary::factory()->for($match, 'match')->create([
            'snapshot' => ['score' => ['home' => 2, 'away' => 1]],
            'status' => 'final', 'finalized_by' => $actor->id, 'finalized_at' => now(),
        ]);
        $event = $this->event($match, [
            'client_uuid' => fake()->uuid(), 'stoppage_minute' => 2,
            'voided_at' => now(), 'void_reason' => 'Pemain salah', 'voided_by' => $actor->id,
        ]);
        $roster = CompetitionRoster::factory()->create([
            'competition_id' => $match->competition_id, 'team_competition_id' => $match->home_team_competition_id,
            'player_id' => Player::factory(), 'jersey_number' => '9', 'position' => 'Penyerang', 'status' => 'active',
        ]);
        $lineup = MatchLineup::factory()->create(['match_id' => $match->id, 'team_competition_id' => $match->home_team_competition_id]);
        $player = MatchLineupPlayer::factory()->create([
            'match_lineup_id' => $lineup->id, 'team_competition_id' => $match->home_team_competition_id,
            'competition_roster_id' => $roster->id, 'full_name_snapshot' => 'Kapten',
            'jersey_number_snapshot' => '9', 'position_snapshot' => 'Penyerang', 'is_captain' => true,
        ]);

        $this->assertSame('27.50', $match->fresh()->temperature_c);
        $this->assertSame(150, $match->fresh()->attendance);
        $this->assertSame(2, $match->fresh()->home_score);
        $this->assertFalse($match->fresh()->is_result_confirmed);
        $this->assertTrue($match->periods->sole()->is($period));
        $this->assertTrue($period->match->is($match));
        $this->assertSame(1, $period->fresh()->period_number);
        $this->assertTrue($period->fresh()->started_at->equalTo(now()));
        $this->assertTrue($period->fresh()->ended_at->equalTo(now()->addMinutes(45)));
        $this->assertTrue($match->teamDetails->sole()->is($detail));
        $this->assertTrue($detail->match->is($match));
        $this->assertTrue($detail->teamCompetition->is($match->homeTeam));
        $this->assertTrue($match->teamStaff->sole()->is($staff));
        $this->assertTrue($staff->match->is($match));
        $this->assertTrue($staff->teamCompetition->is($match->homeTeam));
        $this->assertTrue($match->officials->sole()->is($official));
        $this->assertTrue($official->match->is($match));
        $this->assertTrue($match->summaries->sole()->is($summary));
        $this->assertTrue($summary->match->is($match));
        $this->assertTrue($summary->finalizedBy->is($actor));
        $snapshot = $summary->fresh()->snapshot;
        ksort($snapshot['score']);
        $this->assertSame(['score' => ['away' => 1, 'home' => 2]], $snapshot);
        $this->assertSame(1, $summary->fresh()->version);
        $this->assertTrue($summary->fresh()->finalized_at->equalTo(now()));
        $this->assertTrue($event->voidedBy->is($actor));
        $this->assertTrue($event->fresh()->voided_at->equalTo(now()));
        $this->assertSame(2, $event->fresh()->stoppage_minute);
        $this->assertTrue($player->fresh()->is_captain);
    }

    #[DataProvider('uniqueRecords')]
    public function test_duplicate_match_records_are_rejected(string $model): void
    {
        $match = MatchGame::factory()->create();
        $model::factory()->for($match, 'match')->create();
        $this->expectException(QueryException::class);
        $model::factory()->for($match, 'match')->create();
    }

    public static function uniqueRecords(): array
    {
        return [[MatchPeriod::class], [MatchTeamDetail::class], [MatchSummary::class]];
    }

    public function test_event_uuid_is_unique_while_legacy_events_accept_null(): void
    {
        $match = MatchGame::factory()->create();
        $this->event($match);
        $this->event($match);
        $uuid = fake()->uuid();
        $this->event($match, ['client_uuid' => $uuid]);
        $this->assertSame(3, $match->events()->count());
        $this->expectException(QueryException::class);
        $this->event($match, ['client_uuid' => $uuid]);
    }

    public function test_summary_history_prevents_match_deletion_and_allows_another_version(): void
    {
        $match = MatchGame::factory()->create();
        MatchSummary::factory()->for($match, 'match')->create(['snapshot' => ['name' => 'Lama']]);
        MatchSummary::factory()->for($match, 'match')->create(['version' => 2, 'snapshot' => ['name' => 'Baru']]);
        $this->assertSame([2, 1], $match->summaries->pluck('version')->all());
        $this->assertSame(['name' => 'Lama'], $match->summaries->last()->snapshot);
        $this->expectException(QueryException::class);
        $match->delete();
    }

    public function test_phase1_migration_round_trip_preserves_legacy_rows_and_columns(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $connection = DB::connection();
        $this->assertContains([$connection->getDriverName(), $connection->getDatabaseName()], [
            ['sqlite', ':memory:'],
            ['mysql', 'testing'],
        ]);
        $migration = require database_path('migrations/2026_12_12_161314_add_match_summary_phase1_tables.php');
        $migration->down();
        $match = MatchGame::factory()->create(['match_number' => 'LEGACY', 'home_score' => 3, 'away_score' => 2]);
        $event = $this->event($match);
        $beforeMatch = DB::table('matches')->find($match->id);
        $beforeEvent = DB::table('match_events')->find($event->id);

        $migration->up();
        $this->assertNull($match->fresh()->weather);
        $this->assertNull($event->fresh()->client_uuid);
        $this->assertNull($event->fresh()->voided_at);
        $this->assertTrue(Schema::hasTable('match_summaries'));
        $migration->down();
        $this->assertEquals($beforeMatch, DB::table('matches')->find($match->id));
        $this->assertEquals($beforeEvent, DB::table('match_events')->find($event->id));
        $this->assertFalse(Schema::hasTable('match_summaries'));
        $this->assertFalse(Schema::hasColumn('match_events', 'client_uuid'));
        $migration->up();
        $this->assertSame('LEGACY', $match->fresh()->match_number);
        $this->assertSame(1, $event->fresh()->period_number);
        $this->assertSame(14, $event->fresh()->clock_minute);
    }

    /** @param array<string, mixed> $attributes */
    private function event(MatchGame $match, array $attributes = []): MatchEvent
    {
        return MatchEvent::factory()->create([
            'match_id' => $match->id, 'competition_id' => $match->competition_id,
            'team_competition_id' => $match->home_team_competition_id,
            'event_type' => 'goal', 'period_number' => 1, 'clock_minute' => 14, 'occurred_at' => now(),
            ...$attributes,
        ]);
    }
}
