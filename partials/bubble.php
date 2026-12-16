<?php /** @var string $text */ ?>
<div class="bubble"<?= !empty($depth) ? " data-depth=\"" . (int) $depth . "\"" : "" ?>>
  <div class="bubble-body"><p class="title-md"><?= e($text) ?></p></div>
  <svg class="bubble-tail" viewBox="0 0 24 20" fill="none" aria-hidden="true">
    <path d="M2 0 L22 0 L16 18 Z" fill="#F7F5F0" stroke="#1E1C1A" stroke-width="2" stroke-linejoin="round"/>
    <path d="M3 0 L21 0" stroke="#F7F5F0" stroke-width="3"/>
  </svg>
</div>
