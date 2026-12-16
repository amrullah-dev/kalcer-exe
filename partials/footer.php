</main>
<footer class="site-footer">
  <div class="container">
    <span class="label-sm muted"><?= e((string) env('APP_NAME', 'KALCER.EXE')) ?> — KOMIK SKENA PROGRAMMER</span>
    <span class="muted">Update rutin tiap minggu.</span>
  </div>
</footer>
<div class="page-loader" id="page-loader" role="status" aria-live="polite" aria-hidden="true">
  <div class="loader-card">
    <div class="loader-orb">
      <span class="loader-ring"></span>
      <img class="loader-yuka" src="<?= e(url('assets/img/yuka/run.png')) ?>" alt="" width="96" height="140">
    </div>
    <p class="loader-title">LOADING<span class="loader-dots"><i></i><i></i><i></i></span></p>
    <p class="loader-msg label-sm" data-loader-msg>Lagi ngopi dulu...</p>
  </div>
</div>
<script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/motion.js')) ?>" defer></script>
</body>
</html>
