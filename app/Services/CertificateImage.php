<?php

namespace App\Services;

use App\Models\Certificate;
use Illuminate\Support\Facades\Storage;

/**
 * Draws an issued certificate as a PNG, the same sheet as the print layout of
 * certificates/show.blade.php (same proportions, type and wording). A picture file
 * downloads the same way on every phone and browser, where the print dialog does not.
 *
 * Every size is a multiple of $u, one hundredth of the width, like the print CSS.
 * Text that would not fit above the footer is set smaller until it does, so nothing
 * is ever cut off.
 */
class CertificateImage
{
    public const WIDTH = 2400;
    public const RATIO = 1.55;
    /** Photos above this many pixels are left out instead of exhausting memory. */
    private const MAX_PHOTO_PIXELS = 26_000_000;

    private \GdImage $im;
    private float $u;
    private array $ink = [];

    public function png(Certificate $certificate): string
    {
        $im = $this->render($certificate);
        ob_start();
        imagepng($im, null, 6);
        $png = ob_get_clean();
        imagedestroy($im);

        return $png;
    }

    /**
     * One A4 landscape page holding the sheet as a JPEG. Written by hand (a PDF with
     * one picture is a few fixed objects), so no PDF library is needed.
     */
    public function pdf(Certificate $certificate): string
    {
        $im = $this->render($certificate);
        [$w, $h] = [imagesx($im), imagesy($im)];
        ob_start();
        imagejpeg($im, null, 93);
        $jpeg = ob_get_clean();
        imagedestroy($im);

        [$pageW, $pageH, $margin] = [841.89, 595.28, 22.68]; // points; 8 mm margin
        $scale = min(($pageW - 2 * $margin) / $w, ($pageH - 2 * $margin) / $h);
        $content = sprintf('q %.2F 0 0 %.2F %.2F %.2F cm /Im0 Do Q', $w * $scale, $h * $scale, ($pageW - $w * $scale) / 2, ($pageH - $h * $scale) / 2);
        $title = '(' . preg_replace('/[^\x20-\x7E]|[()\\\\]/', '', 'Sertifikat pendakian ' . $certificate->code) . ')';

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /XObject << /Im0 4 0 R >> >> /Contents 5 0 R >>', $pageW, $pageH),
            sprintf("<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream", $w, $h, strlen($jpeg), $jpeg),
            sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($content), $content),
            '<< /Title ' . $title . ' /Producer (RuteStrip) >>',
        ];

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref' . "\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf . 'trailer' . "\n<< /Size " . (count($objects) + 1) . ' /Root 1 0 R /Info 6 0 R >>' . "\nstartxref\n" . $xref . "\n%%EOF\n";
    }

    private function render(Certificate $certificate): \GdImage
    {
        $w = self::WIDTH;
        $h = (int) round($w / self::RATIO);
        $this->u = $u = $w / 100;
        $this->im = $im = imagecreatetruecolor($w, $h);
        imagealphablending($im, true);
        foreach (['paper' => '#fbfaf5', 'z9' => '#053b30', 'z7' => '#047857', 'ink' => '#14261f', 'muted' => '#4b5d55', 'line' => '#dcd8c9', 'white' => '#ffffff'] as $name => $hex) {
            $this->ink[$name] = imagecolorallocate($im, ...sscanf($hex, '#%02x%02x%02x'));
        }

        // Sheet: thick frame, then a thin line inside it.
        imagefilledrectangle($im, 0, 0, $w, $h, $this->ink['z9']);
        $b = (int) round($u * 1.05);
        imagefilledrectangle($im, $b, $b, $w - $b - 1, $h - $b - 1, $this->ink['paper']);
        $o = (int) round($u * 1.95);
        imagesetthickness($im, max(2, (int) round($u * .12)));
        imagerectangle($im, $o, $o, $w - $o - 1, $h - $o - 1, $this->ink['z9']);

        $left = (int) round($u * 4.4);
        $right = $w - $left;
        $top = (int) round($u * 3.4);
        $bottom = $h - $top;

        $bodyTop = $this->header($certificate, $left, $right, $top);
        $bodyBottom = $this->footer($certificate, $left, $right, $bottom);
        $this->body($certificate, $left, $right, (int) ($bodyTop + $u * 1.4), (int) ($bodyBottom - $u * 1.3));

        return $im;
    }

    private function header(Certificate $c, int $left, int $right, int $top): int
    {
        $u = $this->u;
        $size = (int) round($u * 4);
        $logo = public_path('images/icons/icon-192.png');
        if (is_file($logo) && ($icon = @imagecreatefrompng($logo))) {
            imagecopyresampled($this->im, $icon, $left, $top, 0, 0, $size, $size, imagesx($icon), imagesy($icon));
            imagedestroy($icon);
        }
        $this->text('RuteStrip', 'display', $u * 2.8, $left + $size + $u * 1, $top + $size / 2 + $u * 1.0, 'z9');

        $label = __('Kode sertifikat');
        $this->text($label, 'regular', $u * 1.25, $right - $this->width($label, 'regular', $u * 1.25), $top + $u * 1.35, 'muted');
        $this->text($c->code, 'bold', $u * 1.25, $right - $this->width($c->code, 'bold', $u * 1.25), $top + $u * 3.3, 'z9');

        return $top + $size;
    }

    /** Draws the footer upwards from $bottom and returns where it starts. */
    private function footer(Certificate $c, int $left, int $right, int $bottom): int
    {
        $u = $this->u;
        $size = $u * 1.1;
        $lineH = $size * 1.45;
        $lines = $this->wrap(__('Diterbitkan RuteStrip pada :date, berdasarkan foto pendakian yang dikirim pendaki dan ditinjau admin. Kenang-kenangan, bukan dokumen resmi pengelola gunung.', [
            'date' => $c->reviewed_at?->translatedFormat('j F Y'),
        ]), 'regular', $size, $right - $left);
        $check = __('Cek keaslian') . ': ';
        $shown = preg_replace('#^https?://#', '', route('certificates.show', $c));

        $height = (count($lines) + 1) * $lineH + $u * .4;
        $y = $bottom - $height;
        $ruleY = (int) ($y - $u * .9);
        imagesetthickness($this->im, max(1, (int) round($u * .06)));
        imageline($this->im, $left, $ruleY, $right, $ruleY, $this->ink['line']);

        $baseline = $y + $size;
        foreach ($lines as $line) {
            $this->text($line, 'regular', $size, $left, $baseline, 'muted');
            $baseline += $lineH;
        }
        $baseline += $u * .3;
        $this->text($check, 'regular', $size, $left, $baseline, 'muted');
        $this->text($shown, 'semi', $size, $left + $this->width($check, 'regular', $size), $baseline, 'z9');

        return $ruleY;
    }

    private function body(Certificate $c, int $left, int $right, int $top, int $bottom): void
    {
        $u = $this->u;
        $photo = $c->photo_public ? $this->photo($c) : null;
        $gap = $u * 3.2;
        $textW = $photo ? (int) (($right - $left - $gap) * 7 / 12) : $right - $left;

        if ($photo) {
            $boxW = $right - $left - $gap - $textW;
            $boxH = min($bottom - $top, $u * 36);
            $frame = $u * .4;
            $scale = min(($boxW - 2 * $frame) / imagesx($photo), ($boxH - 2 * $frame) / imagesy($photo));
            $pw = (int) round(imagesx($photo) * $scale);
            $ph = (int) round(imagesy($photo) * $scale);
            $px = (int) round($left + $textW + $gap + ($boxW - $pw) / 2);
            $py = (int) round($top + ($bottom - $top - $ph) / 2);
            imagefilledrectangle($this->im, (int) ($px - $frame - 2), (int) ($py - $frame - 2), (int) ($px + $pw + $frame + 1), (int) ($py + $ph + $frame + 1), $this->ink['line']);
            imagefilledrectangle($this->im, (int) ($px - $frame), (int) ($py - $frame), (int) ($px + $pw + $frame - 1), (int) ($py + $ph + $frame - 1), $this->ink['white']);
            imagecopyresampled($this->im, $photo, $px, $py, 0, 0, $pw, $ph, imagesx($photo), imagesy($photo));
            imagedestroy($photo);
        }

        // Lay the text out, smaller each round until it fits the height it has.
        for ($k = 1.0; ; $k -= .07) {
            $blocks = $this->blocks($c, $textW, $k);
            $height = array_sum(array_map(fn ($b) => $b['space'] + $b['height'], $blocks));
            if ($height <= $bottom - $top || $k <= .45) {
                break;
            }
        }

        $y = $top + max(0, ($bottom - $top - $height) / 2);
        foreach ($blocks as $block) {
            $y += $block['space'];
            ($block['draw'])($left, $y);
            $y += $block['height'];
        }
    }

    /** @return list<array{space: float, height: float, draw: \Closure}> */
    private function blocks(Certificate $c, int $width, float $k): array
    {
        $u = $this->u * $k;
        $route = $c->route;
        $isEn = app()->getLocale() === 'en';
        $n = fn ($v, $d = 0) => number_format((float) $v, $d, $isEn ? '.' : ',', $isEn ? ',' : '.');
        $blocks = [];

        $lines = function (string $text, string $font, float $size, string $color, float $space, float $lead = 1.2, float $indent = 0) use (&$blocks, $width) {
            $rows = $this->wrap($text, $font, $size, $width - $indent);
            $blocks[] = [
                'space' => $space,
                'height' => count($rows) * $size * $lead,
                'draw' => function ($x, $y) use ($rows, $font, $size, $color, $lead, $indent) {
                    foreach ($rows as $i => $row) {
                        $this->text($row, $font, $size, $x + $indent, $y + $size * ($i * $lead + .92), $color);
                    }
                    if ($indent > 0) { // quote bar
                        imagefilledrectangle($this->im, (int) $x, (int) $y, (int) ($x + $indent * .27), (int) ($y + count($rows) * $size * $lead), $this->ink['z7']);
                    }
                },
            ];
        };

        $up = fn (string $s) => mb_strtoupper($s);
        $lines($up(__('Sertifikat pendakian')), 'display', $u * 2.2, 'z7', 0, 1.0);
        $lines(__('Diberikan kepada'), 'regular', $u * 1.45, 'muted', $u * 1.3, 1.35);
        $lines($up($c->hiker_name), 'display', $u * 5, 'z9', $u * .2, .98);
        $lines(__('yang telah mendaki'), 'regular', $u * 1.45, 'muted', $u * 1.0, 1.35);
        $lines($up($c->route_name), 'display', $u * 2.6, 'ink', $u * .2, 1.02);
        $lines(__('pada :date', ['date' => $c->hiked_on->translatedFormat('j F Y')]) . ($c->team_name ? ', ' . __('bersama :team', ['team' => $c->team_name]) : ''), 'regular', $u * 1.65, 'ink', $u * .9, 1.4);
        if ($c->quote) {
            $lines("\u{201C}" . $c->quote . "\u{201D}", 'regular', $u * 1.6, 'ink', $u * 1.1, 1.35, $u * 1.3);
        }

        $stats = array_filter([
            $c->summit_elevation_m ? [__('Ketinggian puncak'), $n($c->summit_elevation_m) . ' mdpl'] : null,
            $route?->distance_km ? [__('Panjang jalur'), $n($route->distance_km, 1) . ' km'] : null,
            $route?->elevation_gain_m ? [__('Total tanjakan'), $n($route->elevation_gain_m) . ' m'] : null,
        ]);
        if ($stats) {
            $blocks[] = [
                'space' => $u * 1.7,
                'height' => $u * (1 + 1.25 * 1.4 + 2.7 * 1.05),
                'draw' => function ($x, $y) use ($stats, $u, $width) {
                    imagesetthickness($this->im, max(1, (int) round($this->u * .06)));
                    imageline($this->im, (int) $x, (int) $y, (int) ($x + $width), (int) $y, $this->ink['line']);
                    $cx = $x;
                    foreach ($stats as [$label, $value]) {
                        $this->text($label, 'regular', $u * 1.25, $cx, $y + $u * (1 + 1.25), 'muted');
                        $this->text($value, 'display', $u * 2.7, $cx, $y + $u * (1 + 1.25 * 1.4 + 2.7 * .92), 'z9');
                        $cx += max($this->width($label, 'regular', $u * 1.25), $this->width($value, 'display', $u * 2.7)) + $u * 2.8;
                    }
                },
            ];
        }

        return $blocks;
    }

    /** The hiker's photo, turned upright; null when it is missing, unreadable or too large. */
    private function photo(Certificate $c): ?\GdImage
    {
        $disk = Storage::disk('public');
        if (! $c->photo_path || ! $disk->exists($c->photo_path)) {
            return null;
        }
        $path = $disk->path($c->photo_path);
        $info = @getimagesize($path);
        if (! $info || $info[0] * $info[1] > self::MAX_PHOTO_PIXELS) {
            return null;
        }
        $image = @imagecreatefromstring((string) file_get_contents($path));
        if (! $image) {
            return null;
        }

        $turn = [3 => 180, 6 => -90, 8 => 90];
        $orientation = $info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        if (isset($turn[$orientation]) && ($rotated = imagerotate($image, $turn[$orientation], 0))) {
            imagedestroy($image);
            $image = $rotated;
        }

        return $image;
    }

    private function font(string $name): string
    {
        return resource_path('fonts/' . ['display' => 'BarlowCondensed-700', 'regular' => 'Inter-400', 'semi' => 'Inter-600', 'bold' => 'Inter-700'][$name] . '.ttf');
    }

    /** GD takes points at 96 dpi; sizes here are pixels. */
    private function text(string $text, string $font, float $px, float $x, float $baseline, string $color): void
    {
        imagettftext($this->im, $px * .75, 0, (int) round($x), (int) round($baseline), $this->ink[$color], $this->font($font), $text);
    }

    private function width(string $text, string $font, float $px): float
    {
        $box = imagettfbbox($px * .75, 0, $this->font($font), $text);

        return $box ? abs($box[2] - $box[0]) : 0.0;
    }

    /** @return list<string> */
    private function wrap(string $text, string $font, float $px, float $width): array
    {
        $rows = [];
        $row = '';
        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            // A single word wider than the line is broken between characters.
            while ($this->width($word, $font, $px) > $width && mb_strlen($word) > 1) {
                $cut = mb_strlen($word) - 1;
                while ($cut > 1 && $this->width(mb_substr($word, 0, $cut), $font, $px) > $width) {
                    $cut--;
                }
                if ($row !== '') {
                    $rows[] = $row;
                    $row = '';
                }
                $rows[] = mb_substr($word, 0, $cut);
                $word = mb_substr($word, $cut);
            }
            $try = $row === '' ? $word : $row . ' ' . $word;
            if ($row !== '' && $this->width($try, $font, $px) > $width) {
                $rows[] = $row;
                $row = $word;
            } else {
                $row = $try;
            }
        }
        if ($row !== '') {
            $rows[] = $row;
        }

        return $rows ?: [''];
    }
}
