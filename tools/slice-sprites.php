<?php
declare(strict_types=1);

/**
 * Slices a character sprite sheet (poses on a white background) into
 * individual transparent PNGs.
 *
 * Usage: php tools/slice-sprites.php <sheet.webp|png|jpg> <out-dir> <prefix>
 *
 * 1. Flood-fills near-white pixels from the image border → background mask
 *    (white areas inside the character, like the T-shirt, stay opaque).
 * 2. Splits the sheet into rows, then each row into poses, using empty gaps.
 * 3. Crops every pose and writes it as PNG with alpha, feathering the edge.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

[$_, $src, $outDir, $prefix] = $argv + [null, null, null, null];
if ($src === null || $outDir === null || $prefix === null) {
    fwrite(STDERR, "Usage: php tools/slice-sprites.php <sheet> <out-dir> <prefix>\n");
    exit(1);
}

const BG_MIN = 232;        // min channel value to count as "white"
const BG_SPREAD = 22;      // max channel spread (keeps light-but-colored pixels)
const MIN_GAP = 14;        // px of empty space that separates two poses
const MIN_POSE_W = 80;     // segments narrower than this get merged
const PAD = 12;

$img = imagecreatefromstring((string) file_get_contents($src));
if ($img === false) {
    fwrite(STDERR, "Cannot read {$src}\n");
    exit(1);
}
imagepalettetotruecolor($img);
$w = imagesx($img);
$h = imagesy($img);

// --- 1. Read pixels & flood-fill background --------------------------------
$rgb = new SplFixedArray($w * $h);
$isWhite = new SplFixedArray($w * $h);
for ($y = 0; $y < $h; $y++) {
    for ($x = 0; $x < $w; $x++) {
        $c = imagecolorat($img, $x, $y);
        $r = ($c >> 16) & 0xFF; $g = ($c >> 8) & 0xFF; $b = $c & 0xFF;
        $i = $y * $w + $x;
        $rgb[$i] = $c;
        $min = min($r, $g, $b);
        $a = ($c >> 24) & 0x7F;
        // Already-transparent pixels or near-white pixels can be background.
        $isWhite[$i] = $a >= 120 || ($min >= BG_MIN && (max($r, $g, $b) - $min) <= BG_SPREAD);
    }
}

$bg = new SplFixedArray($w * $h);
$queue = new SplQueue();
$seed = static function (int $x, int $y) use ($w, $isWhite, $bg, $queue): void {
    $i = $y * $w + $x;
    if ($isWhite[$i] && !$bg[$i]) {
        $bg[$i] = true;
        $queue->enqueue($i);
    }
};
for ($x = 0; $x < $w; $x++) { $seed($x, 0); $seed($x, $h - 1); }
for ($y = 0; $y < $h; $y++) { $seed(0, $y); $seed($w - 1, $y); }
while (!$queue->isEmpty()) {
    $i = $queue->dequeue();
    $x = $i % $w; $y = intdiv($i, $w);
    foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dy]) {
        $nx = $x + $dx; $ny = $y + $dy;
        if ($nx < 0 || $ny < 0 || $nx >= $w || $ny >= $h) {
            continue;
        }
        $n = $ny * $w + $nx;
        if (!$bg[$n] && $isWhite[$n]) {
            $bg[$n] = true;
            $queue->enqueue($n);
        }
    }
}

// --- 2. Split into rows, then poses ---------------------------------------
/** @return list<array{0:int,1:int}> runs of indexes where $filled is true, bridging gaps < MIN_GAP */
$runs = static function (array $filled): array {
    $out = [];
    $start = null; $lastOn = null;
    foreach ($filled as $i => $on) {
        if ($on) {
            if ($start === null) { $start = $i; }
            elseif ($i - $lastOn > MIN_GAP) { $out[] = [$start, $lastOn]; $start = $i; }
            $lastOn = $i;
        }
    }
    if ($start !== null) { $out[] = [$start, $lastOn]; }
    return $out;
};

