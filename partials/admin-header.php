<?php
/** @var string $pageTitle */
/** @var array{id:int, username:string}|null $admin */
$admin ??= null;
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($pageTitle) ?> — Admin <?= e((string) env('APP_NAME', 'KALCER.EXE')) ?></title>
  <script>
    try {
      const t = localStorage.getItem('theme');
      if (t === 'light' || t === 'dark') document.documentElement.dataset.theme = t;
    } catch (err) { /* storage unavailable: keep default */ }
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Erica+One&family=Raleway:wght@500;700;800&family=Source+Code+Pro:wght@700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
  <link rel="icon" href="<?= e(url('assets/img/logo.svg')) ?>" type="image/svg+xml">
</head>
<body class="admin">
<header class="site-header">
  <nav class="nav" aria-label="Navigasi admin">
    <a href="<?= e(url('admin/')) ?>" class="nav-logo" aria-label="Dashboard admin"><?php partial('logo'); ?></a>
    <?php if ($admin !== null): ?>
      <ul class="nav-links label-lg">
        <li><a href="<?= e(url('admin/')) ?>">Dashboard</a></li>
        <li><a href="<?= e(url('admin/comic.php')) ?>">+ Komik</a></li>
        <li><a href="<?= e(url('')) ?>" target="_blank" rel="noopener">Lihat Situs ↗</a></li>
      </ul>
    <?php else: ?>
      <span class="label-sm muted">ADMIN PANEL</span>
    <?php endif; ?>
    <div class="nav-actions">
      <button type="button" class="theme-toggle" data-theme-toggle aria-pressed="false" aria-label="Ganti tema">
        <svg class="icon moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        <svg class="icon sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>
      <?php if ($admin !== null): ?>
        <form method="post" action="<?= e(url('admin/logout.php')) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-primary" title="Login sebagai <?= e($admin['username']) ?>">Keluar</button>
        </form>
      <?php endif; ?>
    </div>
  </nav>
</header>
<main class="admin-main">
  <div class="container">
    <?php foreach (take_flashes() as $f): ?>
      <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
