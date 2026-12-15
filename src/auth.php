<?php
declare(strict_types=1);

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW_MINUTES = 15;
const SESSION_IDLE_SECONDS = 7200;
// Hash of a random throwaway string; only used to equalize login timing.
const DUMMY_PASSWORD_HASH = '$2y$10$HojMJac0B5fhNHJHg7e6BuTfTqz/zLzH2s0ICWmRTBEo2yMZCrWUq';

function start_admin_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('kalcer_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => rtrim((string) env('APP_BASE_PATH', ''), '/') . '/admin/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();

    $now = time();
    if (isset($_SESSION['last_seen']) && $now - (int) $_SESSION['last_seen'] > SESSION_IDLE_SECONDS) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_seen'] = $now;
}

/** @return array{id:int, username:string}|null */
function current_admin(): ?array
{
    $admin = $_SESSION['admin'] ?? null;
    return is_array($admin) ? $admin : null;
}

/** Guard for every admin page except login. */
function require_admin(): array
{
    start_admin_session();
    $admin = current_admin();
    if ($admin === null) {
        redirect(url('admin/login.php'));
    }
    // Make sure the account still exists (e.g. deleted while logged in).
    $stmt = db()->prepare('SELECT id FROM admins WHERE id = ?');
    $stmt->execute([$admin['id']]);
    if ($stmt->fetchColumn() === false) {
        logout_admin();
        redirect(url('admin/login.php'));
    }
    return $admin;
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function login_is_throttled(string $ip): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM login_attempts
          WHERE ip_address = ? AND attempted_at > (NOW() - INTERVAL ? MINUTE)'
    );
    $stmt->execute([$ip, LOGIN_WINDOW_MINUTES]);
    return (int) $stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}

/** Returns the admin on success, null on bad credentials. */
function attempt_login(string $username, string $password): ?array
{
    $ip = client_ip();
    $stmt = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = ?');
    $stmt->execute([$username]);
    $row = $stmt->fetch();

    // Verify against a dummy hash when the user doesn't exist to keep timing similar.
    $hash = $row !== false ? (string) $row['password_hash'] : DUMMY_PASSWORD_HASH;
    if (!password_verify($password, $hash) || $row === false) {
        db()->prepare('INSERT INTO login_attempts (ip_address, username) VALUES (?, ?)')
            ->execute([$ip, mb_substr($username, 0, 50)]);
        return null;
    }

    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    db()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')->execute([$row['id']]);
    db()->prepare('DELETE FROM login_attempts WHERE ip_address = ?')->execute([$ip]);

    session_regenerate_id(true);
    $admin = ['id' => (int) $row['id'], 'username' => (string) $row['username']];
    $_SESSION['admin'] = $admin;
    return $admin;
}

function logout_admin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'],
        ]);
    }
    session_destroy();
}

// --- CSRF -------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Aborts with 419 unless the POST carries a valid token. */
function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(403);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed');
    }
    verify_csrf();
}

// --- Flash messages & redirects --------------------------------------------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return list<array{type:string, message:string}> */
function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($messages) ? $messages : [];
}

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}
