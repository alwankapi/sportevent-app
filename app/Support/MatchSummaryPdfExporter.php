<?php

namespace App\Support;

use App\Models\MatchSummary;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class MatchSummaryPdfExporter
{
    public function html(MatchSummary $summary, bool $printPreview = false): string
    {
        $font = '/usr/share/fonts/truetype/ubuntu/Ubuntu[wdth,wght].ttf';
        $license = '/usr/share/doc/fonts-ubuntu/copyright';
        $embedFont = is_readable($font) && is_readable($license);

        return view('admin.matches.summary-poc', [
            'printNonce' => $printPreview ? base64_encode(random_bytes(18)) : null,
            'data' => $summary->snapshot,
            'officials' => MatchSummarySnapshotBuilder::officialRows($summary->snapshot['officials']),
            'roleLabels' => MatchSummarySnapshotBuilder::SHORT_ROLES,
            'isDraft' => $summary->status !== 'final',
            'font' => $embedFont ? base64_encode(File::get($font)) : null,
            'fontLicense' => $embedFont ? File::get($license) : null,
            'leagueLogo' => MatchSummaryLogos::dataUri($summary->match->competition->event, 'league'),
            'sponsorLogo' => MatchSummaryLogos::dataUri($summary->match->competition->event, 'sponsor'),
        ])->render();
    }

    public function render(MatchSummary $summary, string $directory): ?string
    {
        $browser = $this->browser();
        if ($browser === null) {
            return null;
        }
        $scratch = $directory.'/match-summary-'.bin2hex(random_bytes(8));
        if (! File::makeDirectory($scratch, 0700)) {
            throw new RuntimeException('Direktori sementara PDF tidak dapat dibuat.');
        }
        $prefix = $scratch.'/summary';
        try {
            File::put($prefix.'.html', $this->html($summary));
            $process = new Process([
                $browser, '--headless', '--disable-gpu', '--disable-background-networking',
                '--user-data-dir='.$scratch.'/profile',
                '--no-pdf-header-footer', '--no-first-run', '--disable-extensions',
                '--print-to-pdf='.$prefix.'.pdf', 'file://'.$prefix.'.html',
            ]);
            $process->setTimeout(30)->mustRun();
            $pdf = File::get($prefix.'.pdf');
            if (! str_starts_with($pdf, '%PDF-')) {
                throw new RuntimeException('Browser tidak menghasilkan PDF yang valid.');
            }

            return $pdf;
        } finally {
            File::deleteDirectory($scratch);
        }
    }

    private function browser(): ?string
    {
        foreach ([
            '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
            '/Applications/Chromium.app/Contents/MacOS/Chromium',
        ] as $path) {
            if (is_executable($path)) {
                return $path;
            }
        }

        $finder = new ExecutableFinder;

        return $finder->find('google-chrome') ?? $finder->find('chromium') ?? $finder->find('chromium-browser');
    }
}
