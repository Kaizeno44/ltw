<?php
declare(strict_types=1);

/**
 * Tuần 8 (Chương 4.7 - Mô hình MVC):
 * NewsModel đóng gói các truy vấn đọc/cập nhật bảng `news` (tầng Model thuần).
 * Cấu trúc bảng và dữ liệu mẫu được quản lý tập trung trong file `webcaulong.sql`.
 */
class NewsModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getCategories(): array
    {
        return $this->pdo
            ->query('SELECT DISTINCT category FROM news ORDER BY category ASC')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getAll(string $category = ''): array
    {
        if ($category !== '') {
            $st = $this->pdo->prepare('SELECT * FROM news WHERE category = :c ORDER BY id DESC');
            $st->execute([':c' => $category]);
            return $st->fetchAll();
        }
        return $this->pdo
            ->query('SELECT * FROM news ORDER BY id DESC')
            ->fetchAll();
    }

    public function findByIdAndIncrementViews(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM news WHERE id = :id LIMIT 1');
        $st->execute([':id' => $id]);
        $article = $st->fetch() ?: null;

        if ($article) {
            $this->pdo->prepare('UPDATE news SET views = views + 1 WHERE id = :id')->execute([':id' => $id]);
            $article['views'] = (int)$article['views'] + 1;
        }
        return $article;
    }

    public function getRelated(int $excludeId, int $limit = 3): array
    {
        $limit = max(1, min(12, $limit));
        $rel = $this->pdo->prepare("SELECT * FROM news WHERE id <> :id ORDER BY created_at DESC LIMIT {$limit}");
        $rel->execute([':id' => $excludeId]);
        return $rel->fetchAll();
    }
}
