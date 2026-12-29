<?php
declare(strict_types=1);

/**
 * Tuần 8 (Chương 4.7 - Mô hình MVC):
 * Front Controller mẫu minh họa điều phối tập trung qua Router:
 *   - http://localhost:8000/mvc.php?r=home
 *   - http://localhost:8000/mvc.php?r=news
 *   - http://localhost:8000/mvc.php?r=news&id=1
 */
require_once dirname(__DIR__) . '/config/connect.php';
// Autoloaded via vendor/autoload.php
// Autoloaded via vendor/autoload.php
// Autoloaded via vendor/autoload.php

$router = new Router();
$router->add('home', HomeController::class, 'index');
$router->add('news', NewsController::class, 'index');

$route = (string)($_GET['r'] ?? 'home');
$router->dispatch($route, $pdo);
