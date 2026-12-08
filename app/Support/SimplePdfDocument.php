<?php

namespace App\Support;

/**
 * Minimal dependency-free A4 PDF 1.4 document writer using Type1 Helvetica fonts.
 */
class SimplePdfDocument
{
    public const PAGE_WIDTH = 595.28;

    public const PAGE_HEIGHT = 841.89;

    public const MARGIN_X = 40.0;

    public const MARGIN_TOP = 42.0;

    public const MARGIN_BOTTOM = 46.0;

    /** @var array<int, string> */
    private array $pages = [];

    private string $currentStream = '';

    private float $cursorY = self::PAGE_HEIGHT - self::MARGIN_TOP;

    /** @var ?callable */
    private $headerCallback = null;

    /** @var array<int, array{id: int, data: string, width: int, height: int}> */
    private array $images = [];

    private int $nextImageId = 1;

    public function __construct()
    {
        $this->addPage();
    }

    public function setHeaderCallback(?callable $callback): void
    {
        $this->headerCallback = $callback;
    }

    public function contentWidth(): float
    {
        return self::PAGE_WIDTH - (self::MARGIN_X * 2);
    }

    public function currentY(): float
    {
        return $this->cursorY;
    }

    public function setY(float $y): void
    {
        $this->cursorY = $y;
    }

    public function advanceY(float $delta): void
    {
        $this->cursorY -= $delta;
    }

    public function ensureSpace(float $requiredHeight): bool
    {
        if ($this->cursorY - $requiredHeight >= self::MARGIN_BOTTOM) {
            return false;
        }

        $this->addPage();

        if ($this->headerCallback !== null) {
            ($this->headerCallback)($this);
        }

        return true;
    }

