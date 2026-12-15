<?php
/** @var string $name  base name: cover | mascot */
/** @var string $label */
/** @var string $hint */
/** @var string|null $current current stored path */
/** @var array<string, string> $presets path => label */
/** @var string|null $error */
$current ??= null;
$error ??= null;
$selectedPick = input_string($_POST, "{$name}_pick");
?>
<div class="field">
  <span class="label-like" style="font-weight:800"><?= e($label) ?></span>
  <div class="image-pick" data-image-pick>
    <img class="preview" src="<?= e($current ? url($current) : url('assets/img/logo.svg')) ?>" alt="">
    <div class="field">
      <label for="<?= e($name) ?>_file" class="hint">Upload gambar (JPG/PNG/WebP, maks 10 MB)</label>
      <input id="<?= e($name) ?>_file" name="<?= e($name) ?>_file" type="file" accept="image/jpeg,image/png,image/webp">
      <label for="<?= e($name) ?>_pick" class="hint">…atau pilih pose karakter yang sudah ada</label>
      <select class="select" id="<?= e($name) ?>_pick" name="<?= e($name) ?>_pick">
        <option value="">— <?= $current ? 'Pakai gambar sekarang' : 'Tidak ada' ?> —</option>
        <?php foreach ($presets as $path => $presetLabel): ?>
          <option value="<?= e($path) ?>" data-url="<?= e(url($path)) ?>"<?= $selectedPick === $path ? ' selected' : '' ?>><?= e($presetLabel) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($hint !== ''): ?><span class="hint"><?= e($hint) ?></span><?php endif; ?>
      <?php if ($error !== null): ?><span class="error"><?= e($error) ?></span><?php endif; ?>
    </div>
  </div>
</div>
