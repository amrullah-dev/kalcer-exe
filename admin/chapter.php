<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$admin = require_admin();
$repo = new AdminRepository(db());
$uploader = new Uploader();

$comicId = query_int('comic');
$comic = $comicId !== null ? $repo->comic($comicId) : null;
if ($comic === null) {
    render_error(404, 'KOMIK TIDAK DITEMUKAN', 'Pilih komik dari dashboard.');
}
$id = query_int('id');
$chapter = $id !== null ? $repo->chapter($id) : null;
if ($id !== null && ($chapter === null || (int) $chapter['comic_id'] !== (int) $comic['id'])) {
    render_error(404, 'CHAPTER TIDAK DITEMUKAN', 'Chapter ini sudah dihapus atau bukan milik komik ini.');
}
$isNew = $chapter === null;
$maxFiles = (int) ini_get('max_file_uploads');

$values = $chapter ?? [
    'number'       => $repo->nextChapterNumber((int) $comic['id']),
    'title'        => '',
    'summary'      => '',
    'is_published' => 0,
    'published_at' => date('Y-m-d H:i:s'),
];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    // A request larger than post_max_size arrives with empty $_POST and $_FILES.
    if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('error', 'Upload terlalu besar untuk server (post_max_size ' . ini_get('post_max_size') . '). Upload dalam beberapa batch.');
        redirect(url('admin/chapter.php', array_filter(['comic' => (int) $comic['id'], 'id' => $id])));
    }
    verify_csrf();
    ['data' => $data, 'errors' => $errors] = validate_chapter($_POST);
    if (!isset($errors['number']) && $repo->chapterNumberTaken((int) $comic['id'], $data['number'], $id)) {
        $errors['number'] = "Chapter nomor {$data['number']} sudah ada.";
    }

    $files = Uploader::files($_FILES['pages'] ?? null);
    if (count($files) > $maxFiles) {
        $errors['pages'] = "Maksimal {$maxFiles} file per upload.";
    }

    if ($errors === []) {
        $stored = [];
        try {
            $subdir = sprintf('%s/%02d', $comic['slug'], $data['number']);
            foreach ($files as $file) {
                $stored[] = $uploader->store($file, $subdir);
            }
        } catch (UploadException $ex) {
            foreach ($stored as $path) {
                $uploader->delete($path);
            }
            $errors['pages'] = $ex->getMessage() . ' Tidak ada halaman yang disimpan.';
        }

        if ($errors === []) {
            try {
                $savedId = $repo->saveChapter((int) $comic['id'], $id, $data);
                $repo->addPages($savedId, $stored);
            } catch (Throwable $ex) {
                foreach ($stored as $path) {
                    $uploader->delete($path);
                }
                throw $ex;
            }
            $msg = $isNew ? 'Chapter dibuat.' : 'Chapter disimpan.';
            if ($stored !== []) {
                $msg .= ' ' . count($stored) . ' halaman ditambahkan.';
            }
            flash('success', $msg);
            redirect(url('admin/chapter.php', ['comic' => (int) $comic['id'], 'id' => $savedId]));
        }
    }
    $values = array_merge($values, $data);
}

$pages = $isNew ? [] : $repo->pages((int) $chapter['id']);
$publishedInput = $values['published_at'] !== '' ? date('Y-m-d\TH:i', strtotime((string) $values['published_at'])) : '';
$err = static fn (string $key): string => isset($errors[$key]) ? '<span class="error">' . e($errors[$key]) . '</span>' : '';
$invalid = static fn (string $key): string => isset($errors[$key]) ? ' aria-invalid="true"' : '';
$pageAction = url('admin/page-action.php');

partial('admin-header', ['pageTitle' => $isNew ? 'Chapter Baru' : 'Edit Chapter', 'admin' => $admin]);
?>
<div class="admin-head">
  <div>
    <div class="crumbs label-sm muted">
      <a href="<?= e(url('admin/')) ?>">DASHBOARD</a> /
      <a href="<?= e(url('admin/chapters.php', ['comic' => (int) $comic['id']])) ?>"><?= e(strtoupper($comic['title'])) ?></a> /
      <span><?= $isNew ? 'CHAPTER BARU' : sprintf('EP. %02d', (int) $chapter['number']) ?></span>
    </div>
    <h1 class="display-lg"><?= $isNew ? 'CHAPTER BARU' : e(chapter_label((int) $chapter['number']) . ' — ' . $chapter['title']) ?></h1>
  </div>
  <?php if (!$isNew && (int) $chapter['is_published'] === 1): ?>
    <a class="btn btn-ghost" href="<?= e(url('baca.php', ['komik' => $comic['slug'], 'ch' => (int) $chapter['number']])) ?>" target="_blank" rel="noopener">Baca ↗</a>
  <?php endif; ?>
</div>

