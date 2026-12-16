<?php
/** @var string|null $pageTitle */
/** @var string|null $activeNav */
$appName = (string) env('APP_NAME', 'KALCER.EXE');
$fullTitle = isset($pageTitle) && $pageTitle !== '' ? "{$pageTitle} — {$appName}" : "{$appName} — Kisah Programmer Anti-Kaku";
$activeNav ??= '';
$ctaUrl ??= url('baca.php', ['komik' => 'kalcer-exe', 'ch' => 1]);
$ctaLabel ??= 'Baca Ep. 1 ↗';
$komikUrl ??= url('komik.php', ['slug' => 'kalcer-exe']);
$navItems = [
    'home'    => ['Beranda', url('')],
    'tentang' => ['Tentang', url('#tentang')],
    'chapter' => ['Chapter', url('#chapter')],
    'komik'   => ['Komik', $komikUrl],
];
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($fullTitle) ?></title>
  <meta name="description" content="Komik slice-of-life programmer dengan gaya streetwear skena.">
  <script>
    // Apply saved theme before paint to avoid a flash.
    try {
      const t = localStorage.getItem('theme');
      if (t === 'light' || t === 'dark') document.documentElement.dataset.theme = t;
    } catch (err) { /* storage unavailable: keep default */ }
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Erica+One&family=Raleway:wght@500;700;800&family=Source+Code+Pro:wght@700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
  <link rel="icon" href="<?= e(url('assets/img/logo.svg')) ?>" type="image/svg+xml">
</head>
<body>
<header class="site-header">
  <nav class="nav" aria-label="Navigasi utama">
    <a href="<?= e(url('')) ?>" class="nav-logo" aria-label="Beranda <?= e($appName) ?>">
      <?php partial('logo'); ?>
    </a>
    <ul class="nav-links label-lg" id="nav-menu">
      <?php foreach ($navItems as $key => [$label, $href]): ?>
        <li><a href="<?= e($href) ?>"<?= $key === $activeNav ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <div class="nav-actions">
      <button type="button" class="theme-toggle" data-theme-toggle aria-pressed="false" aria-label="Ganti tema">
        <svg class="icon moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        <svg class="icon sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>
      <a href="<?= e($ctaUrl) ?>" class="btn btn-primary"><?= e($ctaLabel) ?></a>
      <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="nav-menu" aria-label="Buka menu">
        <span class="bars" aria-hidden="true"><i></i><i></i><i></i></span>
      </button>
    </div>
  </nav>
</header>
<main>
