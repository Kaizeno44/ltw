<?php
declare(strict_types=1);

/**
 * Tuần 8 (Chương 4.7 - Mô hình MVC):
 * Lớp BaseController chịu trách nhiệm nhận PDO và nạp View kèm dữ liệu (tách biệt Logic & Giao diện).
 */
abstract class BaseController
{
    protected PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Render View trong app/Views/<viewName>.php bọc bởi header.php và footer.php
     * @param array<string, mixed> $data
     */
    protected function render(string $viewName, array $data = []): void
    {
        $viewFile = BASE_PATH . '/src/Views/' . $viewName . '.php';

        if (!is_file($viewFile)) {
            http_response_code(404);
            exit('Không tìm thấy View: ' . htmlspecialchars($viewName, ENT_QUOTES, 'UTF-8'));
        }

        extract($data, EXTR_SKIP);

        require BASE_PATH . '/src/Views/partials/header.php';
        require $viewFile;
        require BASE_PATH . '/src/Views/partials/footer.php';
    }
}
