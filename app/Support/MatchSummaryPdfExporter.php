<?php

namespace App\Support;

use App\Models\MatchSummary;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

/** Local POC only: requires Chrome, Ubuntu font and a caller-owned scratch directory. */
class MatchSummaryPdfExporter
{
    public function html(MatchSummary $summary): string
    {
        $font = '/usr/share/fonts/truetype/ubuntu/Ubuntu[wdth,wght].ttf';
        $license = '/usr/share/doc/fonts-ubuntu/copyright';
        if (! is_readable($font) || ! is_readable($license)) {
            throw new RuntimeException('POC requires local Ubuntu font and its copyright file.');
        }

        return view('admin.matches.summary-poc', [
            'data' => $summary->snapshot,
            'officials' => MatchSummarySnapshotBuilder::officialRows($summary->snapshot['officials']),
            'roleLabels' => MatchSummarySnapshotBuilder::SHORT_ROLES,
            'isDraft' => $summary->status !== 'final',
            'font' => base64_encode(File::get($font)),
            'fontLicense' => File::get($license),
            'leagueLogo' => MatchSummaryLogos::dataUri($summary->match->competition->event, 'league'),
            'sponsorLogo' => MatchSummaryLogos::dataUri($summary->match->competition->event, 'sponsor'),
        ])->render();
    }

    public function render(MatchSummary $summary, string $directory): string
    {
        if (! is_executable('/usr/bin/google-chrome')) {
            throw new RuntimeException('POC requires /usr/bin/google-chrome. Deployment runtime is not configured.');
        }
        if (! is_dir($directory) || ! is_writable($directory)) {
            throw new RuntimeException('POC requires an existing writable scratch directory.');
        }
        $prefix = $directory.'/match-summary-'.bin2hex(random_bytes(8));
        try {
            File::put($prefix.'.html', $this->html($summary));
            $process = new Process([
                '/usr/bin/google-chrome', '--headless', '--disable-gpu', '--disable-background-networking',
                '--no-pdf-header-footer', '--no-first-run', '--disable-extensions',
                '--print-to-pdf='.$prefix.'.pdf', 'file://'.$prefix.'.html',
            ]);
            $process->setTimeout(30)->mustRun();
            if (! is_file($prefix.'.pdf')) {
                throw new RuntimeException('Chrome did not produce the requested PDF.');
            }

            return File::get($prefix.'.pdf');
        } finally {
            File::delete([$prefix.'.html', $prefix.'.pdf']);
        }
    }
}
