<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ComicRepository.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/Uploader.php';
require_once __DIR__ . '/AdminRepository.php';

load_env(dirname(__DIR__) . '/.env');

$debug = env('APP_DEBUG', 'false') === 'true';
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

set_exception_handler(static function (Throwable $e) use ($debug): void {
    error_log((string) $e);
    http_response_code(500);
    $message = $debug ? $e->getMessage() : 'Terjadi kesalahan di server.';
    render_error(500, 'SERVER LAGI NGAMBEK', $message);
});
