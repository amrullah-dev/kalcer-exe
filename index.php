<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

$repo = new ComicRepository(db());
$comic = $repo->featured();
if ($comic === null) {
    render_error(404, 'BELUM ADA KOMIK', 'Database masih kosong. Jalankan database/seed.sql dulu.');
}

$features = $repo->features((int) $comic['id']);
$chapters = $repo->chapters((int) $comic['id']);
$latest = $chapters === [] ? null : $chapters[array_key_last($chapters)];
$latestThree = array_slice($chapters, -3);
$otherComics = array_values(array_filter($repo->all(), static fn (array $c): bool => (int) $c['id'] !== (int) $comic['id']));

$firstUrl = url('baca.php', ['komik' => $comic['slug'], 'ch' => (int) ($chapters[0]['number'] ?? 1)]);

partial('header', [
    'activeNav' => 'home',
    'ctaUrl'    => $firstUrl,
    'ctaLabel'  => 'Baca Ep. 1 ↗',
    'komikUrl'  => url('komik.php', ['slug' => $comic['slug']]),
]);
partial('hero', ['comic' => $comic, 'ctaUrl' => $firstUrl, 'ctaLabel' => 'Mulai Baca Ep. 1']);
?>

<?php if ($features !== []): ?>
<section class="section" id="tentang">
  <div class="container why-grid">
    <div class="why-intro">
      <h2 class="display-lg">KENAPA HARUS BACA KOMIK INI?</h2>
      <p class="body-lg muted">Kombinasi humor slice-of-life anak tech dan kultur streetwear skena lokal. Ringan, dekat dengan keseharian developer, dan jauh dari kesan kaku.</p>
      <a class="btn btn-red" href="<?= e(url('komik.php', ['slug' => $comic['slug']])) ?>">Lihat Semua Chapter ↗</a>
    </div>
    <div class="cards-2x2">
      <?php foreach ($features as $f): ?>
        <article class="card">
          <header>
            <span class="badge-num label-sm"><?= (int) $f['position'] ?></span>
            <h3 class="title-md"><?= e($f['title']) ?></h3>
          </header>
          <p><?= e($f['body']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section" id="chapter" style="padding-top:var(--gutter-xl)">
  <div class="container">
    <div class="section-head">
      <h2 class="display-lg" style="max-width:672px">PILIH CHAPTER YANG MAU DIBACA</h2>
      <svg viewBox="0 0 220 72" fill="none" aria-hidden="true">
        <path d="M12 48 H155 C172 48 182 38 182 28 C182 18 172 10 158 10 C145 10 136 18 134 26 C126 20 112 20 104 28 C96 18 76 18 68 30 C56 26 42 32 40 42 H12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        <path d="M48 60 H205 C212 60 216 55 216 50 C216 45 211 41 204 41 C198 41 194 45 192 49" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
      </svg>
    </div>

    <div class="chapter-split">
      <div class="chapter-mascot">
        <?php if ($latest !== null) { partial('bubble', ['text' => sprintf('Ep. %02d baru rilis!', (int) $latest['number'])]); } ?>
        <?php $mascot = $comic['mascot_image'] ?: $comic['cover_image']; ?>
        <?php if (!empty($mascot)): ?>
          <img src="<?= e(url($mascot)) ?>" alt="" loading="lazy">
        <?php endif; ?>
      </div>
      <div class="chapter-column">
        <?php partial('episode-list', [
            'comic'        => $comic,
            'chapters'     => array_reverse($latestThree),
            'activeNumber' => $latest !== null ? (int) $latest['number'] : null,
        ]); ?>
        <?php if (count($chapters) > 3): ?>
          <a class="btn btn-primary" style="align-self:flex-start" href="<?= e(url('komik.php', ['slug' => $comic['slug']])) ?>">Semua chapter (<?= count($chapters) ?>) ↗</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php if ($otherComics !== []): ?>
<section class="section" id="komik" style="padding-top:0">
  <div class="container">
    <div class="section-head"><h2 class="display-lg">KOMIK LAINNYA</h2></div>
    <div class="comic-grid">
      <?php foreach ($otherComics as $c): ?>
        <a class="comic-tile" href="<?= e(url('komik.php', ['slug' => $c['slug']])) ?>">
          <?php if (!empty($c['cover_image'])): ?>
            <img src="<?= e(url($c['cover_image'])) ?>" alt="" loading="lazy">
          <?php endif; ?>
          <h3 class="title-md"><?= e($c['title']) ?></h3>
          <p class="label-sm"><?= (int) $c['chapter_count'] ?> CHAPTER</p>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php partial('footer'); ?>
