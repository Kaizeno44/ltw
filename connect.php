<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

/**
 * Đọc biến môi trường từ file .env (chống lộ STK ngân hàng, mật khẩu DB, API Key khi đẩy lên GitHub)
 */
function load_env(string $filePath): void
{
    if (!is_file($filePath)) {
        return;
    }
    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val, " \t\n\r\0\x0B\"'");
        if ($key !== '' && !isset($_ENV[$key])) {
            $_ENV[$key] = $val;
            putenv("$key=$val");
        }
    }
}

function env(string $key, string $default = ''): string
{
    $val = $_ENV[$key] ?? getenv($key);
    return ($val === false || $val === null) ? $default : (string)$val;
}

load_env(__DIR__ . '/.env');

$dbHost = env('DB_HOST', '127.0.0.1');
$dbPort = env('DB_PORT', '3306');
$dbName = env('DB_NAME', 'ltw_shop_cau_long');
$dbUser = env('DB_USER', 'root');
$dbPass = env('DB_PASS', '');

try {
    $pdo = new PDO(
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

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function vnd(float|int|string $price): string
{
    return number_format((float)$price, 0, ',', '.') . ' đ';
}

function cart_count(): int
{
    return array_sum($_SESSION['cart'] ?? []);
}
