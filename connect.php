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

function current_cart_owner(): string
{
    if (($_SESSION['role'] ?? '') === 'admin' && !empty($_SESSION['admin']['id'])) {
        return 'admin:' . (int)$_SESSION['admin']['id'];
    }
    if (($_SESSION['role'] ?? '') === 'customer' && !empty($_SESSION['user']['id'])) {
        return 'customer:' . (int)$_SESSION['user']['id'];
    }
    return 'guest';
}

// Tự động bảo vệ giỏ hàng: nếu giỏ hàng thuộc về tài khoản khác (VD: Admin) thì tự làm sạch
if (!empty($_SESSION['cart'])) {
    $curOwner   = current_cart_owner();
    $savedOwner = (string)($_SESSION['cart_owner'] ?? '');
    if ($savedOwner !== '' && $savedOwner !== 'guest' && $savedOwner !== $curOwner) {
        $_SESSION['cart'] = [];
        $_SESSION['cart_owner'] = $curOwner;
    }
}

function cart_count(): int
{
    $total = 0;
    foreach (($_SESSION['cart'] ?? []) as $item) {
        $total += is_array($item) ? (int)($item['qty'] ?? 0) : (int)$item;
    }
    return $total;
}

/**
 * Danh sách size / phân loại theo danh mục sản phẩm (Vợt, Giày, Quần áo, Phụ kiện)
 */
function product_size_options(string $category): array
{
    $cat = mb_strtolower(trim($category), 'UTF-8');

    if (str_contains($cat, 'vợt')) {
        return [
            'label'   => 'Chọn phiên bản (Trọng lượng - Chu vi cán)',
            'options' => ['4U - G5', '3U - G5', '5U - G5'],
            'hint'    => 'Gợi ý: 4U (80–84g) phổ thông dễ đánh; 3U (85–89g) đầm tay thiên công; 5U (75–79g) siêu nhẹ trợ lực.',
        ];
    }
    if (str_contains($cat, 'giày')) {
        return [
            'label'   => 'Chọn Size giày (EU)',
            'options' => ['38', '39', '40', '41', '42', '43', '44'],
            'hint'    => 'Gợi ý: Bàn chân bè nên chọn tăng 0.5 – 1 size so với giày thể thao thường.',
        ];
    }
    if (str_contains($cat, 'áo') || str_contains($cat, 'quần') || str_contains($cat, 'váy')) {
        return [
            'label'   => 'Chọn Size trang phục',
            'options' => ['S', 'M', 'L', 'XL', 'XXL'],
            'hint'    => 'Form thể thao co giãn thoáng khí, thấm hút mồ hôi tốt.',
        ];
    }

    return [
        'label'   => 'Phân loại',
        'options' => ['Tiêu chuẩn (Free Size)'],
        'hint'    => '',
    ];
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
