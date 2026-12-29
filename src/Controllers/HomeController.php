<?php
declare(strict_types=1);

require_once __DIR__ . '/../Core/BaseController.php';
require_once __DIR__ . '/../Models/ProductModel.php';

/**
 * Tuần 8 (Chương 4.7 - Mô hình MVC):
 * HomeController điều phối dữ liệu Trang chủ từ ProductModel sang View `app/Views/home.php`.
 */
class HomeController extends BaseController
{
    public function index(): void
    {
        $selectedTab  = trim((string)($_GET['tab'] ?? ''));
        $productModel = new ProductModel($this->pdo);
        $products     = $productModel->getFeaturedByCategory($selectedTab, 8);

        $tabs = [
            ''              => 'Tất cả',
            'Vợt cầu lông'  => 'Vợt Cầu Lông',
            'Giày cầu lông' => 'Giày Cầu Lông',
            'Áo cầu lông'   => 'Áo Cầu Lông',
            'Váy cầu lông'  => 'Váy cầu lông',
            'Quần cầu lông' => 'Quần Cầu Lông',
        ];

        $this->render('home', [
            'activePage'  => 'home',
            'pageTitle'   => 'Shop Cầu Lông - Cửa Hàng Cầu Lông Số 1 Việt Nam',
            'selectedTab' => $selectedTab,
            'products'    => $products,
            'tabs'        => $tabs,
        ]);
    }
}
