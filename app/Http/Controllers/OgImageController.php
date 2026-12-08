<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\Project;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class OgImageController extends Controller
{
    private const BACKGROUND = [8, 7, 28];

    private const INK = [242, 240, 251];

    private const MUTED = [179, 176, 207];

    private const DETAIL = [158, 155, 194];

    private const FAINT = [143, 140, 178];

    private const BRAND = [75, 63, 208];

    private const BRAND_HI = [106, 92, 255];

    private const LAVENDER = [166, 158, 255];

    private const CYAN = [69, 230, 207];

    private const ORANGE = [255, 155, 98];

    private const TEXT_RIGHT = 760;

    // Which render path produced the last image; surfaced via X-OG-Renderer so
    // a rendering failure on a server we can't SSH into is diagnosable by curl.
    private ?string $renderer = null;

    public function project(Project $project): Response
    {
        abort_unless($project->published, 404);

        return $this->respond(
            'og.v2.project.'.$project->id.'.'.($project->updated_at->timestamp ?? 0),
            fn (): array => [
                $project->name,
                $project->client_name.' - '.$project->year,
                implode('   -   ', $project->tagList()),
                Profile::current()->name,
            ],
        );
    }

    public function home(): Response
    {
        $profile = Profile::current();

        return $this->respond(
            'og.v2.home.'.$profile->updated_at?->timestamp,
            function () use ($profile): array {
                $availability = $profile->available ? 'Available for new projects' : 'Currently booked';

                return [
                    $profile->name,
                    $profile->tagline,
                    $profile->city.', Netherlands   -   '.$availability,
                    $profile->name,
                ];
            },
        );
    }

    /**
     * Cache and serve a generated OG PNG. If anything in generation fails,
     * including GD itself being unavailable, which faults before generate()'s
     * own guards, fall back to the committed static image so the endpoint
     * never 500s, and surface the cause in X-OG-Error headers (prod has no
     * SSH and hides errors, so this is how the server-side fix is diagnosed).
     *
     * The PNG is base64-encoded before caching: the database cache store on
     * prod (MySQL, utf8mb4 `value` column) rejects raw PNG bytes with a 1366
     * "Incorrect string value" error, so the value must be ASCII-safe.
     *
     * @param  \Closure(): array{string, string, string, string}  $args
     */
    private function respond(string $cacheKey, \Closure $args): Response
    {
        try {
            $encoded = Cache::rememberForever($cacheKey, fn (): string => base64_encode($this->generate(...$args())));
            $png = base64_decode($encoded);

            return response($png, 200, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=604800',
                'X-OG-Renderer' => $this->renderer ?? 'cached',
            ]);
        } catch (\Throwable $e) {
            report($e);

            $static = @file_get_contents(public_path('og-default.png'));

            return response($static === false ? '' : $static, 200, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'no-store',
                'X-OG-Renderer' => 'static',
                'X-OG-Error' => class_basename($e),
                'X-OG-Error-Message' => Str::limit($e->getMessage(), 180),
            ]);
        }
    }

    private function generate(string $title, string $subtitle, string $detail, string $owner): string
    {
        $w = 1200;
        $h = 630;
        $img = imagecreatetruecolor($w, $h);

        $ink = $this->color($img, self::INK);
        $muted = $this->color($img, self::MUTED);

        $this->drawBase($img, $title, $w, $h);

        // TrueType needs GD+FreeType and readable font files; either can fail at
        // render time (not just the capability check), so guard the actual draw
        // and degrade to bitmap, then to the bare base card, rather than 500.
        try {
            if ($this->trueTypeAvailable()) {
                $this->drawTrueTypeText($img, $title, $subtitle, $detail, $owner, $ink, $muted, $w, $h);
                $this->renderer = 'truetype';
            } else {
                $this->drawBitmapText($img, $title, $subtitle, $detail, $owner, $w, $h);
                $this->renderer = 'bitmap:no-freetype';
            }
        } catch (\Throwable $e) {
            report($e);
            $this->renderer = 'bitmap:'.class_basename($e);

            try {
                $this->drawBase($img, $title, $w, $h);
                $this->drawBitmapText($img, $title, $subtitle, $detail, $owner, $w, $h);
            } catch (\Throwable $inner) {
                report($inner);
                $this->renderer = 'base:'.class_basename($inner);
                $this->drawBase($img, $title, $w, $h);
            }
        }

        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        return $png;
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private function color(\GdImage $img, array $rgb, float $opacity = 1.0): int
    {
        $alpha = max(0, min(127, (int) round(127 * (1 - $opacity))));
        $color = imagecolorallocatealpha(
            $img,
            max(0, min(255, $rgb[0])),
            max(0, min(255, $rgb[1])),
            max(0, min(255, $rgb[2])),
            $alpha,
        );

        if ($color === false) {
            throw new \RuntimeException('Failed to allocate OG image color.');
        }

        return $color;
    }

    private function drawBase(\GdImage $img, string $title, int $w, int $h): void
    {
        imagealphablending($img, true);
        $this->drawBackdrop($img, $w, $h);
        $this->drawNetwork($img, $title, $w, $h);

        imagerectangle($img, 0, 0, $w - 1, $h - 1, $this->color($img, self::LAVENDER, 0.14));
        imagefilledrectangle($img, 0, 0, $w, 5, $this->color($img, self::BRAND_HI));
        imageline($img, 72, $h - 72, $w - 72, $h - 72, $this->color($img, self::LAVENDER, 0.28));
        $this->drawBadge($img, $w - 72 - 72, 28, 72);
    }

    /**
     * The glow and vignette are computed per pixel on a small canvas and scaled
     * up, which gives a smooth gradient for a fraction of a full-size pass.
     */
    private function drawBackdrop(\GdImage $img, int $w, int $h): void
    {
        $scale = 6;
        $sw = max(1, intdiv($w, $scale));
        $sh = max(1, intdiv($h, $scale));
        $small = imagecreatetruecolor($sw, $sh);

        for ($y = 0; $y < $sh; $y++) {
            for ($x = 0; $x < $sw; $x++) {
                $px = ($x + 0.5) * $scale;
                $py = ($y + 0.5) * $scale;

                $glow = max(0.0, 1 - hypot($px - 1080, $py - 20) / 760) ** 2 * 0.5;
                $low = max(0.0, 1 - hypot($px - 40, $py - 660) / 560) ** 2 * 0.14;
                $edge = hypot(($px / $w - 0.5) * 2, ($py / $h - 0.5) * 2);
                $shade = 1 - 0.5 * $this->smoothstep(0.55, 1.45, $edge);

                $rgb = [0, 0, 0];
                foreach ([0, 1, 2] as $i) {
                    $c = self::BACKGROUND[$i] * (1 - $glow - $low) + self::BRAND_HI[$i] * $glow + self::BRAND[$i] * $low;
                    $rgb[$i] = (int) round($c * $shade);
                }

                imagesetpixel($small, $x, $y, $this->color($small, $rgb));
            }
        }

        imagecopyresampled($img, $small, 0, 0, 0, 0, $w, $h, $sw, $sh);
    }

    private function smoothstep(float $from, float $to, float $value): float
    {
        $t = max(0.0, min(1.0, ($value - $from) / ($to - $from)));

        return $t * $t * (3 - 2 * $t);
    }

    /**
     * A node network like the site's backdrop, kept right of the text column
     * and along the bottom edge. It is drawn at twice the size on a transparent
     * layer and scaled down, because GD's own antialiasing ignores alpha.
     * Seeded from the title so a re-render of the same page is identical.
     */
    private function drawNetwork(\GdImage $img, string $title, int $w, int $h): void
    {
        $ss = 2;
        $layer = imagecreatetruecolor(max(1, $w * $ss), max(1, $h * $ss));
        imagealphablending($layer, false);
        imagefilledrectangle($layer, 0, 0, $w * $ss, $h * $ss, $this->color($layer, [0, 0, 0], 0));
        imagealphablending($layer, true);
        imagesetthickness($layer, $ss);

        $nodes = $this->networkNodes($title, $w, $h);
        $reach = 135;

        foreach ($nodes as $i => $a) {
            foreach (array_slice($nodes, $i + 1) as $b) {
                $d = hypot($a['x'] - $b['x'], $a['y'] - $b['y']);

                if ($d < $reach) {
                    $color = $this->color($layer, self::LAVENDER, 0.55 * (1 - $d / $reach));
                    imageline($layer, (int) ($a['x'] * $ss), (int) ($a['y'] * $ss), (int) ($b['x'] * $ss), (int) ($b['y'] * $ss), $color);
                }
            }
        }

        foreach ($nodes as $node) {
            $x = (int) ($node['x'] * $ss);
            $y = (int) ($node['y'] * $ss);
            $size = (int) round($node['r'] * 2 * $ss);

            if ($node['kind'] !== 'dot') {
                $halo = $node['kind'] === 'hub' ? self::LAVENDER : ($node['kind'] === 'cyan' ? self::CYAN : self::ORANGE);
                imagefilledellipse($layer, $x, $y, $size * 3, $size * 3, $this->color($layer, $halo, 0.2));
            }

            $fill = match ($node['kind']) {
                'cyan' => $this->color($layer, self::CYAN),
                'orange' => $this->color($layer, self::ORANGE),
                'hub' => $this->color($layer, [220, 216, 255], 0.95),
                default => $this->color($layer, [190, 186, 255], 0.8),
            };
            imagefilledellipse($layer, $x, $y, $size, $size, $fill);
        }

        imagecopyresampled($img, $layer, 0, 0, 0, 0, $w, $h, $w * $ss, $h * $ss);
    }

    /**
     * @return list<array{x: float, y: float, r: float, kind: string}>
     */
    private function networkNodes(string $title, int $w, int $h): array
    {
        mt_srand(crc32($title));
        $rand = fn (float $min, float $max): float => $min + (mt_rand() / mt_getrandmax()) * ($max - $min);

        // Jittered grid cells rather than free random points, so the network
        // spreads evenly instead of clumping; cells thin out towards the text.
        $left = self::TEXT_RIGHT + 90;
        $cell = 72;
        $nodes = [];

        for ($cy = 0; $cy * $cell < $h; $cy++) {
            for ($cx = 0; $left + $cx * $cell < $w; $cx++) {
                $x = $left + ($cx + $rand(0.15, 0.85)) * $cell;
                $keep = 0.35 + 0.65 * min(1.0, ($x - $left) / ($w - $left) * 1.6);

                if ($rand(0, 1) < $keep) {
                    $nodes[] = ['x' => $x, 'y' => ($cy + $rand(0.15, 0.85)) * $cell, 'r' => $rand(1.3, 2.3), 'kind' => 'dot'];
                }
            }
        }

        for ($x = 360; $x < $left; $x += $rand(52, 80)) {
            $nodes[] = ['x' => $x, 'y' => $rand($h - 26, $h - 8), 'r' => $rand(1.2, 1.9), 'kind' => 'dot'];
        }

        $right = array_keys(array_filter($nodes, fn (array $node): bool => $node['x'] > $left + 60 && $node['y'] > 120 && $node['y'] < $h - 40));
        shuffle($right);
        $accents = array_flip(array_slice($right, 0, 7));

        $nodes = array_map(function (array $node, int $index) use ($accents, $rand): array {
            $n = $accents[$index] ?? null;

            if ($n === null) {
                return $node;
            }

            $kind = match ($n) {
                0 => 'cyan',
                1 => 'orange',
                default => 'hub',
            };

            return [...$node, 'kind' => $kind, 'r' => $n < 2 ? 3.4 : $rand(2.8, 3.6)];
        }, $nodes, array_keys($nodes));

        mt_srand();

        return $nodes;
    }

    private function drawBadge(\GdImage $img, int $x, int $y, int $size): void
    {
        $badge = @imagecreatefrompng(public_path('icon-512.png'));

        if ($badge === false) {
            return;
        }

        imagealphablending($img, true);
        imagecopyresampled($img, $badge, $x, $y, 0, 0, $size, $size, imagesx($badge), imagesy($badge));
    }

    /**
     * TrueType text needs GD compiled with FreeType and the shipped .ttf files
     * readable on disk. When the capability check passes but a draw still throws
     * at runtime, generate() catches it and degrades to bitmap.
     */
    protected function trueTypeAvailable(): bool
    {
        return function_exists('imagettftext')
            && function_exists('imagettfbbox')
            && ((gd_info()['FreeType Support'] ?? false) === true);
    }

    protected function drawTrueTypeText(\GdImage $img, string $title, string $subtitle, string $detail, string $owner, int $ink, int $soft, int $w, int $h): void
    {
        $display = resource_path('fonts/SpaceGrotesk-Bold.ttf');
        $body = resource_path('fonts/Inter-Regular.ttf');
        $bodyBold = resource_path('fonts/Inter-Bold.ttf');
        $marginX = 72;
        $maxWidth = self::TEXT_RIGHT - $marginX;

        imagettftext($img, 15, 0, $marginX, 62, $this->color($img, self::CYAN), $bodyBold, '> '.strtoupper($owner));

        $titleSize = 50;
        $titleLeading = 64;
        $lines = $this->wrapText($title, $titleSize, $display, $maxWidth);

        if (count($lines) > 3) {
            $titleSize = 40;
            $titleLeading = 52;
            $lines = $this->wrapText($title, $titleSize, $display, $maxWidth);
        }

        $y = 236 - (min(count($lines), 3) - 1) * 26;
        foreach ($lines as $lineText) {
            imagettftext($img, $titleSize, 0, $marginX, $y, $ink, $display, $lineText);
            $y += $titleLeading;
        }

        $y += 8;
        imagettftext($img, 26, 0, $marginX, $y, $soft, $body, $this->fitText($subtitle, 26, $body, $maxWidth));

        $y += 44;
        imagettftext($img, 20, 0, $marginX, $y, $this->color($img, self::DETAIL), $body, $this->fitText($detail, 20, $body, $maxWidth));

        imagettftext($img, 16, 0, $marginX, $h - 40, $this->color($img, self::FAINT), $body, route('home'));
    }

    /**
     * Degraded rendering for GD builds without FreeType: built-in bitmap fonts
     * (imagestring), with the title scaled up for legibility. Keeps link
     * previews working with real per-page text instead of a hard 500.
     */
    private function drawBitmapText(\GdImage $img, string $title, string $subtitle, string $detail, string $owner, int $w, int $h): void
    {
        $marginX = 72;
        $font = 5;

        imagestring($img, $font, $marginX, 46, '> '.strtoupper($owner), $this->color($img, self::CYAN));

        $scale = 4;
        $charsPerLine = (int) floor((self::TEXT_RIGHT - $marginX) / (imagefontwidth($font) * $scale));
        $lineHeight = imagefontheight($font) * $scale + 12;
        $y = 200;
        foreach (explode("\n", wordwrap($title, max(1, $charsPerLine), "\n", true)) as $lineText) {
            $this->drawScaledString($img, $lineText, $marginX, $y, $scale);
            $y += $lineHeight;
        }

        $y += 12;
        imagestring($img, $font, $marginX, $y, $subtitle, $this->color($img, self::MUTED));
        imagestring($img, $font, $marginX, $y + 28, $detail, $this->color($img, self::DETAIL));

        imagestring($img, $font, $marginX, $h - 52, route('home'), $this->color($img, self::FAINT));
    }

    private function drawScaledString(\GdImage $img, string $text, int $x, int $y, int $scale): void
    {
        if ($text === '') {
            return;
        }

        $font = 5;
        $srcW = max(1, imagefontwidth($font) * strlen($text));
        $srcH = max(1, imagefontheight($font));

        // A transparent canvas, so the scaled glyphs sit on the backdrop's
        // gradient instead of a flat box.
        $tmp = imagecreatetruecolor($srcW, $srcH);
        imagealphablending($tmp, false);
        imagesavealpha($tmp, true);
        imagefilledrectangle($tmp, 0, 0, $srcW, $srcH, $this->color($tmp, self::INK, 0));
        imagestring($tmp, $font, 0, 0, $text, $this->color($tmp, self::INK));

        imagealphablending($img, true);
        imagecopyresampled($img, $tmp, $x, $y, 0, 0, $srcW * $scale, $srcH * $scale, $srcW, $srcH);
        imagedestroy($tmp);
    }

    private function fitText(string $text, float $size, string $font, int $maxWidth): string
    {
        if ($this->textWidth($text, $size, $font) <= $maxWidth) {
            return $text;
        }

        $words = explode(' ', $text);

        while (count($words) > 1) {
            array_pop($words);
            $trial = rtrim(implode(' ', $words), ' -,').'...';

            if ($this->textWidth($trial, $size, $font) <= $maxWidth) {
                return $trial;
            }
        }

        return $text;
    }

    /**
     * Word-wrap to a maximum pixel width for the given TrueType font/size.
     *
     * @return array<int, string>
     */
    private function wrapText(string $text, float $size, string $font, int $maxWidth): array
    {
        $lines = [];
        $current = '';

        foreach (explode(' ', $text) as $word) {
            $trial = $current === '' ? $word : $current.' '.$word;

            if ($current !== '' && $this->textWidth($trial, $size, $font) > $maxWidth) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $trial;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    private function textWidth(string $text, float $size, string $font): int
    {
        $box = imagettfbbox($size, 0, $font, $text);

        if ($box === false) {
            return 0;
        }

        $right = $box[2] ?? 0;
        $left = $box[0] ?? 0;

        return abs((is_numeric($right) ? (int) $right : 0) - (is_numeric($left) ? (int) $left : 0));
    }
}