<?php if ($errors !== []): ?>
  <div class="flash flash-error" role="alert">Ada <?= count($errors) ?> isian yang perlu diperbaiki.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <section class="panel">
    <h2 class="headline-md">Detail Chapter</h2>
    <div class="form-grid two">
      <div class="field">
        <label for="number">Nomor *</label>
        <input class="input" id="number" name="number" type="number" min="1" max="9999" required value="<?= e((string) $values['number']) ?>"<?= $invalid('number') ?>>
        <?= $err('number') ?>
      </div>
      <div class="field">
        <label for="published_at">Tanggal rilis *</label>
        <input class="input" id="published_at" name="published_at" type="datetime-local" required value="<?= e($publishedInput) ?>"<?= $invalid('published_at') ?>>
        <?= $err('published_at') ?>
      </div>
    </div>
    <div class="field" style="margin-top:var(--gutter-lg)">
      <label for="title">Judul *</label>
      <input class="input" id="title" name="title" maxlength="150" required value="<?= e($values['title']) ?>"<?= $invalid('title') ?>>
      <?= $err('title') ?>
    </div>
    <div class="field" style="margin-top:var(--gutter-lg)">
      <label for="summary">Ringkasan (tampil di kartu episode)</label>
      <textarea class="textarea" id="summary" name="summary" maxlength="255" style="min-height:80px"<?= $invalid('summary') ?>><?= e((string) $values['summary']) ?></textarea>
      <?= $err('summary') ?>
    </div>
    <label class="check" style="margin-top:var(--gutter-lg)">
      <input type="checkbox" name="is_published" value="1"<?= (int) $values['is_published'] === 1 ? ' checked' : '' ?>>
      Terbitkan (tampil di situs)
    </label>
  </section>

  <section class="panel">
    <h2 class="headline-md">Upload Halaman</h2>
    <label class="dropzone" data-dropzone data-max-files="<?= $maxFiles ?>">
      <strong>Tarik gambar ke sini atau klik untuk memilih</strong>
      <span class="hint">JPG/PNG/WebP · maks 10 MB per file · maks <?= $maxFiles ?> file &amp; <?= e((string) ini_get('post_max_size')) ?> per upload.<br>
        Urutan mengikuti nama file (01.jpg, 02.jpg, …) dan ditambahkan setelah halaman terakhir.</span>
      <input type="file" name="pages[]" multiple accept="image/jpeg,image/png,image/webp">
    </label>
    <ul class="file-list" data-file-list></ul>
    <?= $err('pages') ?>
  </section>

  <div class="form-foot">
    <button class="btn btn-red" type="submit"><?= $isNew ? 'Buat Chapter' : 'Simpan & Upload' ?></button>
    <a class="btn btn-ghost" href="<?= e(url('admin/chapters.php', ['comic' => (int) $comic['id']])) ?>">Kembali</a>
  </div>
</form>

<?php if (!$isNew): ?>
  <section class="panel" style="margin-top:var(--gutter-xl)">
    <h2 class="headline-md">Halaman (<?= count($pages) ?>)</h2>
    <?php if ($pages === []): ?>
      <p class="empty">Belum ada halaman. Upload lewat form di atas.</p>
    <?php else: ?>
      <div class="pages-grid">
        <?php foreach ($pages as $i => $p): ?>
          <div class="page-card">
            <a href="<?= e(url($p['image_path'])) ?>" target="_blank" rel="noopener">
              <img src="<?= e(url($p['image_path'])) ?>" alt="Halaman <?= (int) $p['page_number'] ?>" loading="lazy">
            </a>
            <div class="row">
              <span class="label-sm">HAL. <?= (int) $p['page_number'] ?></span>
              <div class="actions" style="gap:4px">
                <?php foreach (['up' => ['↑', 'Naikkan', $i === 0], 'down' => ['↓', 'Turunkan', $i === count($pages) - 1]] as $action => [$sym, $label, $disabled]): ?>
                  <form class="inline-form" method="post" action="<?= e($pageAction) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="chapter" value="<?= (int) $chapter['id'] ?>">
                    <input type="hidden" name="page" value="<?= (int) $p['id'] ?>">
                    <button class="icon-btn" name="action" value="<?= $action ?>" aria-label="<?= $label ?> halaman <?= (int) $p['page_number'] ?>"<?= $disabled ? ' disabled' : '' ?>><?= $sym ?></button>
                  </form>
                <?php endforeach; ?>
                <form class="inline-form" method="post" action="<?= e($pageAction) ?>" data-confirm="Hapus halaman <?= (int) $p['page_number'] ?>?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="chapter" value="<?= (int) $chapter['id'] ?>">
                  <input type="hidden" name="page" value="<?= (int) $p['id'] ?>">
                  <button class="icon-btn danger" name="action" value="delete" aria-label="Hapus halaman <?= (int) $p['page_number'] ?>">✕</button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <form class="panel" style="margin-top:var(--section)" method="post" action="<?= e(url('admin/chapter-delete.php')) ?>"
        data-confirm="Hapus chapter ini beserta <?= count($pages) ?> halamannya? Tindakan ini tidak bisa dibatalkan.">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $chapter['id'] ?>">
    <h2 class="headline-md">Zona Bahaya</h2>
    <p class="muted" style="margin-bottom:var(--gutter-md)">Menghapus chapter juga menghapus semua file halamannya.</p>
    <button class="btn btn-danger" type="submit">Hapus Chapter</button>
  </form>
<?php endif; ?>
<?php partial('admin-footer'); ?>
