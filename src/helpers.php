<?php
declare(strict_types=1);

/** Escape for HTML output. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an app URL relative to APP_BASE_PATH. */
function url(string $path = '', array $query = []): string
{
    $base = rtrim((string) env('APP_BASE_PATH', ''), '/');
    $url = $base . '/' . ltrim($path, '/');
    if ($query !== []) {
        $url .= '?' . http_build_query($query);
    }
    return $url;
}

function asset(string $path): string
{
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return url($path) . '?v=' . $version;
}

function chapter_label(int $number): string
{
    return sprintf('EPISODE %02d', $number);
}

/** Read a positive int from the query string; null when missing or invalid. */
function query_int(string $key): ?int
{
    $value = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return is_int($value) ? $value : null;
}

/** Read a slug-shaped string from the query string; null when invalid. */
function query_slug(string $key): ?string
{
    $value = $_GET[$key] ?? null;
    if (!is_string($value) || preg_match('/^[a-z0-9-]{1,120}$/', $value) !== 1) {
        return null;
    }
    return $value;
}

/** Render a partial with an isolated set of variables. */
function partial(string $name, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require dirname(__DIR__) . "/partials/{$name}.php";
}

function render_error(int $status, string $title, string $message): never
{
    http_response_code($status);
    $pageTitle = $title;
    partial('header', ['pageTitle' => $pageTitle]);
    partial('error', ['status' => $status, 'title' => $title, 'message' => $message]);
    partial('footer');
    exit;
}
