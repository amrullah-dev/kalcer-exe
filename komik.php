<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

$slug = query_slug('slug');
if ($slug === null) {
    render_error(404, 'KOMIK TIDAK DITEMUKAN', 'Link-nya kayaknya salah ketik.');
}

$repo = new ComicRepository(db());
$comic = $repo->findBySlug($slug);
if ($comic === null) {
    render_error(404, 'KOMIK TIDAK DITEMUKAN', 'Komik yang kamu cari belum ada di sini.');
}

$chapters = $repo->chapters((int) $comic['id']);
$latest = $chapters === [] ? null : $chapters[array_key_last($chapters)];
$firstUrl = url('baca.php', ['komik' => $comic['slug'], 'ch' => (int) ($chapters[0]['number'] ?? 1)]);

partial('header', [
    'pageTitle' => (string) $comic['title'],
    'activeNav' => 'komik',
    'komikUrl'  => url('komik.php', ['slug' => $comic['slug']]),
    'ctaUrl'    => $firstUrl,
    'ctaLabel'  => 'Baca Ep. 1 ↗',
]);
partial('hero', ['comic' => $comic, 'ctaUrl' => $firstUrl, 'ctaLabel' => 'Mulai Baca Ep. 1']);
?>

<section class="section" id="chapter">
  <div class="container">
    <div class="section-head">
      <h2 class="display-lg">SEMUA CHAPTER</h2>
      <span class="label-sm muted"><?= count($chapters) ?> CHAPTER · <?= e(strtoupper((string) $comic['status'])) ?></span>
    </div>
    <?php partial('episode-list', [
        'comic'        => $comic,
        'chapters'     => array_reverse($chapters),
        'activeNumber' => $latest !== null ? (int) $latest['number'] : null,
    ]); ?>
  </div>
</section>

<?php partial('footer'); ?>
