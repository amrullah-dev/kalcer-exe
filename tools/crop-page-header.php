<?php
declare(strict_types=1);

/**
 * Removes the title header from a finished comic page by cropping everything
 * above the first panel frame (detected as the first row that is mostly the
 * brand red #D94126), keeping a small top margin.
 *
 * Usage: php tools/crop-page-header.php <src.jpg|png|webp> <dst.webp> [margin=40]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

[$_, $src, $dst] = $argv + [null, null, null];
$margin = (int) ($argv[3] ?? 40);
if ($src === null || $dst === null) {
    fwrite(STDERR, "Usage: php tools/crop-page-header.php <src> <dst.webp> [margin]\n");
    exit(1);
}

$im = @imagecreatefromstring((string) file_get_contents($src));
if ($im === false) {
    fwrite(STDERR, "Cannot read {$src}\n");
    exit(1);
}
$w = imagesx($im);
$h = imagesy($im);

$frameTop = null;
for ($y = 0; $y < (int) ($h * 0.3); $y++) {
    $red = 0;
    for ($x = 0; $x < $w; $x += 2) {
        $c = imagecolorat($im, $x, $y);
        $r = ($c >> 16) & 0xFF; $g = ($c >> 8) & 0xFF; $b = $c & 0xFF;
        if ($r > 160 && $g < 120 && $b < 100 && $r - $g > 70) {
            $red++;
        }
    }
    if ($red > ($w / 2) * 0.75) {
        $frameTop = $y;
        break;
    }
}
if ($frameTop === null) {
    fwrite(STDERR, "No panel frame found in the top 30% of {$src}\n");
    exit(1);
}

$top = max(0, $frameTop - $margin);
$out = imagecreatetruecolor($w, $h - $top);
imagecopy($out, $im, 0, 0, 0, $top, $w, $h - $top);

// Paint the margin above the frame with the page background so leftovers of
// header text (e.g. tagline descenders) never peek through.
$bg = imagecolorat($im, 8, max(0, $frameTop - 10));
imagefilledrectangle($out, 0, 0, $w - 1, max(0, $frameTop - $top - 6), $bg);
if (!imagewebp($out, $dst, 90)) {
    fwrite(STDERR, "Cannot write {$dst}\n");
    exit(1);
}
printf("%s: frame at y=%d, cropped %dpx → %dx%d, %d KB\n", basename($src), $frameTop, $top, $w, $h - $top, filesize($dst) / 1024);
