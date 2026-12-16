<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

$slug = query_slug('komik');
$number = query_int('ch');
if ($slug === null || $number === null) {
    render_error(404, 'CHAPTER TIDAK DITEMUKAN', 'Parameter komik atau chapter tidak valid.');
}

$repo = new ComicRepository(db());
$comic = $repo->findBySlug($slug);
$chapter = $comic !== null ? $repo->chapter((int) $comic['id'], $number) : null;
if ($comic === null || $chapter === null) {
    render_error(404, 'CHAPTER TIDAK DITEMUKAN', 'Chapter ini belum rilis atau tidak ada.');
}

$chapters = $repo->chapters((int) $comic['id']);
$pages = $repo->pages((int) $chapter['id']);

$numbers = array_map(static fn (array $c): int => (int) $c['number'], $chapters);
$index = array_search($number, $numbers, true);
$prev = $index !== false && $index > 0 ? $numbers[$index - 1] : null;
$next = $index !== false && $index < count($numbers) - 1 ? $numbers[$index + 1] : null;

$chapterUrl = static fn (int $n): string => url('baca.php', ['komik' => $comic['slug'], 'ch' => $n]);
$label = chapter_label($number) . ' — ' . $chapter['title'];

partial('header', [
    'pageTitle' => $label,
    'komikUrl'  => url('komik.php', ['slug' => $comic['slug']]),
    'ctaUrl'    => url('komik.php', ['slug' => $comic['slug']]),
    'ctaLabel'  => 'Daftar Chapter ↗',
]);

$nav = static function () use ($chapters, $number, $prev, $next, $chapterUrl): void { ?>
  <div class="reader-nav">
    <a class="btn btn-primary" href="<?= e($prev !== null ? $chapterUrl($prev) : '#') ?>"<?= $prev === null ? ' aria-disabled="true" tabindex="-1"' : '' ?>>← Sebelumnya</a>
    <select class="chapter-select" data-chapter-select aria-label="Pilih chapter">
      <?php foreach ($chapters as $c): ?>
        <option value="<?= e($chapterUrl((int) $c['number'])) ?>"<?= (int) $c['number'] === $number ? ' selected' : '' ?>>
          <?= e(sprintf('Ep. %02d — %s', (int) $c['number'], $c['title'])) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <a class="btn btn-red" style="padding:var(--gutter-sm) var(--gutter-lg)" href="<?= e($next !== null ? $chapterUrl($next) : '#') ?>"<?= $next === null ? ' aria-disabled="true" tabindex="-1"' : '' ?>>Selanjutnya →</a>
  </div>
<?php };
?>

<section class="reader-head">
  <div class="container reader-bar">
    <div style="display:flex;flex-direction:column;gap:var(--gutter-xs)">
      <a class="label-sm muted" href="<?= e(url('komik.php', ['slug' => $comic['slug']])) ?>"><?= e($comic['title']) ?></a>
      <h1 class="display-lg"><?= e($label) ?></h1>
    </div>
    <?php $nav(); ?>
  </div>
</section>

<section class="page-x">
  <?php if ($pages === []): ?>
    <div class="container"><p class="empty-note muted" style="margin:var(--gutter-xl) 0">Halaman chapter ini belum di-upload.</p></div>
  <?php else: ?>
    <div class="reader-pages">
      <?php foreach ($pages as $i => $p): ?>
        <img src="<?= e(url($p['image_path'])) ?>"
             alt="<?= e(sprintf('%s halaman %d', $label, (int) $p['page_number'])) ?>"
             <?= $i > 1 ? 'loading="lazy"' : '' ?> decoding="async">
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="section" style="padding-top:0">
  <div class="container"><?php $nav(); ?></div>
</section>

<?php partial('footer'); ?>
