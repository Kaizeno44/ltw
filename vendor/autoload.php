<?php
declare(strict_types=1);

/**
 * Autoloader chuẩn PSR-4 / Classmap cho thư mục src/ (tương thích Composer vendor/autoload.php).
 * Khi chạy `composer dump-autoload` trên máy có Composer, file này sẽ được Composer quản lý tự động.
 */
spl_autoload_register(function (string $class): void {
    $srcDirs = [
        dirname(__DIR__) . '/src/Core/',
        dirname(__DIR__) . '/src/Controllers/',
        dirname(__DIR__) . '/src/Models/',
        dirname(__DIR__) . '/src/Services/',
    ];

    $shortName = str_contains($class, '\\') ? substr($class, strrpos($class, '\\') + 1) : $class;

    foreach ($srcDirs as $dir) {
        $file = $dir . $shortName . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
