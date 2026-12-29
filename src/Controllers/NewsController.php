<?php
declare(strict_types=1);

require_once __DIR__ . '/../Core/BaseController.php';
require_once __DIR__ . '/../Models/NewsModel.php';

/**
 * Tuần 8 (Chương 4.7 - Mô hình MVC):
 * NewsController điều phối Trang Tin tức & Chi tiết bài viết từ NewsModel sang View `app/Views/news.php`.
 */
class NewsController extends BaseController
{
    public function index(): void
    {
        $newsModel  = new NewsModel($this->pdo);
        $articleId  = (int)($_GET['id'] ?? 0);
        $catFilter  = trim((string)($_GET['category'] ?? ''));
        $categories = $newsModel->getCategories();

        $article  = null;
        $related  = [];
        $articles = [];

        if ($articleId > 0) {
            $article = $newsModel->findByIdAndIncrementViews($articleId);
            if ($article) {
                $related = $newsModel->getRelated($articleId, 3);
            }
        }

        if (!$article) {
            $articles = $newsModel->getAll($catFilter);
        }

        $pageTitle = $article
            ? ($article['title'] . ' - Tin tức Shop Cầu Lông')
            : 'Tin tức & Kiến thức Cầu Lông - Shop Cầu Lông';

        $this->render('news', [
            'activePage' => 'news',
            'pageTitle'  => $pageTitle,
            'article'    => $article,
            'related'    => $related,
            'articles'   => $articles,
            'categories' => $categories,
            'catFilter'  => $catFilter,
        ]);
    }
}
