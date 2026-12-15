<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$admin = require_admin();
$repo = new AdminRepository(db());
$uploader = new Uploader();

$id = query_int('id');
$comic = $id !== null ? $repo->comic($id) : null;
if ($id !== null && $comic === null) {
    render_error(404, 'KOMIK TIDAK DITEMUKAN', 'Komik ini sudah dihapus atau tidak ada.');
}
$isNew = $comic === null;

// Character poses that can be used without uploading.
$presets = [];
foreach (glob(dirname(__DIR__) . '/assets/img/yuka/*.png') ?: [] as $file) {
    $presets['assets/img/yuka/' . basename($file)] = ucwords(str_replace('-', ' ', basename($file, '.png')));
}

$values = $comic ?? [
    'title' => '', 'slug' => '', 'tagline' => '', 'synopsis' => '', 'hero_quote' => '',
    'kana_accent' => '', 'status' => 'ongoing', 'is_featured' => 0, 'cover_image' => null, 'mascot_image' => null,
];
$features = $comic !== null ? $repo->features((int) $comic['id']) : [];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    ['data' => $data, 'errors' => $errors] = validate_comic($_POST);

    if (!isset($errors['slug']) && $repo->slugTaken($data['slug'], $comic['id'] ?? null)) {
        $errors['slug'] = 'Slug ini sudah dipakai komik lain.';
    }
    foreach (['cover', 'mascot'] as $kind) {
        $pick = $data["{$kind}_pick"];
        if ($pick !== '' && !isset($presets[$pick])) {
            $errors[$kind] = 'Pilihan gambar tidak valid.';
        }
    }

    // Only touch the disk once the text fields are valid.
    $stored = [];
    if ($errors === []) {
        foreach (['cover', 'mascot'] as $kind) {
            $files = Uploader::files($_FILES["{$kind}_file"] ?? null);
            $column = "{$kind}_image";
            $data[$column] = $values[$column];
            try {
                if ($files !== []) {
                    $data[$column] = $stored[] = $uploader->store($files[0], 'covers/' . $data['slug']);
                } elseif ($data["{$kind}_pick"] !== '') {
                    $data[$column] = $data["{$kind}_pick"];
                }
            } catch (UploadException $ex) {
                $errors[$kind] = $ex->getMessage();
            }
        }
    }

    if ($errors === []) {
        $savedId = $repo->saveComic($comic !== null ? (int) $comic['id'] : null, $data);
        // Remove replaced uploads (presets live outside /uploads and are ignored).
        foreach (['cover_image', 'mascot_image'] as $column) {
            if ($comic !== null && $comic[$column] !== $data[$column]) {
                $uploader->delete($comic[$column]);
            }
        }
        flash('success', $isNew ? 'Komik berhasil dibuat.' : 'Perubahan komik disimpan.');
        redirect($isNew ? url('admin/chapters.php', ['comic' => $savedId]) : url('admin/comic.php', ['id' => $savedId]));
    }

    // Validation failed: roll back files stored in this request and re-show input.
    foreach ($stored as $path) {
        $uploader->delete($path);
    }
    $values = array_merge($values, $data, ['cover_image' => $values['cover_image'], 'mascot_image' => $values['mascot_image']]);
    $features = $data['features'];
}

$err = static fn (string $key): string => isset($errors[$key]) ? '<span class="error">' . e($errors[$key]) . '</span>' : '';
$invalid = static fn (string $key): string => isset($errors[$key]) ? ' aria-invalid="true"' : '';

partial('admin-header', ['pageTitle' => $isNew ? 'Komik Baru' : 'Edit ' . $values['title'], 'admin' => $admin]);
?>
<div class="admin-head">
  <div>
    <div class="crumbs label-sm muted"><a href="<?= e(url('admin/')) ?>">DASHBOARD</a> / <span><?= $isNew ? 'KOMIK BARU' : 'EDIT' ?></span></div>
    <h1 class="display-lg"><?= $isNew ? 'KOMIK BARU' : e($values['title']) ?></h1>
  </div>
  <?php if (!$isNew): ?>
    <div class="actions">
      <a class="btn btn-primary" href="<?= e(url('admin/chapters.php', ['comic' => (int) $comic['id']])) ?>">Kelola Chapter</a>
      <a class="btn btn-ghost" href="<?= e(url('komik.php', ['slug' => $comic['slug']])) ?>" target="_blank" rel="noopener">Lihat ↗</a>
    </div>
  <?php endif; ?>
</div>

