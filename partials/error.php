<?php
/** @var int $status */
/** @var string $title */
/** @var string $message */
?>
<section class="section">
  <div class="container error-grid">
    <div style="display:flex;flex-direction:column;align-items:flex-start;gap:var(--gutter-lg)">
      <span class="badge label-sm">ERROR <?= (int) $status ?></span>
      <h1 class="display-lg"><?= e($title) ?></h1>
      <p class="body-lg muted"><?= e($message) ?></p>
      <a class="btn btn-red" href="<?= e(url('')) ?>">Balik ke Beranda ↗</a>
    </div>
    <img class="error-mascot" src="<?= e(url('assets/img/yuka/shrug.png')) ?>" alt="">
  </div>
</section>
