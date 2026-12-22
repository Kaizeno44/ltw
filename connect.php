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

// Nạp các lớp OOP PHP (Tuần 7 - Chương 4.3 + Kiến trúc mở rộng Redis & RabbitMQ)
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Cart.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/ProductRepository.php';
require_once __DIR__ . '/classes/RedisCache.php';
require_once __DIR__ . '/classes/RabbitMQClient.php';

$pdo = Database::getConnection();
Cart::guardOwner();

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function vnd(float|int|string $price): string
{
    return number_format((float)$price, 0, ',', '.') . ' đ';
}

function current_cart_owner(): string
{
    return Cart::currentOwner();
}

function cart_count(): int
{
    return Cart::count();
}

function product_size_options(string $category): array
{
    return ProductRepository::sizeOptions($category);
}

/**
 * Lọc HTML an toàn cho mô tả soạn từ Rich Text Editor (giữ thẻ định dạng, loại bỏ script/XSS)
 */
function sanitize_html(?string $html): string
{
    $allowed = '<p><br><strong><b><em><i><u><s><ul><ol><li><h1><h2><h3><h4><blockquote><span><a>';
    $clean   = strip_tags((string)$html, $allowed);
    $clean   = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
    $clean   = preg_replace('/javascript\s*:/i', '', $clean) ?? $clean;
    return $clean;
}
