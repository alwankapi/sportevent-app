<?php

namespace Tests\Feature;

use App\Models\MatchSummary;
use App\Support\MatchSummaryPdfExporter;
use Database\Seeders\MatchSummaryPocSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MatchSummaryPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_print_geometry_and_whitelisted_content(): void
    {
        $this->seed(MatchSummaryPocSeeder::class);
        $summary = MatchSummary::sole();
        $snapshot = $summary->snapshot;
        $snapshot['nik'] = 'PRIVATE_NIK_123';
        $snapshot['teams'][0]['players'][0]['ktp_path'] = 'PRIVATE_DOCUMENT_PATH';
        $snapshot['teams'][0]['players'][0]['phone'] = 'PRIVATE_PHONE_123';
        $snapshot['officials'][0]['email'] = 'PRIVATE_EMAIL_123';
        $snapshot['teams'][1]['name'] = '<script>BAD_INPUT</script>';
        $summary->snapshot = $snapshot;
        $html = app(MatchSummaryPdfExporter::class)->html($summary);
        foreach ([
            'size: 612pt 792pt',
            'left:28.5pt',
            'width:537.75pt',
            'width:42pt',
            'width:113.25pt',
            'Extra Time',
            'Penalty',
            'DRAFT',
            'Kusumawardhana',
            '(C)',
            'HT, 70, 82',
            '&lt;script&gt;BAD_INPUT&lt;/script&gt;',
        ] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        foreach (['PRIVATE_NIK_123', 'PRIVATE_DOCUMENT_PATH', 'PRIVATE_PHONE_123', 'PRIVATE_EMAIL_123'] as $secret) {
            $this->assertStringNotContainsString($secret, $html);
        }
        $this->assertSame('', $summary->snapshot['attendance']);
        $this->assertSame([], $summary->snapshot['teams'][1]['players']);
    }

    public function test_poc_seeder_pairs_every_substitution_with_distinct_out_and_in_players(): void
    {
        $this->seed(MatchSummaryPocSeeder::class);
        $snapshot = MatchSummary::sole()->snapshot;

        $pairs = $snapshot['substitution_pairs'] ?? [];
        $this->assertNotEmpty($pairs);

        $subEvents = array_values(array_filter(
            $snapshot['events'] ?? [],
            fn (array $event): bool => ($event['type'] ?? null) === 'substitution',
        ));
        $this->assertCount(count($pairs), $subEvents);

        foreach ($pairs as $index => $pair) {
            $teamIndex = $pair['team_index'];
            $outNumber = $pair['out_number'];
            $inNumber = $pair['in_number'];
            $time = $pair['time'];

            $this->assertNotSame($outNumber, $inNumber, 'Pemain keluar dan masuk tidak boleh sama.');
            $this->assertSame($outNumber, $subEvents[$index]['out_number']);
            $this->assertSame($inNumber, $subEvents[$index]['in_number']);
            $this->assertSame($time, $subEvents[$index]['time']);

            $teamNumbers = collect($snapshot['teams'][$teamIndex]['players'])->pluck('number')->all();
            $this->assertContains($outNumber, $teamNumbers);
            $this->assertContains($inNumber, $teamNumbers);
        }

        // Verify balanced in/out minute counts across every player in each team.
        foreach ($snapshot['teams'] as $teamIndex => $team) {
            $expectedIn = [];
            $expectedOut = [];
            $expectedSub = [];

            foreach ($pairs as $pair) {
                if ($pair['team_index'] !== $teamIndex) {
                    continue;
                }
                $expectedOut[$pair['out_number']][] = $pair['time'];
                $expectedIn[$pair['in_number']][] = $pair['time'];
                $expectedSub[$pair['out_number']][] = $pair['time'];
                $expectedSub[$pair['in_number']][] = $pair['time'];
            }

            foreach ($team['players'] as $player) {
                $num = (int) $player['number'];
                $this->assertSame(implode(', ', $expectedIn[$num] ?? []), $player['in']);
                $this->assertSame(implode(', ', $expectedOut[$num] ?? []), $player['out']);
                $this->assertSame(implode(', ', $expectedSub[$num] ?? []), $player['substitutions']);
            }
        }
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function matchNumberProvider(): array
    {
        return [
            'two_digits' => ['80'],
            'round_robin_code' => ['RR-105'],
            'match_code' => ['MATCH-2026-001'],
            'forty_chars' => ['HSL-BDG-2026-2027-U15-GRUP-A-MATCH-00040'],
        ];
    }

    #[DataProvider('matchNumberProvider')]
    public function test_match_numbers_of_varying_lengths_render_on_single_page_without_overlap(string $matchNumber): void
    {
        $this->seed(MatchSummaryPocSeeder::class);
        $summary = MatchSummary::sole();
        $snapshot = $summary->snapshot;
        $snapshot['match_number'] = $matchNumber;

        // Populate full 18-player lineup for away team with properly paired substitutions.
        $awayPlayers = [];
        for ($number = 1; $number <= 18; $number++) {
            $awayPlayers[] = [
                'number' => $number,
                'position' => $number === 1 ? 'PG' : 'BK',
                'name' => 'Pemain Tandang '.sprintf('%02d', $number),
                'captain' => $number === 2,
                'goals' => $number === 9 ? '62' : '',
                'yellow' => '',
                'red' => '',
                'substitutions' => '',
                'in' => '',
                'out' => '',
            ];
        }
        $snapshot['teams'][1]['players'] = MatchSummaryPocSeeder::applySubstitutionPairs($awayPlayers, [
            ['time' => 'HT', 'out_number' => 10, 'in_number' => 15],
            ['time' => '75', 'out_number' => 15, 'in_number' => 10],
        ]);
        $summary->snapshot = $snapshot;

        $exporter = app(MatchSummaryPdfExporter::class);
        $html = $exporter->html($summary);
        $this->assertStringContainsString(e($matchNumber), $html);

        $pdf = $exporter->render($summary, sys_get_temp_dir());
        $this->assertStringStartsWith('%PDF-', $pdf);

        $file = tempnam(sys_get_temp_dir(), 'ms-np-test-');
        $this->assertNotFalse($file);
        try {
            File::put($file, $pdf);

            $info = new Process(['pdfinfo', $file]);
            $info->mustRun();
            $this->assertMatchesRegularExpression('/Pages:\s+1\b/', $info->getOutput());
            $this->assertStringContainsString('612 x 792 pts (letter)', $info->getOutput());

            $words = $this->extractPageWords($file, 0);

            $babakWord = collect($words)->first(fn (array $w): bool => $w['text'] === 'Babak');
            $this->assertNotNull($babakWord);

            $npWords = collect($words)->filter(
                fn (array $w): bool => $w['xMin'] >= 28.0 && $w['xMax'] <= 71.5 && $w['yMin'] >= 120.0 && $w['yMin'] < $babakWord['yMin']
            )->values();

            $this->assertNotEmpty($npWords, 'NP cell words should be rendered.');
            $this->assertSame($matchNumber, $npWords->pluck('text')->implode(''));

            $npBottom = (float) $npWords->max('yMax');
            $this->assertLessThan($babakWord['yMin'], $npBottom, "NP text bottom ({$npBottom}) overlaps scoreboard top ({$babakWord['yMin']}).");

            $maxY = (float) collect($words)->max('yMax');
            $this->assertLessThan(785.0, $maxY, "Content bottom ({$maxY}) overflows Letter page.");

            $fullText = collect($words)->pluck('text')->implode(' ');
            foreach (['Kusumawardhana', '18', 'Pemain', 'Tandang', 'PERANGKAT', 'PERTANDINGAN', 'DRAFT'] as $expected) {
                $this->assertStringContainsString($expected, $fullText);
            }
        } finally {
            File::delete($file);
        }
    }

    public function test_full_data_with_all_eight_three_line_officials_and_both_teams_staff_renders_without_clipping(): void
    {
        $this->seed(MatchSummaryPocSeeder::class);
        $summary = MatchSummary::sole();
        $snapshot = $summary->snapshot;
        $snapshot['match_number'] = '80';
        $snapshot['attendance'] = '1250';
        $snapshot['starter_count'] = 11;
        $snapshot['teams'][0]['staff'] = [
            ['role' => 'Pelatih Kepala', 'name' => 'RONNY REMON WIRADINATA PUTRA'],
            ['role' => 'Manager/Asisten/Official', 'name' => 'FITRI INDRIYANI KUSUMAWATI'],
        ];
        $snapshot['teams'][1]['staff'] = [
            ['role' => 'Pelatih Kepala', 'name' => 'FAZA MUJAHID ADLHA PRATAMA'],
            ['role' => 'Manager/Asisten/Official', 'name' => 'NADIA DESVIANTI PERMATASARI'],
        ];
        $snapshot['officials'] = [
            ['role' => 'Wasit', 'name' => 'AHMAD SYAIFUDDIN HIDAYATULLAH', 'organization' => 'PSSI KABUPATEN BANDUNG'],
            ['role' => 'Asisten Wasit 1', 'name' => 'MOCHAMAD RIZKY PRATAMA PUTRA', 'organization' => 'PSSI KABUPATEN SUMEDANG'],
            ['role' => 'Asisten Wasit 2', 'name' => 'HENDRA WIJAYA KUSUMAWARDHANA', 'organization' => 'PSSI KABUPATEN SUBANG'],
            ['role' => 'Wasit Cadangan', 'name' => 'OGI HADI NUGRAHA SAPUTRA', 'organization' => 'PSSI KABUPATEN CIANJUR'],
            ['role' => 'Penilai Wasit', 'name' => 'BAMBANG SUTRISNO PRAKOSO', 'organization' => 'PSSI KABUPATEN GARUT'],
            ['role' => 'Match Comm...', 'name' => 'ILHAM DERMAWAN WIRAKUSUMA', 'organization' => 'PSSI KABUPATEN BANDUNG'],
            ['role' => 'General Coord...', 'name' => 'DIMAS ANGGARA PURNOMO AJI', 'organization' => 'PSSI KABUPATEN CIAMIS'],
            ['role' => 'Media Officer', 'name' => 'RATNA SARI DEWI MAHARANI', 'organization' => 'PSSI KABUPATEN TASIKMALAYA'],
        ];

        $awayPlayers = [];
        for ($number = 1; $number <= 18; $number++) {
            $awayPlayers[] = [
                'number' => $number,
                'position' => $number === 1 ? 'PG' : 'BK',
                'name' => $number === 7 ? 'Alexander Bintang Pratama Wiranegara Rajawali 07' : 'Pemain Rajawali Lengkap '.sprintf('%02d', $number),
                'captain' => $number === 7,
                'goals' => $number === 7 ? '62' : '',
                'yellow' => $number === 4 ? '31' : '',
                'red' => '',
                'substitutions' => '',
                'in' => '',
                'out' => '',
            ];
        }
        $snapshot['teams'][1]['players'] = MatchSummaryPocSeeder::applySubstitutionPairs($awayPlayers, [
            ['time' => 'HT', 'out_number' => 10, 'in_number' => 15],
            ['time' => '75', 'out_number' => 15, 'in_number' => 10],
        ]);
        $summary->snapshot = $snapshot;

        $pdf = app(MatchSummaryPdfExporter::class)->render($summary, sys_get_temp_dir());
        $file = tempnam(sys_get_temp_dir(), 'ms-full-test-');
        $this->assertNotFalse($file);
        try {
            File::put($file, $pdf);
            $info = new Process(['pdfinfo', $file]);
            $info->mustRun();
            $this->assertMatchesRegularExpression('/Pages:\s+1\b/', $info->getOutput());

            $words = $this->extractPageWords($file, 0);
            $this->assertLessThan(785.0, (float) collect($words)->max('yMax'));

            $fullText = collect($words)->pluck('text')->implode(' ');
            foreach ([
                'WIRADINATA', 'KUSUMAWATI', 'PRATAMA', 'PERMATASARI',
                'HIDAYATULLAH', 'SUMEDANG', 'SUBANG', 'CIANJUR',
                'GARUT', 'CIAMIS', 'TASIKMALAYA', 'MAHARANI',
            ] as $expected) {
                $this->assertStringContainsString($expected, $fullText);
            }
        } finally {
            File::delete($file);
        }
    }

    public function test_nine_starters_and_eight_substitutes_client_layout_renders_on_single_page_with_paired_subs(): void
    {
        $this->seed(MatchSummaryPocSeeder::class);
        $summary = MatchSummary::sole();
        $snapshot = $summary->snapshot;
        $snapshot['match_number'] = '80';
        $snapshot['duration'] = '50';
        $snapshot['starter_count'] = 9;
        $snapshot['teams'][0]['staff'] = [
            ['role' => 'Pelatih Kepala', 'name' => 'RONNY REMON'],
            ['role' => 'Manager/Asisten/Official', 'name' => 'FITRI INDRIYANI'],
        ];
        $snapshot['teams'][1]['staff'] = [
            ['role' => 'Pelatih Kepala', 'name' => 'FAZA MUJAHID ADLHA'],
            ['role' => 'Manager/Asisten/Official', 'name' => 'NADIA DESVIANTI'],
        ];
        $snapshot['officials'] = [
            ['role' => 'Wasit', 'name' => 'AHMED THOHIR', 'organization' => 'PSSI KABUPATEN BANDUNG'],
            ['role' => 'Match Commissioner', 'name' => 'ILHAM DERMAWAN', 'organization' => 'PSSI KABUPATEN BANDUNG'],
            ['role' => 'General Coordinator', 'name' => 'DIMAS ANGGARA', 'organization' => 'Panpel'],
            ['role' => 'Wasit Cadangan', 'name' => 'OGI HADI', 'organization' => 'PSSI KOTA BANDUNG'],
        ];

        $buildPlayers = function (string $prefix, array $pairs): array {
            $rows = [];
            $positions = ['PG', 'BK', 'BK', 'TG', 'TG', 'DP', 'ANC', 'FLK', 'PVT', 'BK', 'TG', 'DP', 'PG', 'ANC', 'FLK', 'PVT', 'TG'];
            for ($i = 1; $i <= 17; $i++) {
                $rows[] = [
                    'number' => $i,
                    'position' => $positions[$i - 1],
                    'name' => $i === 4 ? "Pemain {$prefix} Kapten Panjang" : "Pemain {$prefix} ".sprintf('%02d', $i),
                    'captain' => $i === 4,
                    'goals' => $i === 14 ? '31' : '',
                    'yellow' => '',
                    'red' => '',
                    'substitutions' => '',
                    'in' => '',
                    'out' => '',
                ];
            }

            return MatchSummaryPocSeeder::applySubstitutionPairs($rows, $pairs);
        };

        $snapshot['teams'][0]['players'] = $buildPlayers('Garuda', [
            ['time' => '12', 'out_number' => 5, 'in_number' => 10],
            ['time' => '19', 'out_number' => 4, 'in_number' => 14],
            ['time' => '22', 'out_number' => 4, 'in_number' => 11],
            ['time' => 'HT', 'out_number' => 6, 'in_number' => 10],
            ['time' => '37', 'out_number' => 10, 'in_number' => 16],
            ['time' => '45', 'out_number' => 10, 'in_number' => 12],
            ['time' => '48', 'out_number' => 10, 'in_number' => 12],
        ]);
        $snapshot['teams'][1]['players'] = $buildPlayers('Rajawali', [
            ['time' => '19', 'out_number' => 9, 'in_number' => 17],
            ['time' => '22', 'out_number' => 3, 'in_number' => 11],
            ['time' => '35', 'out_number' => 4, 'in_number' => 13],
            ['time' => 'HT', 'out_number' => 6, 'in_number' => 15],
            ['time' => '41', 'out_number' => 10, 'in_number' => 17],
            ['time' => '46', 'out_number' => 11, 'in_number' => 14],
            ['time' => '48', 'out_number' => 6, 'in_number' => 7],
        ]);
        $summary->snapshot = $snapshot;

        $pdf = app(MatchSummaryPdfExporter::class)->render($summary, sys_get_temp_dir());
        $file = tempnam(sys_get_temp_dir(), 'ms-9-8-test-');
        $this->assertNotFalse($file);
        try {
            File::put($file, $pdf);
            $info = new Process(['pdfinfo', $file]);
            $info->mustRun();
            $this->assertMatchesRegularExpression('/Pages:\s+1\b/', $info->getOutput());

            $words = $this->extractPageWords($file, 0);
            $this->assertLessThan(785.0, (float) collect($words)->max('yMax'));

            $fullText = collect($words)->pluck('text')->implode(' ');
            $legendEnd = collect($words)->firstWhere('text', 'substitutes');
            $this->assertNotNull($legendEnd);
            $this->assertEqualsWithDelta(400, $legendEnd['xMax'], 6, 'Legenda harus terpusat seperti PDF referensi.');

            foreach (['50', 'Pemain', 'Garuda', 'Rajawali', 'RONNY', 'NADIA', 'AHMED', 'OGI', 'ILHAM', 'DIMAS', 'ANC', 'FLK', 'PVT'] as $expected) {
                $this->assertStringContainsString($expected, $fullText);
            }
        } finally {
            File::delete($file);
        }
    }

    public function test_extreme_nine_plus_eight_with_five_line_subs_and_all_eight_three_line_officials_fits_single_page(): void
    {
        $this->seed(MatchSummaryPocSeeder::class);
        $summary = MatchSummary::sole();
        $snapshot = $summary->snapshot;
        $snapshot['match_number'] = '80';
        $snapshot['duration'] = '50';
        $snapshot['attendance'] = '1250';
        $snapshot['starter_count'] = 9;
        $snapshot['teams'][0]['staff'] = [
            ['role' => 'Pelatih Kepala', 'name' => 'RONNY REMON WIRADINATA PUTRA'],
            ['role' => 'Manager/Asisten/Official', 'name' => 'FITRI INDRIYANI KUSUMAWATI'],
        ];
        $snapshot['teams'][1]['staff'] = [
            ['role' => 'Pelatih Kepala', 'name' => 'FAZA MUJAHID ADLHA PRATAMA'],
            ['role' => 'Manager/Asisten/Official', 'name' => 'NADIA DESVIANTI PERMATASARI'],
        ];
        $snapshot['officials'] = [
            ['role' => 'Wasit', 'name' => 'AHMAD SYAIFUDDIN HIDAYATULLAH', 'organization' => 'PSSI KABUPATEN BANDUNG'],
            ['role' => 'Asisten Wasit 1', 'name' => 'MOCHAMAD RIZKY PRATAMA PUTRA', 'organization' => 'PSSI KABUPATEN SUMEDANG'],
            ['role' => 'Asisten Wasit 2', 'name' => 'HENDRA WIJAYA KUSUMAWARDHANA', 'organization' => 'PSSI KABUPATEN SUBANG'],
            ['role' => 'Wasit Cadangan', 'name' => 'OGI HADI NUGRAHA SAPUTRA', 'organization' => 'PSSI KABUPATEN CIANJUR'],
            ['role' => 'Penilai Wasit', 'name' => 'BAMBANG SUTRISNO PRAKOSO', 'organization' => 'PSSI KABUPATEN GARUT'],
            ['role' => 'Match Comm...', 'name' => 'ILHAM DERMAWAN WIRAKUSUMA', 'organization' => 'PSSI KABUPATEN BANDUNG'],
            ['role' => 'General Coord...', 'name' => 'DIMAS ANGGARA PURNOMO AJI', 'organization' => 'PSSI KABUPATEN CIAMIS'],
            ['role' => 'Media Officer', 'name' => 'RATNA SARI DEWI MAHARANI', 'organization' => 'PSSI KABUPATEN TASIKMALAYA'],
        ];

        $buildPlayers = function (string $prefix, array $pairs): array {
            $rows = [];
            for ($i = 1; $i <= 17; $i++) {
                $isLong = $i === 3 || $i === 7;
                $rows[] = [
                    'number' => $i,
                    'position' => $i === 1 ? 'PG' : ($i % 2 === 0 ? 'BK' : 'DP'),
                    'name' => $isLong
                        ? "Alexander Bintang Pratama Wiranegara {$prefix} ".sprintf('%02d', $i)
                        : "Pemain {$prefix} Lengkap ".sprintf('%02d', $i),
                    'captain' => $i === 7,
                    'goals' => $i === 7 ? '12, 45+2' : ($i === 11 ? '38' : ''),
                    'yellow' => $i === 4 ? '31' : '',
                    'red' => '',
                    'substitutions' => '',
                    'in' => '',
                    'out' => '',
                ];
            }

            return MatchSummaryPocSeeder::applySubstitutionPairs($rows, $pairs);
        };

        $snapshot['teams'][0]['players'] = $buildPlayers('Garuda', [
            ['time' => '12', 'out_number' => 5, 'in_number' => 10],
            ['time' => '19', 'out_number' => 4, 'in_number' => 14],
            ['time' => '22', 'out_number' => 4, 'in_number' => 11],
            ['time' => 'HT', 'out_number' => 6, 'in_number' => 10],
            ['time' => '37', 'out_number' => 10, 'in_number' => 16],
            ['time' => '45', 'out_number' => 10, 'in_number' => 12],
            ['time' => '48', 'out_number' => 10, 'in_number' => 12],
        ]);
        $snapshot['teams'][1]['players'] = $buildPlayers('Rajawali', [
            ['time' => '19', 'out_number' => 9, 'in_number' => 17],
            ['time' => '22', 'out_number' => 3, 'in_number' => 11],
            ['time' => '35', 'out_number' => 4, 'in_number' => 13],
            ['time' => 'HT', 'out_number' => 6, 'in_number' => 15],
            ['time' => '41', 'out_number' => 10, 'in_number' => 17],
            ['time' => '46', 'out_number' => 11, 'in_number' => 14],
            ['time' => '48', 'out_number' => 6, 'in_number' => 7],
        ]);
        $summary->snapshot = $snapshot;

        $pdf = app(MatchSummaryPdfExporter::class)->render($summary, sys_get_temp_dir());
        $file = tempnam(sys_get_temp_dir(), 'ms-extreme-9-8-');
        $this->assertNotFalse($file);
        try {
            File::put($file, $pdf);
            $info = new Process(['pdfinfo', $file]);
            $info->mustRun();
            $this->assertMatchesRegularExpression('/Pages:\s+1\b/', $info->getOutput());

            $words = $this->extractPageWords($file, 0);
            $this->assertLessThan(788.0, (float) collect($words)->max('yMax'));

            $fullText = collect($words)->pluck('text')->implode(' ');
            foreach (['CIANJUR', 'TASIKMALAYA', 'PERMATASARI', 'WIRADINATA', '48'] as $expected) {
                $this->assertStringContainsString($expected, $fullText);
            }
        } finally {
            File::delete($file);
        }
    }

    public function test_existing_local_chrome_generates_single_letter_page_with_wrapped_name(): void
    {
        $this->seed(MatchSummaryPocSeeder::class);
        $directory = getenv('POC_PDF_SCRATCH');
        if (! $directory) {
            $this->markTestSkipped('Set POC_PDF_SCRATCH for local Chrome integration.');
        }
        $pdf = app(MatchSummaryPdfExporter::class)->render(MatchSummary::sole(), $directory);
        $this->assertStringStartsWith('%PDF-', $pdf);
        $file = $directory.'/verified.pdf';
        try {
            File::put($file, $pdf);
            $info = new Process(['pdfinfo', $file]);
            $info->mustRun();
            $this->assertMatchesRegularExpression('/Pages:\s+1\b/', $info->getOutput());
            $this->assertStringContainsString('612 x 792 pts (letter)', $info->getOutput());
            $text = new Process(['pdftotext', '-layout', $file, '-']);
            $text->mustRun();
            foreach (['Kusumawardhana', 'DRAFT', 'Extra Time', 'Penalty', 'HT,', '82', 'PERANGKAT PERTANDINGAN'] as $value) {
                $this->assertStringContainsString($value, $text->getOutput());
            }

            if ($output = getenv('POC_PDF_OUTPUT')) {
                $this->assertNotFalse(file_put_contents($output, $pdf));
            }
        } finally {
            File::delete($file);
        }
    }

    /**
     * @return array<int, array{text: string, xMin: float, yMin: float, xMax: float, yMax: float}>
     */
    private function extractPageWords(string $pdfPath, int $pageIndex): array
    {
        $bbox = new Process(['pdftotext', '-bbox', $pdfPath, '-']);
        $bbox->mustRun();
        $xml = simplexml_load_string($bbox->getOutput());
        $this->assertNotFalse($xml);

        $pages = $xml->body->doc->page;
        $this->assertTrue(isset($pages[$pageIndex]));

        $words = [];
        foreach ($pages[$pageIndex]->word as $word) {
            $words[] = [
                'text' => (string) $word,
                'xMin' => (float) $word['xMin'],
                'yMin' => (float) $word['yMin'],
                'xMax' => (float) $word['xMax'],
                'yMax' => (float) $word['yMax'],
            ];
        }

        return $words;
    }
}