    public function addPage(): void
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
        }

        $this->currentStream = '';
        $this->cursorY = self::PAGE_HEIGHT - self::MARGIN_TOP;
    }

    public function drawFilledRect(float $x, float $topY, float $width, float $height, float $r, float $g, float $b): void
    {
        $bottomY = $topY - $height;
        $this->currentStream .= sprintf(
            "q %.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f Q\n",
            $r,
            $g,
            $b,
            $x,
            $bottomY,
            $width,
            $height,
        );
    }

    public function drawStrokeRect(float $x, float $topY, float $width, float $height, float $lineWidth = 0.6, float $r = 0.867, float $g = 0.882, float $b = 0.902): void
    {
        $bottomY = $topY - $height;
        $this->currentStream .= sprintf(
            "q %.2f w %.3f %.3f %.3f RG %.2f %.2f %.2f %.2f re S Q\n",
            $lineWidth,
            $r,
            $g,
            $b,
            $x,
            $bottomY,
            $width,
            $height,
        );
    }

    public function drawLine(float $x1, float $y1, float $x2, float $y2, float $lineWidth = 0.6, float $r = 0.867, float $g = 0.882, float $b = 0.902): void
    {
        $this->currentStream .= sprintf(
            "q %.2f w %.3f %.3f %.3f RG %.2f %.2f m %.2f %.2f l S Q\n",
            $lineWidth,
            $r,
            $g,
            $b,
            $x1,
            $y1,
            $x2,
            $y2,
        );
    }

    public function drawText(
        float $x,
        float $y,
        string $text,
        float $fontSize = 10.0,
        bool $bold = false,
        float $r = 0.063,
        float $g = 0.067,
        float $b = 0.078,
    ): void {
        $font = $bold ? '/F2' : '/F1';
        $encoded = $this->escapePdfText($text);

        $this->currentStream .= sprintf(
            "BT %s %.2f Tf %.3f %.3f %.3f rg 1 0 0 1 %.2f %.2f Tm (%s) Tj ET\n",
            $font,
            $fontSize,
            $r,
            $g,
            $b,
            $x,
            $y,
            $encoded,
        );
    }

    /** Draw supported raster bytes inside a box, preserving aspect ratio. */
    public function drawImage(float $x, float $y, float $width, float $height, string $raw): bool
    {
        if (! function_exists('imagecreatefromstring') || strlen($raw) > 5 * 1024 * 1024) {
            return false;
        }

        $size = @getimagesizefromstring($raw);
        if (! $size || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $size[0] * $size[1] > 16000000) {
            return false;
        }

        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            return false;
        }

        $scale = min($width / $size[0], $height / $size[1]);
        $width = $size[0] * $scale;
        $height = $size[1] * $scale;
        $pixelWidth = max(1, (int) round($width * 3));
        $pixelHeight = max(1, (int) round($height * 3));
        $image = imagecreatetruecolor($pixelWidth, $pixelHeight);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $pixelWidth, $pixelHeight, $size[0], $size[1]);
        ob_start();
        imagejpeg($image, null, 90);
        $data = ob_get_clean();
        imagedestroy($source);
        imagedestroy($image);

        $id = $this->nextImageId++;
        $this->images[] = ['id' => $id, 'data' => $data, 'width' => $pixelWidth, 'height' => $pixelHeight];
        $this->currentStream .= sprintf("q %.2f 0 0 %.2f %.2f %.2f cm /Im%d Do Q\n", $width, $height, $x, $y - $height, $id);

        return true;
    }

    /**
     * Wrap text into lines fitting within the given point width.
     *
     * @return array<int, string>
     */
    public function wrapText(string $text, float $fontSize, float $maxWidth, bool $bold = false): array
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
        if ($normalized === '') {
            return [''];
        }

        $avgCharWidth = $fontSize * ($bold ? 0.54 : 0.50);
        $maxChars = max(4, (int) floor($maxWidth / $avgCharWidth));

        $lines = [];
        $words = explode(' ', $normalized);
        $current = '';

        foreach ($words as $word) {
            if (mb_strlen($word) > $maxChars) {
                if ($current !== '') {
                    $lines[] = $current;
                    $current = '';
                }
                foreach (mb_str_split($word, $maxChars) as $chunk) {
                    $lines[] = $chunk;
                }

                continue;
            }

            $candidate = $current === '' ? $word : $current.' '.$word;
            if (mb_strlen($candidate) <= $maxChars) {
                $current = $candidate;
            } else {
                $lines[] = $current;
                $current = $word;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    public function render(string $footerText = ''): string
    {
        $allPages = $this->pages;
        if ($this->currentStream !== '') {
            $allPages[] = $this->currentStream;
        }

        $totalPages = count($allPages);
        foreach ($allPages as $index => &$stream) {
            $pageLabel = sprintf('Halaman %d dari %d', $index + 1, $totalPages);
            $footerLine = $footerText !== '' ? $footerText.'  |  '.$pageLabel : $pageLabel;
            $stream .= sprintf(
                "q 0.50 w 0.867 0.882 0.902 RG %.2f 32.00 m %.2f 32.00 l S Q\n",
                self::MARGIN_X,
                self::PAGE_WIDTH - self::MARGIN_X,
            );
            $stream .= sprintf(
                "BT /F1 8.00 Tf 0.357 0.392 0.439 rg 1 0 0 1 %.2f 20.00 Tm (%s) Tj ET\n",
                self::MARGIN_X,
                $this->escapePdfText($footerLine),
            );
        }
        unset($stream);

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $pageObjectIds = [];
        $nextId = 5;
        $imageResources = '';
        foreach ($this->images as $image) {
            $imageObjectId = $nextId++;
            $imageResources .= '/Im'.$image['id'].' '.$imageObjectId.' 0 R ';
            $objects[$imageObjectId] = sprintf('<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>', $image['width'], $image['height'], strlen($image['data']))."\nstream\n".$image['data']."\nendstream";
        }
        foreach ($allPages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageObjectIds[] = $pageId;

            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << %s >> >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $imageResources,
                $contentId,
            );
        }

        $kids = implode(' ', array_map(fn (int $id): string => $id.' 0 R', $pageObjectIds));
        $objects[2] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', $kids, count($pageObjectIds));

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 ".$count."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size ".$count." /Root 1 0 R >>\n";
        $pdf .= "startxref\n".$xrefOffset."\n%%EOF\n";

        return $pdf;
    }

    private function escapePdfText(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
        }

        return strtr($converted, [
            '\\' => '\\\\',
            '(' => '\\(',
            ')' => '\\)',
            "\r" => ' ',
            "\n" => ' ',
        ]);
    }
}
