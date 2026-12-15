<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$admin = require_admin();
$repo = new AdminRepository(db());

$comicId = query_int('comic');
$comic = $comicId !== null ? $repo->comic($comicId) : null;
if ($comic === null) {
    render_error(404, 'KOMIK TIDAK DITEMUKAN', 'Pilih komik dari dashboard.');
}
$chapters = $repo->chapters((int) $comic['id']);

partial('admin-header', ['pageTitle' => 'Chapter ' . $comic['title'], 'admin' => $admin]);
?>
<div class="admin-head">
  <div>
    <div class="crumbs label-sm muted">
      <a href="<?= e(url('admin/')) ?>">DASHBOARD</a> /
      <a href="<?= e(url('admin/comic.php', ['id' => (int) $comic['id']])) ?>"><?= e(strtoupper($comic['title'])) ?></a> /
      <span>CHAPTER</span>
    </div>
    <h1 class="display-lg">CHAPTER</h1>
  </div>
  <a class="btn btn-red" href="<?= e(url('admin/chapter.php', ['comic' => (int) $comic['id']])) ?>">+ Chapter Baru</a>
</div>

<section class="panel">
  <?php if ($chapters === []): ?>
    <p class="empty">Belum ada chapter. Tambahkan chapter pertama, lalu upload halamannya.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>No.</th><th>Judul</th><th>Halaman</th><th>Status</th><th>Rilis</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($chapters as $ch): ?>
            <?php $readUrl = url('baca.php', ['komik' => $comic['slug'], 'ch' => (int) $ch['number']]); ?>
            <tr>
              <td class="label-sm"><?= sprintf('%02d', (int) $ch['number']) ?></td>
              <td><strong><?= e($ch['title']) ?></strong></td>
              <td>
                <?= (int) $ch['page_count'] ?>
                <?php if ((int) $ch['page_count'] === 0): ?><span class="pill pill-red">Kosong</span><?php endif; ?>
              </td>
              <td><span class="pill<?= (int) $ch['is_published'] === 1 ? '' : ' pill-red' ?>"><?= (int) $ch['is_published'] === 1 ? 'Terbit' : 'Draft' ?></span></td>
              <td class="muted"><?= e(date('d M Y H:i', strtotime((string) $ch['published_at']))) ?></td>
              <td>
                <div class="actions" style="justify-content:flex-end">
                  <a class="btn btn-primary btn-sm" href="<?= e(url('admin/chapter.php', ['comic' => (int) $comic['id'], 'id' => (int) $ch['id']])) ?>">Edit &amp; Halaman</a>
                  <?php if ((int) $ch['is_published'] === 1): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= e($readUrl) ?>" target="_blank" rel="noopener">Baca ↗</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php partial('admin-footer'); ?>
