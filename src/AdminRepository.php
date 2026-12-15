<?php
declare(strict_types=1);

/** Write-side data access for the admin panel. */
final class AdminRepository
{
    public function __construct(private PDO $db)
    {
    }

    // --- Comics -------------------------------------------------------------

    /** @return list<array<string, mixed>> */
    public function comics(): array
    {
        return $this->db->query(
            'SELECT c.id, c.slug, c.title, c.status, c.is_featured, c.cover_image,
                    COUNT(ch.id) AS chapter_count,
                    SUM(ch.is_published = 0) AS draft_count
               FROM comics c
               LEFT JOIN chapters ch ON ch.comic_id = c.id
              GROUP BY c.id
              ORDER BY c.is_featured DESC, c.title'
        )->fetchAll();
    }

    public function comic(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM comics WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<int, array{title:string, body:string}> keyed by position */
    public function features(int $comicId): array
    {
        $stmt = $this->db->prepare('SELECT position, title, body FROM comic_features WHERE comic_id = ?');
        $stmt->execute([$comicId]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[(int) $row['position']] = ['title' => $row['title'], 'body' => $row['body']];
        }
        return $out;
    }

    public function slugTaken(string $slug, ?int $exceptId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM comics WHERE slug = ? AND id <> ?');
        $stmt->execute([$slug, $exceptId ?? 0]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Inserts or updates a comic together with its feature cards.
     *
     * @param array<string, mixed> $data Validated data incl. cover_image / mascot_image
     */
    public function saveComic(?int $id, array $data): int
    {
        $fields = ['slug', 'title', 'tagline', 'synopsis', 'hero_quote', 'kana_accent',
                   'cover_image', 'mascot_image', 'status', 'is_featured'];
        $values = array_map(
            static fn (string $f): mixed => ($data[$f] ?? null) === '' ? null : ($data[$f] ?? null),
            $fields
        );

        $this->db->beginTransaction();
        try {
            if ((int) $data['is_featured'] === 1) {
                $this->db->prepare('UPDATE comics SET is_featured = 0 WHERE id <> ?')->execute([$id ?? 0]);
            }
            if ($id === null) {
                $placeholders = implode(', ', array_fill(0, count($fields), '?'));
                $this->db->prepare('INSERT INTO comics (' . implode(', ', $fields) . ") VALUES ({$placeholders})")
                    ->execute($values);
                $id = (int) $this->db->lastInsertId();
            } else {
                $set = implode(', ', array_map(static fn (string $f): string => "{$f} = ?", $fields));
                $this->db->prepare("UPDATE comics SET {$set} WHERE id = ?")->execute([...$values, $id]);
            }

            $this->db->prepare('DELETE FROM comic_features WHERE comic_id = ?')->execute([$id]);
            $insert = $this->db->prepare('INSERT INTO comic_features (comic_id, position, title, body) VALUES (?, ?, ?, ?)');
            foreach ($data['features'] as $pos => $f) {
                $insert->execute([$id, $pos, $f['title'], $f['body']]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return $id;
    }

    /** Deletes a comic; returns stored file paths that should be removed from disk. */
    public function deleteComic(int $id): array
    {
        $comic = $this->comic($id);
        if ($comic === null) {
            return [];
        }
        $stmt = $this->db->prepare(
            'SELECT p.image_path FROM chapter_pages p JOIN chapters c ON c.id = p.chapter_id WHERE c.comic_id = ?'
        );
        $stmt->execute([$id]);
        $paths = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $paths[] = $comic['cover_image'];
        $paths[] = $comic['mascot_image'];

        $this->db->prepare('DELETE FROM comics WHERE id = ?')->execute([$id]); // cascades
        return array_values(array_filter($paths, 'is_string'));
    }

    // --- Chapters -----------------------------------------------------------

    /** @return list<array<string, mixed>> All chapters incl. drafts, newest first. */
    public function chapters(int $comicId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ch.*, COUNT(p.id) AS page_count
               FROM chapters ch
               LEFT JOIN chapter_pages p ON p.chapter_id = ch.id
              WHERE ch.comic_id = ?
              GROUP BY ch.id
              ORDER BY ch.number DESC'
        );
        $stmt->execute([$comicId]);
        return $stmt->fetchAll();
    }

    public function chapter(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM chapters WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function nextChapterNumber(int $comicId): int
    {
        $stmt = $this->db->prepare('SELECT COALESCE(MAX(number), 0) + 1 FROM chapters WHERE comic_id = ?');
        $stmt->execute([$comicId]);
        return (int) $stmt->fetchColumn();
    }

    public function chapterNumberTaken(int $comicId, int $number, ?int $exceptId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM chapters WHERE comic_id = ? AND number = ? AND id <> ?');
        $stmt->execute([$comicId, $number, $exceptId ?? 0]);
        return $stmt->fetchColumn() !== false;
    }

    /** @param array<string, mixed> $data */
    public function saveChapter(int $comicId, ?int $id, array $data): int
    {
        $values = [$data['number'], $data['title'], $data['summary'] === '' ? null : $data['summary'],
                   $data['is_published'], $data['published_at']];
        if ($id === null) {
            $this->db->prepare(
                'INSERT INTO chapters (number, title, summary, is_published, published_at, comic_id) VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([...$values, $comicId]);
            return (int) $this->db->lastInsertId();
        }
        $this->db->prepare(
            'UPDATE chapters SET number = ?, title = ?, summary = ?, is_published = ?, published_at = ? WHERE id = ? AND comic_id = ?'
        )->execute([...$values, $id, $comicId]);
        return $id;
    }

    /** @return list<string> page image paths to remove from disk */
    public function deleteChapter(int $id): array
    {
        $paths = array_column($this->pages($id), 'image_path');
        $this->db->prepare('DELETE FROM chapters WHERE id = ?')->execute([$id]);
        return $paths;
    }

    // --- Pages --------------------------------------------------------------

    /** @return list<array<string, mixed>> */
    public function pages(int $chapterId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM chapter_pages WHERE chapter_id = ? ORDER BY page_number');
        $stmt->execute([$chapterId]);
        return $stmt->fetchAll();
    }

    /** Appends pages after the current last page. @param list<string> $paths */
    public function addPages(int $chapterId, array $paths): void
    {
        $stmt = $this->db->prepare('SELECT COALESCE(MAX(page_number), 0) FROM chapter_pages WHERE chapter_id = ?');
        $stmt->execute([$chapterId]);
        $next = (int) $stmt->fetchColumn();

        $insert = $this->db->prepare('INSERT INTO chapter_pages (chapter_id, page_number, image_path) VALUES (?, ?, ?)');
        foreach ($paths as $path) {
            $insert->execute([$chapterId, ++$next, $path]);
        }
    }

    /** Deletes one page and closes the gap in numbering. Returns the file path, or null if not found. */
    public function deletePage(int $chapterId, int $pageId): ?string
    {
        $stmt = $this->db->prepare('SELECT image_path, page_number FROM chapter_pages WHERE id = ? AND chapter_id = ?');
        $stmt->execute([$pageId, $chapterId]);
        $page = $stmt->fetch();
        if ($page === false) {
            return null;
        }
        $this->db->beginTransaction();
        try {
            $this->db->prepare('DELETE FROM chapter_pages WHERE id = ?')->execute([$pageId]);
            $this->renumber($chapterId);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return (string) $page['image_path'];
    }

    /** Moves a page one step up (-1) or down (+1). */
    public function movePage(int $chapterId, int $pageId, int $direction): void
    {
        $pages = $this->pages($chapterId);
        $ids = array_map(static fn (array $p): int => (int) $p['id'], $pages);
        $index = array_search($pageId, $ids, true);
        $target = $index === false ? false : $index + $direction;
        if ($target === false || $target < 0 || $target >= count($ids)) {
            return;
        }
        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

        $this->db->beginTransaction();
        try {
            $this->writeOrder($chapterId, $ids);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function renumber(int $chapterId): void
    {
        $ids = array_map(static fn (array $p): int => (int) $p['id'], $this->pages($chapterId));
        $this->writeOrder($chapterId, $ids);
    }

    /** Rewrites page_number in two passes to avoid clashing with the unique key. @param list<int> $ids */
    private function writeOrder(int $chapterId, array $ids): void
    {
        $update = $this->db->prepare('UPDATE chapter_pages SET page_number = ? WHERE id = ? AND chapter_id = ?');
        foreach ($ids as $i => $pid) {
            $update->execute([10000 + $i, $pid, $chapterId]);
        }
        foreach ($ids as $i => $pid) {
            $update->execute([$i + 1, $pid, $chapterId]);
        }
    }
}
