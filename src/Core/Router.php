<?php
declare(strict_types=1);

/**
 * Tuần 8 (Chương 4.7 - Mô hình MVC):
 * Lớp Router điều phối Front Controller (mvc.php?r=home | mvc.php?r=news) tới Controller tương ứng.
 */
class Router
{
    /** @var array<string, array{0: string, 1: string}> */
    private array $routes = [];

    public function add(string $route, string $controllerClass, string $action): void
    {
        $this->routes[$route] = [$controllerClass, $action];
    }

    public function dispatch(string $route, PDO $pdo): void
    {
        $key = trim($route, '/');
        if ($key === '') {
            $key = 'home';
        }

        if (!isset($this->routes[$key])) {
            http_response_code(404);
            echo '<h1>404 - Route không tồn tại</h1>';
            return;
        }

        [$controllerClass, $method] = $this->routes[$key];
        $controller = new $controllerClass($pdo);
        $controller->$method();
    }
}
