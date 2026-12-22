<?php

namespace Database\Seeders;

use App\Models\MatchGame;
use App\Models\MatchSummary;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class MatchSummaryPocSeeder extends Seeder
{
    public function run(): void
    {
        $connection = DB::connection();
        $database = [$connection->getDriverName(), $connection->getDatabaseName()];
        if (! app()->environment('testing') || ! in_array($database, [['sqlite', ':memory:'], ['mysql', 'testing']], true)) {
            throw new LogicException('POC seeder requires the testing environment and SQLite :memory: or MySQL testing.');
        }

        $match = MatchGame::factory()->create(['match_number' => '001']);

        $homeSubstitutionPairs = [
            ['team_index' => 0, 'time' => 'HT', 'out_number' => 7, 'in_number' => 12],
            ['team_index' => 0, 'time' => '70', 'out_number' => 12, 'in_number' => 7],
            ['team_index' => 0, 'time' => '82', 'out_number' => 7, 'in_number' => 12],
        ];

        $players = [];
        for ($number = 1; $number <= 18; $number++) {
            $players[] = [
                'number' => $number,
                'position' => $number === 1 ? 'PG' : 'TG',
                'yellow' => $number === 4 ? '31' : '',
                'red' => '',
                'substitutions' => '',
                'name' => $number === 7 ? 'Alexander Bintang Pratama Wiranegara Mahardika Kusumawardhana' : 'Pemain Fiktif '.sprintf('%02d', $number),
                'captain' => $number === 7,
                'role' => $number <= 11 ? 'Utama' : 'Cadangan',
                'goals' => $number === 7 ? '12, 45+2' : '',
                'cards' => $number === 4 ? 'K 31' : '',
                'in' => '',
                'out' => '',
            ];
        }

        $players = self::applySubstitutionPairs($players, $homeSubstitutionPairs);

        MatchSummary::factory()->create([
            'match_id' => $match->id,
            'snapshot' => [
                'draft_notice' => 'DRAFT — DATA FIKTIF — BUKAN DOKUMEN RESMI',
                'competition' => 'Piala Persahabatan Fiktif 2026',
                'match_number' => $match->match_number,
                'date' => '12-12-2026 (15:00)',
                'duration' => '90',
                'home_score' => '2', 'away_score' => '1',
                'periods' => [['2', '0'], ['0', '1'], ['', ''], ['', '']],
                'venue' => 'Lapangan Contoh Nusantara',
                'weather' => 'Cerah', 'temperature' => '29 C', 'attendance' => '',
                'score' => '2 - 1', 'period_scores' => 'Babak 1: 2 - 0 | Babak 2: 0 - 1',
                'starter_count' => 11,
                'teams' => [
                    ['name' => 'Garuda Contoh', 'shirt' => 'Merah', 'shorts' => 'Putih', 'socks' => 'Merah', 'players' => $players, 'staff' => [['role' => 'Pelatih', 'name' => 'Bima Contoh']]],
                    ['name' => 'Rajawali Fiktif', 'shirt' => 'Biru', 'shorts' => 'Hitam', 'socks' => 'Putih', 'players' => [], 'staff' => []],
                ],
                'officials' => [['role' => 'Wasit', 'name' => 'Damar Fiktif'], ['role' => 'Asisten wasit', 'name' => '']],
                'substitution_pairs' => $homeSubstitutionPairs,
                'events' => [
                    ['type' => 'goal', 'team_index' => 0, 'time' => '12', 'player_number' => 7, 'description' => 'Gol Garuda Contoh #7'],
                    ['type' => 'yellow_card', 'team_index' => 0, 'time' => '31', 'player_number' => 4, 'description' => 'Kartu kuning Garuda Contoh #4'],
                    ['type' => 'goal', 'team_index' => 0, 'time' => '45+2', 'player_number' => 7, 'description' => 'Gol Garuda Contoh #7'],
                    ['type' => 'substitution', 'team_index' => 0, 'time' => 'HT', 'out_number' => 7, 'in_number' => 12, 'description' => 'Garuda Contoh: #7 keluar, #12 masuk'],
                    ['type' => 'goal', 'team_index' => 1, 'time' => '62', 'player_number' => null, 'description' => 'Gol Rajawali Fiktif'],
                    ['type' => 'substitution', 'team_index' => 0, 'time' => '70', 'out_number' => 12, 'in_number' => 7, 'description' => 'Garuda Contoh: #12 keluar, #7 masuk kembali'],
                    ['type' => 'substitution', 'team_index' => 0, 'time' => '82', 'out_number' => 7, 'in_number' => 12, 'description' => 'Garuda Contoh: #7 keluar, #12 masuk kembali'],
                ],
            ],
        ]);
    }

    /**
     * Derive player in/out/substitutions strings exclusively from validated (out, in) pairs.
     *
     * @param  array<int, array<string, mixed>>  $players
     * @param  array<int, array{team_index?: int, time: string, out_number: int, in_number: int}>  $pairs
     * @return array<int, array<string, mixed>>
     */
    public static function applySubstitutionPairs(array $players, array $pairs): array
    {
        $byNumber = [];
        foreach ($players as $idx => $player) {
            $byNumber[(int) $player['number']] = $idx;
        }

        $inMap = [];
        $outMap = [];
        $allMap = [];

        foreach ($pairs as $pair) {
            $out = (int) $pair['out_number'];
            $in = (int) $pair['in_number'];
            $time = (string) $pair['time'];

            if ($out === $in || ! isset($byNumber[$out], $byNumber[$in])) {
                throw new LogicException("Invalid substitution pair ({$out} -> {$in}) at {$time}.");
            }

            $outMap[$out][] = $time;
            $inMap[$in][] = $time;
            $allMap[$out][] = $time;
            $allMap[$in][] = $time;
        }

        foreach ($players as &$player) {
            $num = (int) $player['number'];
            $player['in'] = implode(', ', $inMap[$num] ?? []);
            $player['out'] = implode(', ', $outMap[$num] ?? []);
            $player['substitutions'] = implode(', ', $allMap[$num] ?? []);
        }
        unset($player);

        return $players;
    }
}
