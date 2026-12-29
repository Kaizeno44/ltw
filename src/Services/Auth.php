<?php
declare(strict_types=1);

/**
 * Tuần 7 (Chương 4.2.4 Cookie & Session + 4.3 OOP trong PHP):
 * Lớp Auth xử lý đăng nhập phân quyền (Admin / Customer), Cookie ghi nhớ và đăng xuất.
 */
class Auth
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function isAdmin(): bool
    {
        return ($_SESSION['role'] ?? '') === 'admin' && !empty($_SESSION['admin']);
    }

    public function isCustomer(): bool
    {
        return ($_SESSION['role'] ?? '') === 'customer' && !empty($_SESSION['user']);
    }

    /**
     * Xác thực đăng nhập tự động theo Role (ưu tiên bảng admin, sau đó bảng users).
     * Trả về 'admin' | 'customer' | null
     */
    public function attemptLogin(string $loginId, string $password, bool $remember = false): ?string
    {
        // 1. Kiểm tra role ADMIN
        $admStmt = $this->pdo->prepare('SELECT * FROM admin WHERE username = :u OR email = :e LIMIT 1');
        $admStmt->execute([':u' => $loginId, ':e' => $loginId]);
        $admin = $admStmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['user'], $_SESSION['cart']);
            $_SESSION['admin']      = $admin;
            $_SESSION['role']       = 'admin';
            $_SESSION['cart_owner'] = 'admin:' . (int)$admin['id'];
            $this->handleRememberCookie($loginId, $remember);
            return 'admin';
        }

        // 2. Kiểm tra role KHÁCH HÀNG
        $uStmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :em LIMIT 1');
        $uStmt->execute([':em' => $loginId]);
        $user = $uStmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $newOwner = 'customer:' . (int)$user['id'];
            if (($_SESSION['cart_owner'] ?? 'guest') !== 'guest' && ($_SESSION['cart_owner'] ?? '') !== $newOwner) {
                unset($_SESSION['cart']);
            }
            unset($_SESSION['admin']);
            $_SESSION['user']       = $user;
            $_SESSION['role']       = 'customer';
            $_SESSION['cart_owner'] = $newOwner;
            $this->handleRememberCookie($loginId, $remember);
            return 'customer';
        }

        return null;
    }

    public static function logout(): void
    {
        unset($_SESSION['user'], $_SESSION['admin'], $_SESSION['role'], $_SESSION['cart'], $_SESSION['cart_owner']);
    }

    private function handleRememberCookie(string $loginId, bool $remember): void
    {
        if ($remember) {
            setcookie('remember_login', $loginId, time() + 86400 * 30, '/', '', false, true);
        } else {
            setcookie('remember_login', '', time() - 3600, '/');
        }
    }
}
