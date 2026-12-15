<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

start_admin_session();
if (current_admin() !== null) {
    redirect(url('admin/'));
}

$error = null;
$username = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $username = input_string($_POST, 'username');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (login_is_throttled(client_ip())) {
        http_response_code(429);
        $error = sprintf('Terlalu banyak percobaan gagal. Coba lagi dalam %d menit.', LOGIN_WINDOW_MINUTES);
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (attempt_login($username, $password) === null) {
        $error = 'Username atau password salah.';
    } else {
        flash('success', 'Selamat datang kembali!');
        redirect(url('admin/'));
    }
}

partial('admin-header', ['pageTitle' => 'Login']);
?>
<div class="login-wrap">
  <img class="login-mascot" src="<?= e(url('assets/img/yuka/headphones.png')) ?>" alt="">
  <form class="panel" method="post" action="<?= e(url('admin/login.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <h1 class="display-lg">LOGIN ADMIN</h1>
    <?php if ($error !== null): ?>
      <div class="flash flash-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <div class="field">
      <label for="username">Username</label>
      <input class="input" id="username" name="username" autocomplete="username" required maxlength="50" value="<?= e($username) ?>" autofocus>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
    </div>
    <button class="btn btn-red" type="submit" style="align-self:flex-start">Masuk ↗</button>
  </form>
</div>
<?php partial('admin-footer'); ?>
