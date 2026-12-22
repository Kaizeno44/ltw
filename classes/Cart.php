<?php
declare(strict_types=1);

/**
 * Tuần 7 (Chương 4.2.4 Session + 4.3 OOP trong PHP):
 * Lớp Cart quản lý giỏ hàng hướng đối tượng, hỗ trợ phân loại Size
 * và tách biệt giỏ hàng theo chủ sở hữu (Guest / Customer / Admin).
 */
class Cart
{
    public static function currentOwner(): string
    {
        if (($_SESSION['role'] ?? '') === 'admin' && !empty($_SESSION['admin']['id'])) {
            return 'admin:' . (int)$_SESSION['admin']['id'];
        }
        if (($_SESSION['role'] ?? '') === 'customer' && !empty($_SESSION['user']['id'])) {
            return 'customer:' . (int)$_SESSION['user']['id'];
        }
        return 'guest';
    }

    public static function guardOwner(): void
    {
        if (empty($_SESSION['cart'])) {
            return;
        }
        $curOwner   = self::currentOwner();
        $savedOwner = (string)($_SESSION['cart_owner'] ?? '');
        if ($savedOwner !== '' && $savedOwner !== 'guest' && $savedOwner !== $curOwner) {
            $_SESSION['cart']       = [];
            $_SESSION['cart_owner'] = $curOwner;
        }
    }

    public static function count(): int
    {
        $total = 0;
        foreach (($_SESSION['cart'] ?? []) as $item) {
            $total += is_array($item) ? (int)($item['qty'] ?? 0) : (int)$item;
        }
        return $total;
    }

    public static function add(int $productId, string $size, int $qty, int $maxStock = 999): void
    {
        $cartKey    = $productId . '::' . $size;
        $existing   = $_SESSION['cart'][$cartKey] ?? null;
        $currentQty = is_array($existing) ? (int)($existing['qty'] ?? 0) : 0;

        $_SESSION['cart'][$cartKey] = [
            'product_id' => $productId,
            'size'       => $size,
            'qty'        => min(max(1, $maxStock), $currentQty + max(1, $qty)),
        ];
        $_SESSION['cart_owner'] = self::currentOwner();
    }

    public static function remove(string $cartKey): void
    {
        unset($_SESSION['cart'][$cartKey]);
    }

    public static function clear(): void
    {
        unset($_SESSION['cart'], $_SESSION['cart_owner']);
    }
}
