<?php
declare(strict_types=1);

/**
 * Tuần 7 (Chương 4.3 - OOP trong PHP):
 * Lớp Database áp dụng Singleton Pattern & Đóng gói (Encapsulation)
 * để quản lý kết nối PDO MySQL duy nhất trong toàn bộ ứng dụng.
 */
class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getConnection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $dbHost = env('DB_HOST', '127.0.0.1');
        $dbPort = env('DB_PORT', '3306');
        $dbName = env('DB_NAME', 'ltw_shop_cau_long');
        $dbUser = env('DB_USER', 'root');
        $dbPass = env('DB_PASS', '');

        try {
            self::$instance = new PDO(
                "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
                $dbUser,
                $dbPass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die(
                '<div style="font-family:Segoe UI,sans-serif;max-width:650px;margin:40px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:12px;color:#991b1b;">' .
                '<h2 style="margin-bottom:10px;">Không thể kết nối MySQL (' . htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8') . ')</h2>' .
                '<p>1. Mở <strong>XAMPP Control Panel</strong> và bật <strong>MySQL</strong>.</p>' .
                '<p>2. Kiểm tra cấu hình kết nối trong file <code>.env</code>.</p>' .
                '<p style="margin-top:10px;"><strong>Chi tiết:</strong> ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>' .
                '</div>'
            );
        }

        return self::$instance;
    }
}
