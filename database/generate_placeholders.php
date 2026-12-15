<?php
declare(strict_types=1);

// Generates placeholder SVG comic pages for the seed data.
// Usage: php database/generate_placeholders.php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$baseDir = dirname(__DIR__) . '/uploads/kalcer-exe';
$panelColors = ['#F7F5F0', '#D94126', '#2B2825'];

for ($chapter = 1; $chapter <= 3; $chapter++) {
    $dir = sprintf('%s/%02d', $baseDir, $chapter);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        fwrite(STDERR, "Cannot create {$dir}\n");
        exit(1);
    }

    for ($page = 1; $page <= 3; $page++) {
        $fill = $panelColors[($chapter + $page) % 3];
        $ink = $fill === '#F7F5F0' ? '#1E1C1A' : '#F7F5F0';
        $label = sprintf('EP. %02d — HAL. %d', $chapter, $page);
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 1200" width="800" height="1200">
  <rect width="800" height="1200" fill="#1E1C1A"/>
  <rect x="24" y="24" width="752" height="560" rx="24" fill="{$fill}" stroke="#1E1C1A" stroke-width="6"/>
  <rect x="24" y="608" width="364" height="568" rx="24" fill="#F7F5F0" stroke="#1E1C1A" stroke-width="6"/>
  <rect x="412" y="608" width="364" height="568" rx="24" fill="#D94126" stroke="#1E1C1A" stroke-width="6"/>
  <text x="400" y="320" text-anchor="middle" font-family="Arial Black, sans-serif" font-size="56" fill="{$ink}">{$label}</text>
  <text x="400" y="380" text-anchor="middle" font-family="monospace" font-size="24" fill="{$ink}">placeholder panel</text>
  <rect x="64" y="680" width="284" height="120" rx="24" fill="#F7F5F0" stroke="#1E1C1A" stroke-width="4"/>
  <text x="206" y="750" text-anchor="middle" font-family="Arial, sans-serif" font-weight="bold" font-size="26" fill="#1E1C1A">Bug lagi?!</text>
</svg>
SVG;
        file_put_contents(sprintf('%s/%02d.svg', $dir, $page), $svg);
    }
}

echo "Placeholders generated in {$baseDir}\n";
