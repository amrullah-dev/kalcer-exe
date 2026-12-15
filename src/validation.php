<?php
declare(strict_types=1);

const COMIC_STATUSES = ['ongoing' => 'Ongoing', 'completed' => 'Tamat', 'hiatus' => 'Hiatus'];

function input_string(array $src, string $key): string
{
    $value = $src[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

/** @param array<string, string> $errors */
function check_length(array &$errors, string $field, string $value, int $max, bool $required = false, string $label = 'Kolom ini'): void
{
    if ($required && $value === '') {
        $errors[$field] = "{$label} wajib diisi.";
    } elseif (mb_strlen($value) > $max) {
        $errors[$field] = "{$label} maksimal {$max} karakter.";
    }
}

/**
 * @return array{data: array<string, mixed>, errors: array<string, string>}
 */
function validate_comic(array $post): array
{
    $errors = [];
    $data = [
        'title'       => input_string($post, 'title'),
        'slug'        => slugify(input_string($post, 'slug')),
        'tagline'     => input_string($post, 'tagline'),
        'synopsis'    => input_string($post, 'synopsis'),
        'hero_quote'  => input_string($post, 'hero_quote'),
        'kana_accent' => input_string($post, 'kana_accent'),
        'status'      => input_string($post, 'status'),
        'is_featured' => isset($post['is_featured']) ? 1 : 0,
        'cover_pick'  => input_string($post, 'cover_pick'),
        'mascot_pick' => input_string($post, 'mascot_pick'),
        'features'    => [],
    ];
    if ($data['slug'] === '') {
        $data['slug'] = slugify($data['title']);
    }

    check_length($errors, 'title', $data['title'], 150, true, 'Judul');
    check_length($errors, 'tagline', $data['tagline'], 150, false, 'Tagline');
    check_length($errors, 'synopsis', $data['synopsis'], 2000, false, 'Sinopsis');
    check_length($errors, 'hero_quote', $data['hero_quote'], 120, false, 'Quote');
    check_length($errors, 'kana_accent', $data['kana_accent'], 20, false, 'Aksen kana');
    if ($data['slug'] === '' || strlen($data['slug']) > 120) {
        $errors['slug'] = 'Slug wajib diisi (huruf kecil, angka, tanda minus), maksimal 120 karakter.';
    }
    if (!array_key_exists($data['status'], COMIC_STATUSES)) {
        $errors['status'] = 'Status tidak valid.';
    }

    $rawFeatures = is_array($post['features'] ?? null) ? $post['features'] : [];
    for ($pos = 1; $pos <= 4; $pos++) {
        $row = is_array($rawFeatures[$pos] ?? null) ? $rawFeatures[$pos] : [];
        $title = input_string($row, 'title');
        $body = input_string($row, 'body');
        if ($title === '' && $body === '') {
            continue;
        }
        if ($title === '' || $body === '') {
            $errors["features.{$pos}"] = 'Isi judul dan deskripsi, atau kosongkan keduanya.';
        }
        check_length($errors, "features.{$pos}", $title, 80, false, 'Judul keunggulan');
        check_length($errors, "features.{$pos}", $body, 255, false, 'Deskripsi keunggulan');
        $data['features'][$pos] = ['title' => $title, 'body' => $body];
    }

    return ['data' => $data, 'errors' => $errors];
}

/**
 * @return array{data: array<string, mixed>, errors: array<string, string>}
 */
function validate_chapter(array $post): array
{
    $errors = [];
    $number = filter_var($post['number'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999]]);
    $publishedRaw = input_string($post, 'published_at');
    $published = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $publishedRaw);

    $data = [
        'number'       => is_int($number) ? $number : 0,
        'title'        => input_string($post, 'title'),
        'summary'      => input_string($post, 'summary'),
        'is_published' => isset($post['is_published']) ? 1 : 0,
        'published_at' => $published instanceof DateTimeImmutable ? $published->format('Y-m-d H:i:s') : '',
    ];

    if (!is_int($number)) {
        $errors['number'] = 'Nomor chapter harus angka 1–9999.';
    }
    check_length($errors, 'title', $data['title'], 150, true, 'Judul chapter');
    check_length($errors, 'summary', $data['summary'], 255, false, 'Ringkasan');
    if ($data['published_at'] === '') {
        $errors['published_at'] = 'Tanggal rilis tidak valid.';
    }

    return ['data' => $data, 'errors' => $errors];
}
