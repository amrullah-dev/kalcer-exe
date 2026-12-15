<?php
/** @var array $comic */
/** @var list<array<string, mixed>> $chapters */
/** @var int|null $activeNumber */
$activeNumber ??= null;
?>
<?php if ($chapters === []): ?>
  <p class="empty-note muted">Belum ada chapter yang rilis. Tunggu update minggu depan!</p>
<?php else: ?>
  <div class="episode-list">
    <?php foreach ($chapters as $ch): ?>
      <?php $isActive = (int) $ch['number'] === $activeNumber; ?>
      <a class="episode<?= $isActive ? ' is-active' : '' ?>"
         href="<?= e(url('baca.php', ['komik' => $comic['slug'], 'ch' => (int) $ch['number']])) ?>">
        <div class="text">
          <span class="label-sm meta"><?= e(date('d M Y', strtotime((string) $ch['published_at']))) ?></span>
          <h3 class="headline-md"><?= e(chapter_label((int) $ch['number'])) ?> — <?= e($ch['title']) ?></h3>
          <?php if (!empty($ch['summary'])): ?>
            <p><?= e($ch['summary']) ?></p>
          <?php endif; ?>
        </div>
        <span class="arrow" aria-hidden="true">
          <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M7 17 17 7M8 7h9v9"/></svg>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
