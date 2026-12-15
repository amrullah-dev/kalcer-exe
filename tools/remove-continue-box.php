<?php
declare(strict_types=1);

/**
 * Erases the cream "BERSAMBUNG KE …" box from the bottom-right corner of a
 * finished comic page and rebuilds what it covered:
 *   - the panel artwork under it (pavement/floor, by mirror-tiling a clean patch),
 *   - the red panel frame (bottom line + right edge),
 *   - the dark page margin.
 *
 * Usage: php tools/remove-continue-box.php <src> <dst.png> [patch=x1,y1,x2,y2]
 *   patch = optional rectangle (source pixels) of clean artwork to tile into the gap;
 *   default is a strip of artwork just above the box.
 * The source file is never modified.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
ini_set('memory_limit', '1024M');

[$_, $src, $dst] = $argv + [null, null, null];
if ($src === null || $dst === null) {
    fwrite(STDERR, "Usage: php tools/remove-continue-box.php <src> <dst.png> [patch=x1,y1,x2,y2]\n");
    exit(1);
}
$im = @imagecreatefromstring((string) file_get_contents($src));
if ($im === false) {
    fwrite(STDERR, "Cannot read {$src}\n");
    exit(1);
}
imagepalettetotruecolor($im);
$W = imagesx($im);
$H = imagesy($im);

function rgb(GdImage $im, int $x, int $y): array
{
    $c = imagecolorat($im, $x, $y);
    return [($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF];
}
function is_cream(array $p): bool
{
    return $p[0] >= 222 && $p[1] >= 215 && $p[2] >= 196 && $p[0] - $p[2] < 60;
}
function is_red(array $p): bool
{
    return $p[0] > 170 && $p[1] < 110 && $p[2] < 90 && $p[0] - $p[1] > 80;
}

// --- 1. Locate the box (cream pixels in the bottom-right area) ---------------
$x0 = (int) ($W * 0.45);
$y0 = (int) ($H * 0.92);
$rows = [];
$cols = [];
for ($y = $y0; $y < $H; $y++) {
    for ($x = $x0; $x < $W; $x++) {
        if (is_cream(rgb($im, $x, $y))) {
            $rows[$y] = ($rows[$y] ?? 0) + 1;
            $cols[$x] = ($cols[$x] ?? 0) + 1;
        }
    }
}
$ys = array_keys(array_filter($rows, static fn (int $n): bool => $n >= 150));
$xs = array_keys(array_filter($cols, static fn (int $n): bool => $n >= 25));
if ($ys === [] || $xs === []) {
    fwrite(STDERR, "No cream box found in the bottom-right corner.\n");
    exit(1);
}
$pad = 8;
$bx1 = min($xs) - $pad;
$bx2 = min($W - 1, max($xs) + $pad);
$by1 = min($ys) - $pad;
$by2 = min($H - 1, max($ys) + $pad);

// --- 2. Locate the red frame (bottom line left of the box, right edge above it)
$probeX = $bx1 - 40;
$ry1 = $ry2 = null;
for ($y = $by1 - 60; $y < min($H, $by2 + 40); $y++) {
    if (is_red(rgb($im, $probeX, $y))) {
        $ry1 ??= $y;
        $ry2 = $y;
    }
}
$probeY = $by1 - 40;
$rx1 = $rx2 = null;
for ($x = $bx2 - 120; $x < $W; $x++) {
    if (is_red(rgb($im, $x, $probeY))) {
        $rx1 ??= $x;
        $rx2 = $x;
    }
}
if ($ry1 === null || $rx1 === null) {
    fwrite(STDERR, "Could not locate the red panel frame around the box.\n");
    exit(1);
}
printf("box x%d-%d y%d-%d | frame bottom y%d-%d, right x%d-%d\n", $bx1, $bx2, $by1, $by2, $ry1, $ry2, $rx1, $rx2);

// --- 3. Rebuild the artwork area (x: box left .. frame left, y: box top .. frame bottom)
$patchArg = null;
foreach (array_slice($argv, 3) as $a) {
    if (str_starts_with($a, 'patch=')) {
        $patchArg = substr($a, 6);
    }
}
if ($patchArg !== null) {
    [$px1, $py1, $px2, $py2] = array_map('intval', explode(',', $patchArg));
} else {
    $px1 = $bx1 - 80;
    $px2 = $bx1 - 4;
    $py1 = $by1 - 90;
    $py2 = $by1 - 4;
}
$pw = $px2 - $px1 + 1;
$ph = $py2 - $py1 + 1;
$orig = imagecreatetruecolor($W, $H);
imagecopy($orig, $im, 0, 0, 0, 0, $W, $H);

$mirror = static function (int $i, int $n): int {
    $period = 2 * $n;
    $m = (($i % $period) + $period) % $period;
    return $m < $n ? $m : $period - 1 - $m;
};
for ($y = $by1; $y < $ry1; $y++) {
    // Reflect around the box's top edge so the first rows continue the artwork above.
    $ky = $y - $by1;
    $sy = $py2 - $mirror($ky, $ph);
    for ($x = $bx1; $x < $rx1; $x++) {
        $sx = $px1 + $mirror($x - $bx1, $pw);
        imagesetpixel($im, $x, $y, imagecolorat($orig, $sx, $sy));
    }
}

// Soften the seams: a short one along the top, a wider one on the left where the
// tone of the original artwork and the tiled patch can differ more.
foreach (['top' => 8, 'left' => 40] as $edge => $feather) {
    $horizontal = $edge === 'top';
    $from = $horizontal ? $bx1 : $by1;
    $to = $horizontal ? $rx1 : $ry1;
    for ($k = 0; $k < $feather; $k++) {
        $t = ($k + 1) / ($feather + 1);   // weight of the rebuilt pixel
        $u = 1 - $t;
        for ($i = $from; $i < $to; $i++) {
            [$x, $y] = $horizontal ? [$i, $by1 + $k] : [$bx1 + $k, $i];
            [$rx, $ry] = $horizontal ? [$x, $by1 - 1 - $k] : [$bx1 - 1 - $k, $y];
            if ($rx < 0 || $ry < 0) {
                continue;
            }
            $n = rgb($im, $x, $y);
            $o = rgb($orig, $rx, $ry);
            imagesetpixel($im, $x, $y, imagecolorallocate($im,
                (int) ($n[0] * $t + $o[0] * $u), (int) ($n[1] * $t + $o[1] * $u), (int) ($n[2] * $t + $o[2] * $u)));
        }
    }
}

// --- 4. Rebuild frame + margin ------------------------------------------------
// Bottom line and the dark margin below it: horizontal rows are uniform, copy from the left.
for ($y = $ry1; $y <= $by2; $y++) {
    $left = imagecolorat($orig, $bx1 - 14, $y);
    $right = imagecolorat($orig, min($W - 1, $bx2 + 14), $y);
    for ($x = $bx1; $x <= $bx2; $x++) {
        imagesetpixel($im, $x, $y, $x <= $rx2 ? $left : $right);
    }
}
// Right frame edge + margin to the right of it: vertical columns are uniform, copy from above.
for ($y = $by1; $y < $ry1; $y++) {
    for ($x = $rx1 - 1; $x <= $bx2; $x++) {
        imagesetpixel($im, $x, $y, imagecolorat($orig, $x, $by1 - 14));
    }
}

if (!imagepng($im, $dst, 6)) {
    fwrite(STDERR, "Cannot write {$dst}\n");
    exit(1);
}
echo "wrote {$dst}\n";
