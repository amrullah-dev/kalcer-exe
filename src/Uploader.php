<?php
declare(strict_types=1);

final class UploadException extends RuntimeException
{
}

/** Validates and stores uploaded images under /uploads. */
final class Uploader
{
    public const MAX_BYTES = 10 * 1024 * 1024;
    public const MAX_DIMENSION = 12000;
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private string $root;

    public function __construct(?string $root = null)
    {
        $this->root = $root ?? dirname(__DIR__);
    }

    /**
     * Normalises a single or multiple $_FILES entry into a list, sorted by original name.
     * Empty slots (no file chosen) are skipped.
     *
     * @return list<array{name:string, tmp_name:string, error:int, size:int}>
     */
    public static function files(mixed $entry): array
    {
        if (!is_array($entry) || !isset($entry['error'])) {
            return [];
        }
        $list = [];
        if (is_array($entry['error'])) {
            foreach (array_keys($entry['error']) as $i) {
                $list[] = [
                    'name'     => (string) $entry['name'][$i],
                    'tmp_name' => (string) $entry['tmp_name'][$i],
                    'error'    => (int) $entry['error'][$i],
                    'size'     => (int) $entry['size'][$i],
                ];
            }
        } else {
            $list[] = [
                'name'     => (string) $entry['name'],
                'tmp_name' => (string) $entry['tmp_name'],
                'error'    => (int) $entry['error'],
                'size'     => (int) $entry['size'],
            ];
        }
        $list = array_values(array_filter($list, static fn (array $f): bool => $f['error'] !== UPLOAD_ERR_NO_FILE));
        usort($list, static fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));
        return $list;
    }

    /**
     * Validates one uploaded image and moves it into uploads/<subdir>/.
     *
     * @param array{name:string, tmp_name:string, error:int, size:int} $file
     * @return string Path relative to the project root, e.g. uploads/kalcer-exe/01/3f2a….webp
     */
    public function store(array $file, string $subdir): string
    {
        $label = $file['name'] !== '' ? $file['name'] : 'file';

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new UploadException(match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "{$label}: ukuran file melebihi batas server.",
                UPLOAD_ERR_PARTIAL => "{$label}: upload terputus, coba lagi.",
                default => "{$label}: upload gagal (kode {$file['error']}).",
            });
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new UploadException("{$label}: file upload tidak valid.");
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new UploadException(sprintf('%s: maksimal %d MB per gambar.', $label, self::MAX_BYTES / 1024 / 1024));
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!is_string($mime) || !isset(self::ALLOWED[$mime])) {
            throw new UploadException("{$label}: hanya JPG, PNG, atau WebP yang diizinkan.");
        }
        $info = @getimagesize($file['tmp_name']);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            throw new UploadException("{$label}: file bukan gambar yang valid.");
        }
        if ($info[0] > self::MAX_DIMENSION || $info[1] > self::MAX_DIMENSION) {
            throw new UploadException("{$label}: dimensi gambar terlalu besar.");
        }

        $subdir = trim($subdir, '/');
        if (preg_match('#^[a-z0-9-]+(/[a-z0-9-]+)*$#', $subdir) !== 1) {
            throw new UploadException('Folder tujuan tidak valid.');
        }
        $dir = $this->root . '/uploads/' . $subdir;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("Cannot create upload directory {$dir}");
        }

        $name = bin2hex(random_bytes(8)) . '.' . self::ALLOWED[$mime];
        if (!move_uploaded_file($file['tmp_name'], "{$dir}/{$name}")) {
            throw new RuntimeException("Cannot move uploaded file to {$dir}");
        }
        return "uploads/{$subdir}/{$name}";
    }

    /** Deletes a stored file, but only if it really lives inside /uploads. */
    public function delete(?string $relativePath): void
    {
        if ($relativePath === null || !str_starts_with($relativePath, 'uploads/')) {
            return;
        }
        $uploads = realpath($this->root . '/uploads');
        $target = realpath($this->root . '/' . $relativePath);
        if ($uploads === false || $target === false || !str_starts_with($target, $uploads . DIRECTORY_SEPARATOR)) {
            return;
        }
        if (is_file($target) && !unlink($target)) {
            error_log("Could not delete upload {$target}");
        }
    }
}