<?php if ($errors !== []): ?>
  <div class="flash flash-error" role="alert">Ada <?= count($errors) ?> isian yang perlu diperbaiki.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <section class="panel">
    <h2 class="headline-md">Info Utama</h2>
    <div class="form-grid two">
      <div class="field">
        <label for="title">Judul *</label>
        <input class="input" id="title" name="title" maxlength="150" required data-slug-source value="<?= e($values['title']) ?>"<?= $invalid('title') ?>>
        <?= $err('title') ?>
      </div>
      <div class="field">
        <label for="slug">Slug URL</label>
        <input class="input" id="slug" name="slug" maxlength="120" pattern="[a-z0-9-]+" data-slug-target value="<?= e($values['slug']) ?>"<?= $invalid('slug') ?>>
        <span class="hint">Kosongkan untuk dibuat otomatis dari judul.</span>
        <?= $err('slug') ?>
      </div>
      <div class="field">
        <label for="tagline">Tagline (badge hero)</label>
        <input class="input" id="tagline" name="tagline" maxlength="150" value="<?= e($values['tagline']) ?>"<?= $invalid('tagline') ?>>
        <?= $err('tagline') ?>
      </div>
      <div class="field">
        <label for="status">Status</label>
        <select class="select" id="status" name="status"<?= $invalid('status') ?>>
          <?php foreach (COMIC_STATUSES as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $values['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $err('status') ?>
      </div>
    </div>
    <div class="field" style="margin-top:var(--gutter-lg)">
      <label for="synopsis">Sinopsis</label>
      <textarea class="textarea" id="synopsis" name="synopsis" maxlength="2000"<?= $invalid('synopsis') ?>><?= e($values['synopsis']) ?></textarea>
      <?= $err('synopsis') ?>
    </div>
    <div class="form-grid two" style="margin-top:var(--gutter-lg)">
      <div class="field">
        <label for="hero_quote">Quote balon kata</label>
        <input class="input" id="hero_quote" name="hero_quote" maxlength="120" value="<?= e($values['hero_quote']) ?>"<?= $invalid('hero_quote') ?>>
        <?= $err('hero_quote') ?>
      </div>
      <div class="field">
        <label for="kana_accent">Aksen kana vertikal</label>
        <input class="input" id="kana_accent" name="kana_accent" maxlength="20" value="<?= e($values['kana_accent']) ?>"<?= $invalid('kana_accent') ?>>
        <?= $err('kana_accent') ?>
      </div>
    </div>
    <label class="check" style="margin-top:var(--gutter-lg)">
      <input type="checkbox" name="is_featured" value="1"<?= (int) $values['is_featured'] === 1 ? ' checked' : '' ?>>
      Jadikan komik unggulan di beranda
    </label>
  </section>

  <section class="panel">
    <h2 class="headline-md">Gambar Karakter</h2>
    <div class="form-grid two">
      <?php partial('admin-image-field', [
          'name' => 'cover', 'label' => 'Gambar hero', 'hint' => 'Tampil di blok merah. Paling bagus PNG transparan.',
          'current' => $values['cover_image'], 'presets' => $presets, 'error' => $errors['cover'] ?? null,
      ]); ?>
      <?php partial('admin-image-field', [
          'name' => 'mascot', 'label' => 'Maskot section chapter', 'hint' => 'Kosong = pakai gambar hero.',
          'current' => $values['mascot_image'], 'presets' => $presets, 'error' => $errors['mascot'] ?? null,
      ]); ?>
    </div>
  </section>

  <section class="panel">
    <h2 class="headline-md">Kenapa Harus Baca? (maks 4 kartu)</h2>
    <div class="form-grid two">
      <?php for ($pos = 1; $pos <= 4; $pos++): ?>
        <fieldset class="field">
          <legend>Kartu <?= $pos ?></legend>
          <input class="input" name="features[<?= $pos ?>][title]" maxlength="80" placeholder="JUDUL KARTU" aria-label="Judul kartu <?= $pos ?>" value="<?= e($features[$pos]['title'] ?? '') ?>"<?= $invalid("features.{$pos}") ?>>
          <textarea class="textarea" style="min-height:70px" name="features[<?= $pos ?>][body]" maxlength="255" placeholder="Deskripsi singkat" aria-label="Deskripsi kartu <?= $pos ?>"<?= $invalid("features.{$pos}") ?>><?= e($features[$pos]['body'] ?? '') ?></textarea>
          <?= $err("features.{$pos}") ?>
        </fieldset>
      <?php endfor; ?>
    </div>
  </section>

  <div class="form-foot">
    <button class="btn btn-red" type="submit"><?= $isNew ? 'Buat Komik' : 'Simpan Perubahan' ?></button>
    <a class="btn btn-ghost" href="<?= e(url('admin/')) ?>">Batal</a>
  </div>
</form>

<?php if (!$isNew): ?>
  <form class="panel" style="margin-top:var(--section)" method="post" action="<?= e(url('admin/comic-delete.php')) ?>"
        data-confirm="Hapus komik &quot;<?= e($values['title']) ?>&quot; beserta SEMUA chapter dan halamannya? Tindakan ini tidak bisa dibatalkan.">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $comic['id'] ?>">
    <h2 class="headline-md">Zona Bahaya</h2>
    <p class="muted" style="margin-bottom:var(--gutter-md)">Menghapus komik juga menghapus semua chapter dan file halaman yang di-upload.</p>
    <button class="btn btn-danger" type="submit">Hapus Komik</button>
  </form>
<?php endif; ?>
<?php partial('admin-footer'); ?>
