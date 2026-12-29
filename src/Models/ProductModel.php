<?php
declare(strict_types=1);

/**
 * Tuần 8 (Chương 4.7 - Mô hình MVC):
 * ProductModel đóng gói toàn bộ truy vấn SQL bảng `products` (tầng Model).
 */
class ProductModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getFeaturedByCategory(string $category = '', int $limit = 8): array
    {
        $limit = max(1, min(40, $limit));
        if ($category !== '') {
            $stmt = $this->pdo->prepare("SELECT * FROM products WHERE category = :cat ORDER BY id DESC LIMIT {$limit}");
            $stmt->execute([':cat' => $category]);
            return $stmt->fetchAll();
        }
        return $this->pdo->query("SELECT * FROM products ORDER BY id DESC LIMIT {$limit}")->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function countAll(): int
    {
        return (int)$this->pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    }
}
