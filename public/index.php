<?php
declare(strict_types=1);

/**
 * Trang chủ Shop Cầu Lông — vận hành theo mô hình MVC (Tuần 8 - Chương 4.7):
 * Entry -> HomeController -> ProductModel (MySQL) -> View (app/Views/home.php)
 */
require_once dirname(__DIR__) . '/config/connect.php';
// Autoloaded via vendor/autoload.php

(new HomeController($pdo))->index();
