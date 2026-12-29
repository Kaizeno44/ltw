<?php
declare(strict_types=1);

/**
 * Trang Tin tức Shop Cầu Lông — vận hành theo mô hình MVC (Tuần 8 - Chương 4.7):
 * Entry -> NewsController -> NewsModel (MySQL) -> View (app/Views/news.php)
 */
require_once dirname(__DIR__) . '/config/connect.php';
// Autoloaded via vendor/autoload.php

(new NewsController($pdo))->index();
