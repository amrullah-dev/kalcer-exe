<?php
/** @var array $comic */
/** @var string $ctaUrl */
/** @var string $ctaLabel */
/** @var string $headingTag */
$headingTag ??= 'h1';
?>
<section class="hero-wrap">
  <div class="container">
    <div class="hero">
      <div class="hero-art" aria-hidden="true">
        <svg viewBox="0 0 1200 600" fill="none" preserveAspectRatio="xMidYMid slice" data-depth="-10">
          <path d="M-40 520 C 80 440, 180 440, 280 510 C 380 580, 480 560, 560 490 C 640 420, 760 440, 840 520" stroke="#F7F5F0" stroke-width="2.5"/>
          <path d="M-20 555 C 100 475, 200 475, 300 545 C 400 615, 500 595, 580 525 C 660 455, 780 475, 860 555" stroke="#F7F5F0" stroke-width="2"/>
          <path d="M40 485 C 120 425, 190 425, 250 475" stroke="#F7F5F0" stroke-width="2" stroke-linecap="round"/>
          <path d="M420 95 Q432 82 444 95 Q456 82 468 95" stroke="#F7F5F0" stroke-width="2.5" stroke-linecap="round"/>
          <path d="M490 125 Q500 115 510 125 Q520 115 530 125" stroke="#F7F5F0" stroke-width="2" stroke-linecap="round"/>
          <path d="M360 135 Q368 127 376 135 Q384 127 392 135" stroke="#F7F5F0" stroke-width="2" stroke-linecap="round"/>
          <circle cx="900" cy="140" r="110" stroke="#F7F5F0" stroke-width="1.5" stroke-dasharray="6 8"/>
        </svg>
      </div>

      <div class="hero-grid">
        <div class="hero-copy">
          <?php if (!empty($comic['tagline'])): ?>
            <span class="badge label-sm"><?= e($comic['tagline']) ?></span>
          <?php endif; ?>
          <<?= $headingTag ?> class="display-xl hero-title"><?= e($comic['title']) ?></<?= $headingTag ?>>
          <?php if (!empty($comic['synopsis'])): ?>
            <p class="body-lg hero-synopsis"><?= e($comic['synopsis']) ?></p>
          <?php endif; ?>
          <div style="padding-top:var(--gutter-sm)">
            <a href="<?= e($ctaUrl) ?>" class="btn btn-light btn-icon">
              <span><?= e($ctaLabel) ?></span>
              <span class="dot" aria-hidden="true">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
              </span>
            </a>
          </div>
        </div>

        <div class="hero-visual" id="karakter">
          <?php if (!empty($comic['hero_quote'])) { partial('bubble', ['text' => $comic['hero_quote'], 'depth' => 14]); } ?>
          <?php if (!empty($comic['cover_image'])): ?>
            <div class="hero-character">
              <img src="<?= e(url($comic['cover_image'])) ?>" alt="Ilustrasi karakter utama <?= e($comic['title']) ?>" fetchpriority="high">
            </div>
          <?php endif; ?>
          <?php if (!empty($comic['kana_accent'])): ?>
            <div class="kana" aria-hidden="true" data-depth="-18"><?= e($comic['kana_accent']) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="hero-scallop" aria-hidden="true">
        <svg viewBox="0 0 1200 32" preserveAspectRatio="none" fill="none">
          <path d="M0 0 H1200 V12 C1150 32, 1100 32, 1050 12 C1000 -8, 950 -8, 900 12 C850 32, 800 32, 750 12 C700 -8, 650 -8, 600 12 C550 32, 500 32, 450 12 C400 -8, 350 -8, 300 12 C250 32, 200 32, 150 12 C100 -8, 50 -8, 0 12 Z" fill="#D94126"/>
        </svg>
      </div>
    </div>
  </div>
</section>
