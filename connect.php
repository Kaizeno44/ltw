<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'ltw_shop_cau_long';
$dbUser = 'root';
$dbPass = '';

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
        '<h2 style="margin-bottom:10px;">Không thể kết nối MySQL (webcaulong)</h2>' .
        '<p>1. Mở <strong>XAMPP Control Panel</strong> và bật <strong>MySQL</strong>.</p>' .
        '<p>2. Vào <strong>http://localhost/phpmyadmin</strong> → Import file <code>webcaulong.sql</code>.</p>' .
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
