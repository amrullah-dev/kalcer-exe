<?php
declare(strict_types=1);

/** Read-side data access for comics, chapters and pages. */
final class ComicRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function featured(): ?array
    {
        $row = $this->db->query(
            'SELECT * FROM comics ORDER BY is_featured DESC, created_at DESC LIMIT 1'
        )->fetch();
        return $row ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->db->query(
            'SELECT c.*, COUNT(ch.id) AS chapter_count
               FROM comics c
               LEFT JOIN chapters ch ON ch.comic_id = c.id AND ch.is_published = 1
              GROUP BY c.id
              ORDER BY c.is_featured DESC, c.title'
        )->fetchAll();
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM comics WHERE slug = ?');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function features(int $comicId): array
    {
        $stmt = $this->db->prepare(
            'SELECT position, title, body FROM comic_features WHERE comic_id = ? ORDER BY position'
        );
        $stmt->execute([$comicId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> Published chapters, oldest first. */
    public function chapters(int $comicId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, number, title, summary, published_at
               FROM chapters
              WHERE comic_id = ? AND is_published = 1
              ORDER BY number'
        );
        $stmt->execute([$comicId]);
        return $stmt->fetchAll();
    }

    public function chapter(int $comicId, int $number): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, number, title, summary, published_at
               FROM chapters
              WHERE comic_id = ? AND number = ? AND is_published = 1'
        );
        $stmt->execute([$comicId, $number]);
        return $stmt->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function pages(int $chapterId): array
    {
        $stmt = $this->db->prepare(
            'SELECT page_number, image_path FROM chapter_pages WHERE chapter_id = ? ORDER BY page_number'
        );
        $stmt->execute([$chapterId]);
        return $stmt->fetchAll();
    }
}