$rowFilled = [];
for ($y = 0; $y < $h; $y++) {
    $count = 0;
    for ($x = 0; $x < $w; $x++) { if (!$bg[$y * $w + $x]) { $count++; } }
    $rowFilled[$y] = $count > 2;
}
$rows = array_values(array_filter($runs($rowFilled), static fn (array $r): bool => $r[1] - $r[0] > 100));

if (!is_dir($outDir) && !mkdir($outDir, 0775, true) && !is_dir($outDir)) {
    fwrite(STDERR, "Cannot create {$outDir}\n");
    exit(1);
}

$n = 0;
foreach ($rows as [$y0, $y1]) {
    $colFilled = [];
    for ($x = 0; $x < $w; $x++) {
        $count = 0;
        for ($y = $y0; $y <= $y1; $y++) { if (!$bg[$y * $w + $x]) { $count++; } }
        $colFilled[$x] = $count > 2;
    }
    $segments = $runs($colFilled);

    // Merge slivers (stray strokes, props) into the nearest neighbour.
    $merged = [];
    foreach ($segments as $seg) {
        if ($merged !== [] && $seg[1] - $seg[0] < MIN_POSE_W) {
            $merged[count($merged) - 1][1] = $seg[1];
            continue;
        }
        if ($merged !== [] && $merged[count($merged) - 1][1] - $merged[count($merged) - 1][0] < MIN_POSE_W) {
            $merged[count($merged) - 1][1] = $seg[1];
            continue;
        }
        $merged[] = $seg;
    }

    foreach ($merged as [$x0, $x1]) {
        // Tight vertical bounds for this pose.
        $top = $y1; $bottom = $y0;
        for ($y = $y0; $y <= $y1; $y++) {
            for ($x = $x0; $x <= $x1; $x++) {
                if (!$bg[$y * $w + $x]) { $top = min($top, $y); $bottom = max($bottom, $y); break; }
            }
        }
        $cx0 = max(0, $x0 - PAD); $cx1 = min($w - 1, $x1 + PAD);
        $cy0 = max(0, $top - PAD); $cy1 = min($h - 1, $bottom + PAD);
        $cw = $cx1 - $cx0 + 1; $ch = $cy1 - $cy0 + 1;

        $out = imagecreatetruecolor($cw, $ch);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));

        for ($y = $cy0; $y <= $cy1; $y++) {
            for ($x = $cx0; $x <= $cx1; $x++) {
                $i = $y * $w + $x;
                if ($bg[$i]) {
                    continue;
                }
                $c = $rgb[$i];
                $r = ($c >> 16) & 0xFF; $g = ($c >> 8) & 0xFF; $b = $c & 0xFF;
                $alpha = ($c >> 24) & 0x7F; // keep source alpha (GD: 0 = opaque, 127 = transparent)

                // Feather light pixels that touch the background (anti-aliased halo).
                $touchesBg = ($x > 0 && $bg[$i - 1]) || ($x < $w - 1 && $bg[$i + 1])
                    || ($y > 0 && $bg[$i - $w]) || ($y < $h - 1 && $bg[$i + $w]);
                if ($touchesBg) {
                    $lightness = min($r, $g, $b);
                    if ($lightness > 170) {
                        $alpha = max($alpha, (int) round(($lightness - 170) / (255 - 170) * 110));
                    }
                }
                imagesetpixel($out, $x - $cx0, $y - $cy0, imagecolorallocatealpha($out, $r, $g, $b, $alpha));
            }
        }

        $n++;
        $file = sprintf('%s/%s-%02d.png', rtrim($outDir, '/'), $prefix, $n);
        imagepng($out, $file, 9);
        imagedestroy($out);
        printf("%s  %dx%d  (x %d-%d, y %d-%d)\n", $file, $cw, $ch, $cx0, $cx1, $cy0, $cy1);
    }
}

imagedestroy($img);
echo "{$n} poses written.\n";
