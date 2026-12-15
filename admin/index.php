<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$admin = require_admin();
$repo = new AdminRepository(db());
$comics = $repo->comics();

partial('admin-header', ['pageTitle' => 'Dashboard', 'admin' => $admin]);
?>
<div class="admin-head">
  <div>
    <span class="label-sm muted">HALO, <?= e(strtoupper($admin['username'])) ?></span>
    <h1 class="display-lg">DAFTAR KOMIK</h1>
  </div>
  <a class="btn btn-red" href="<?= e(url('admin/comic.php')) ?>">+ Komik Baru</a>
</div>

<section class="panel">
  <?php if ($comics === []): ?>
    <p class="empty">Belum ada komik. Mulai dengan menambahkan komik pertama.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th></th><th>Judul</th><th>Status</th><th>Chapter</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($comics as $c): ?>
            <tr>
              <td>
                <?php if (!empty($c['cover_image'])): ?>
                  <img class="thumb" src="<?= e(url($c['cover_image'])) ?>" alt="">
                <?php endif; ?>
              </td>
              <td>
                <strong><?= e($c['title']) ?></strong>
                <?php if ((int) $c['is_featured'] === 1): ?> <span class="pill pill-red">Unggulan</span><?php endif; ?>
                <div class="label-sm muted">/<?= e($c['slug']) ?></div>
              </td>
              <td><span class="pill"><?= e(COMIC_STATUSES[$c['status']] ?? $c['status']) ?></span></td>
              <td>
                <?= (int) $c['chapter_count'] ?>
                <?php if ((int) $c['draft_count'] > 0): ?><span class="muted">(<?= (int) $c['draft_count'] ?> draft)</span><?php endif; ?>
              </td>
              <td>
                <div class="actions" style="justify-content:flex-end">
                  <a class="btn btn-primary btn-sm" href="<?= e(url('admin/chapters.php', ['comic' => (int) $c['id']])) ?>">Chapter</a>
                  <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/comic.php', ['id' => (int) $c['id']])) ?>">Edit</a>
                  <a class="btn btn-ghost btn-sm" href="<?= e(url('komik.php', ['slug' => $c['slug']])) ?>" target="_blank" rel="noopener">Lihat ↗</a>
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
