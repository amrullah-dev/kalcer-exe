<?php
declare(strict_types=1);

/**
 * Creates an admin account, or resets the password if the username exists.
 *
 * Usage:
 *   php tools/create-admin.php <username>
 * The password is read from the ADMIN_PASSWORD environment variable if set,
 * otherwise it is asked on the terminal (twice).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/src/bootstrap.php';

$username = $argv[1] ?? '';
if (preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username) !== 1) {
    fwrite(STDERR, "Usage: php tools/create-admin.php <username>\n");
    fwrite(STDERR, "Username: 3-50 karakter, huruf/angka/_ . -\n");
    exit(1);
}

$ask = static function (string $prompt): string {
    fwrite(STDOUT, $prompt);
    $line = fgets(STDIN);
    return $line === false ? '' : rtrim($line, "\r\n");
};

$password = getenv('ADMIN_PASSWORD');
if ($password === false || $password === '') {
    $password = $ask('Password (min 10 karakter): ');
    if ($ask('Ulangi password: ') !== $password) {
        fwrite(STDERR, "Password tidak sama.\n");
        exit(1);
    }
}
if (strlen($password) < 10) {
    fwrite(STDERR, "Password minimal 10 karakter.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = db()->prepare(
    'INSERT INTO admins (username, password_hash) VALUES (?, ?)
     ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)'
);
$stmt->execute([$username, $hash]);

echo $stmt->rowCount() === 1
    ? "Admin '{$username}' dibuat.\n"
    : "Password admin '{$username}' diperbarui.\n";
