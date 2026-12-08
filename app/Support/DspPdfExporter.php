<?php

namespace App\Support;

use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\TeamCompetition;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class DspPdfExporter
{
    /** @var array<int, array{width: float, label: string}> */
    private const COLUMNS = [
        ['width' => 44.0, 'label' => 'No.'],
        ['width' => 210.0, 'label' => 'Nama Pemain'],
        ['width' => 112.0, 'label' => 'Posisi'],
        ['width' => 84.0, 'label' => 'No. Punggung'],
        ['width' => 65.28, 'label' => 'Status'],
    ];

    /**
     * Render a formal DSP PDF binary from saved lineup snapshots.
     *
     * @param  Collection<int, MatchLineup>  $lineups
     */
    public function render(MatchGame $match, Collection $lineups, CarbonInterface $printedAt, ?TeamCompetition $selectedTeam = null): string
    {
        $pdf = new SimplePdfDocument;
        $tz = $match->competition->event->timezone ?: 'Asia/Jakarta';
        $tzSuffix = $tz === 'Asia/Jakarta' ? ' WIB' : ' '.$tz;

        $this->drawDocumentHeader($pdf, $match, $tz, $tzSuffix);

        $teams = $selectedTeam ? collect([$selectedTeam]) : collect([
            $match->homeTeam,
            $match->awayTeam,
        ])->filter();

        foreach ($teams as $teamCompetition) {
            /** @var TeamCompetition $teamCompetition */
            $lineup = $lineups->firstWhere('team_competition_id', $teamCompetition->id);
            $this->drawTeamSection($pdf, $teamCompetition, $lineup, $tz, $tzSuffix);
        }

        $printedText = 'Dicetak: '.$printedAt->copy()->timezone($tz)->format('d/m/Y H:i:s').$tzSuffix.' · Data dari snapshot tersimpan';

        return $pdf->render($printedText);
    }

    private function drawDocumentHeader(SimplePdfDocument $pdf, MatchGame $match, string $tz, string $tzSuffix): void
    {
        $x = SimplePdfDocument::MARGIN_X;
        $width = $pdf->contentWidth();
        $top = $pdf->currentY();

        $pdf->drawFilledRect($x, $top, $width, 46.0, 0.063, 0.067, 0.078);
        $pdf->drawText($x + 14.0, $top - 21.0, 'DAFTAR SUSUNAN PEMAIN (DSP)', 15.0, true, 1.0, 1.0, 1.0);
        $pdf->drawText(
            $x + 14.0,
            $top - 36.0,
            $match->competition->event->name.' · '.$match->competition->name.' ('.$match->competition->sport->name.')',
            9.0,
            false,
            0.780,
            0.941,
            0.0,
        );
        $pdf->setY($top - 56.0);

        $homeName = $match->homeTeam?->team?->name ?: 'Belum ditetapkan';
        $awayName = $match->awayTeam?->team?->name ?: 'Belum ditetapkan';
        $scheduleText = $match->starts_at
            ? $match->starts_at->copy()->timezone($tz)->format('d/m/Y H:i').$tzSuffix
            : 'Belum ditetapkan';
        $venueText = $match->venue?->venue?->name ?: 'Belum ditetapkan';
        $matchCode = $match->match_number ?: 'Belum ditetapkan';
        $stageName = $match->stage?->name ?: 'Belum ditetapkan';

        $metaLines = [
            ['Pertandingan', $homeName.' vs '.$awayName],
            ['Nomor / Tahap', $matchCode.' · '.$stageName],
            ['Jadwal / Venue', $scheduleText.' · '.$venueText],
        ];

        $metaTop = $pdf->currentY();
        $metaHeight = 14.0 + (count($metaLines) * 15.0);
        $pdf->drawFilledRect($x, $metaTop, $width, $metaHeight, 0.953, 0.961, 0.969);
        $pdf->drawStrokeRect($x, $metaTop, $width, $metaHeight);

        $lineY = $metaTop - 16.0;
        foreach ($metaLines as [$label, $value]) {
            $pdf->drawText($x + 12.0, $lineY, $label.':', 9.0, true);
            $wrapped = $pdf->wrapText($value, 9.0, $width - 116.0);
            $pdf->drawText($x + 104.0, $lineY, $wrapped[0], 9.0, false);
            $lineY -= 15.0;
        }

        $pdf->setY($metaTop - $metaHeight - 16.0);
    }

    private function drawTeamSection(
        SimplePdfDocument $pdf,
        TeamCompetition $teamCompetition,
        ?MatchLineup $lineup,
        string $tz,
        string $tzSuffix,
    ): void {
        $teamName = $teamCompetition->team?->name ?: 'Belum ditetapkan';
        $versionMeta = $lineup
            ? 'Versi DSP '.$lineup->version.' · Diperbarui: '.($lineup->updated_at ? $lineup->updated_at->copy()->timezone($tz)->format('d/m/Y H:i').$tzSuffix : 'Belum ditetapkan')
            : 'Belum ada DSP tersimpan untuk tim ini.';

        $pdf->setHeaderCallback(function (SimplePdfDocument $doc) use ($teamName, $versionMeta, $teamCompetition): void {
            $this->drawTeamBanner($doc, $teamName.' (lanjutan)', $versionMeta, $teamCompetition);
            $this->drawTableHeader($doc);
        });

        $pdf->ensureSpace(94.0);
        $this->drawTeamBanner($pdf, $teamName, $versionMeta, $teamCompetition);

        if (! $lineup || $lineup->players->isEmpty()) {
            $x = SimplePdfDocument::MARGIN_X;
            $top = $pdf->currentY();
            $pdf->drawStrokeRect($x, $top, $pdf->contentWidth(), 26.0);
            $pdf->drawText($x + 10.0, $top - 16.0, 'Belum ada pemain tersimpan pada DSP ini.', 9.0, false, 0.357, 0.392, 0.439);
            $pdf->setY($top - 40.0);
            $pdf->setHeaderCallback(null);

            return;
        }

        $this->drawTableHeader($pdf);

        $players = $lineup->players->sort(function (MatchLineupPlayer $a, MatchLineupPlayer $b): int {
            $starterCmp = ((int) $b->is_starter) <=> ((int) $a->is_starter);
            if ($starterCmp !== 0) {
                return $starterCmp;
            }

            $seqCmp = ($a->sequence_number ?? PHP_INT_MAX) <=> ($b->sequence_number ?? PHP_INT_MAX);
            if ($seqCmp !== 0) {
                return $seqCmp;
            }

            return strnatcasecmp((string) $a->jersey_number_snapshot, (string) $b->jersey_number_snapshot);
        })->values();

        foreach ($players as $index => $player) {
            $this->drawPlayerRow($pdf, $player, $index + 1, $index % 2 === 1);
        }

        $pdf->advanceY(16.0);
        $pdf->setHeaderCallback(null);
    }

    private function drawTeamBanner(SimplePdfDocument $pdf, string $teamName, string $versionMeta, TeamCompetition $teamCompetition): void
    {
        $x = SimplePdfDocument::MARGIN_X;
        $top = $pdf->currentY();
        $logoPath = $teamCompetition->team?->logo_path;
        if ($logoPath && ! str_contains($logoPath, '..') && ! str_starts_with($logoPath, '/') && Storage::disk('public')->exists($logoPath)) {
            $data = Storage::disk('public')->get($logoPath);
            if ($data && $pdf->drawImage($x, $top, 40.0, 40.0, $data)) {
                $x += 50.0;
            }
        }
        $pdf->drawText($x, $top - 12.0, $teamName, 12.0, true);
        $pdf->drawText($x, $top - 25.0, $versionMeta, 8.5, false, 0.357, 0.392, 0.439);
        $managerLines = $pdf->wrapText('Manajer: '.($teamCompetition->team?->manager_name ?: 'Belum ditetapkan'), 9.0, SimplePdfDocument::PAGE_WIDTH - SimplePdfDocument::MARGIN_X - $x);
        foreach ($managerLines as $index => $line) {
            $pdf->drawText($x, $top - 38.0 - ($index * 12.0), $line, 9.0);
        }
        $pdf->setY($top - 48.0 - ((count($managerLines) - 1) * 12.0));
    }

    private function drawTableHeader(SimplePdfDocument $pdf): void
    {
        $x = SimplePdfDocument::MARGIN_X;
        $top = $pdf->currentY();
        $height = 22.0;

        $pdf->drawFilledRect($x, $top, $pdf->contentWidth(), $height, 0.063, 0.067, 0.078);

        $colX = $x;
        foreach (self::COLUMNS as $column) {
            $pdf->drawText($colX + 6.0, $top - 14.0, $column['label'], 8.5, true, 1.0, 1.0, 1.0);
            $colX += $column['width'];
        }

        $pdf->setY($top - $height);
    }

    private function drawPlayerRow(SimplePdfDocument $pdf, MatchLineupPlayer $player, int $rowNumber, bool $shaded): void
    {
        $cells = [
            (string) $rowNumber,
            $player->full_name_snapshot ?: 'Belum ditetapkan',
            $player->position_snapshot ?: 'Belum ditetapkan',
            $player->jersey_number_snapshot ?? '-',
            $player->is_starter ? 'Inti' : 'Cadangan',
        ];

        $wrappedColumns = [];
        $maxLines = 1;
        foreach (self::COLUMNS as $idx => $column) {
            $lines = $pdf->wrapText($cells[$idx], 9.0, $column['width'] - 12.0, $idx === 1);
            $wrappedColumns[$idx] = $lines;
            $maxLines = max($maxLines, count($lines));
        }

        $lineHeight = 12.0;
        $rowHeight = max(22.0, ($maxLines * $lineHeight) + 10.0);
        $pdf->ensureSpace($rowHeight);

        $x = SimplePdfDocument::MARGIN_X;
        $top = $pdf->currentY();

        if ($shaded) {
            $pdf->drawFilledRect($x, $top, $pdf->contentWidth(), $rowHeight, 0.969, 0.976, 0.984);
        }
        $pdf->drawStrokeRect($x, $top, $pdf->contentWidth(), $rowHeight);

        $colX = $x;
        foreach (self::COLUMNS as $idx => $column) {
            if ($idx > 0) {
                $pdf->drawLine($colX, $top, $colX, $top - $rowHeight);
            }

            $textY = $top - 14.0;
            foreach ($wrappedColumns[$idx] as $line) {
                $pdf->drawText($colX + 6.0, $textY, $line, 9.0, $idx === 4 && $player->is_starter);
                $textY -= $lineHeight;
            }

            $colX += $column['width'];
        }

        $pdf->setY($top - $rowHeight);
    }
}
