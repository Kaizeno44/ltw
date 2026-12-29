<?php
declare(strict_types=1);

/**
 * Tuần 7 (Chương 4.3 - OOP trong PHP):
 * Lớp ProductRepository đóng gói các thao tác truy vấn sản phẩm & cấu hình Size theo danh mục.
 */
class ProductRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function latestByCategory(string $category = '', int $limit = 8): array
    {
        $limit = max(1, min(40, $limit));
        if ($category !== '') {
            $stmt = $this->pdo->prepare("SELECT * FROM products WHERE category = :cat ORDER BY id DESC LIMIT {$limit}");
            $stmt->execute([':cat' => $category]);
            return $stmt->fetchAll();
        }
        return $this->pdo->query("SELECT * FROM products ORDER BY id DESC LIMIT {$limit}")->fetchAll();
    }

    public static function sizeOptions(string $category): array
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
     * Tự động nạp 1–2 đánh giá chân thực theo từng danh mục cho mọi sản phẩm chưa có đánh giá trong MySQL
     */
    public static function ensureReviewsSeeded(PDO $pdo): void
    {
        $missing = $pdo->query(
            'SELECT p.id, p.name, p.category, p.brand
             FROM products p
             LEFT JOIN reviews r ON r.product_id = p.id
             WHERE r.id IS NULL'
        )->fetchAll();

        if (empty($missing)) {
            return;
        }

        $buyers = [
            'Nguyễn Minh Tuấn', 'Trần Hoàng Nam', 'Lê Quốc Bảo', 'Phạm Gia Huy',
            'Võ Thanh Tùng', 'Đặng Hữu Phước', 'Bùi Đức Anh', 'Hoàng Nhật Minh',
            'Ngô Thảo Vy', 'Đỗ Khánh Linh', 'Huỳnh Ngọc Trâm', 'Phan Anh Khoa',
            'Trương Công Danh', 'Lý Trọng Nghĩa', 'Dương Hải Đăng', 'Vũ Thị Mai Anh',
            'Cao Xuân Trường', 'Tạ Quang Khải', 'Nguyễn Thùy Dung', 'Lâm Gia Khánh',
        ];

        $pools = [
            'vot' => [
                [5, 'Mình đặt bản 4U - G5 căng sẵn 10.5kg, đánh thực tế trên sân rất thoát cầu và trợ lực tốt. Shop đóng gói chống sốc kỹ, có đầy đủ tem chính hãng và mã bảo hành điện tử.'],
                [5, 'Đã cầm đánh được 3 buổi phong trào, đập cầu khá cắm và phản tạt linh hoạt, không bị rung đầu vợt. Rất đáng tiền trong tầm giá này!'],
                [4, 'Vợt ngoài đời sơn đẹp hơn trong ảnh, đũa vợt hơi đầm tay lúc mới làm quen nhưng đánh quen rồi phông cầu cuối sân nhẹ tênh. Giao hàng nhanh.'],
                [5, 'Mua cây này cho nhóm CLB đánh đôi cực ổn, xoay trở trên lưới nhanh. Nhân viên tư vấn chọn mức căng nhiệt tình, sẽ ủng hộ shop tiếp.'],
                [5, 'Cảm giác tiếp cầu rất rõ, điểm ngọt rộng nên đánh lệch tâm nhẹ vẫn cứu cầu ổn. Hài lòng từ chất lượng sản phẩm đến dịch vụ bảo hành của shop.'],
                [4, 'Thiết kế thể thao, trọng lượng 4U vừa tay người chơi phong trào trung bình khá. Đóng gói cẩn thận, nhận hàng sau 2 ngày.'],
            ],
            'giay' => [
                [5, 'Mình chọn tăng 0.5 size so với giày thường thì mang cực kỳ vừa chân. Đế bám sân thảm rất chắc, di chuyển ngang và bật nhảy đập cầu êm cổ chân.'],
                [5, 'Giày nhẹ, đệm gót êm, đánh liên tục 2 tiếng không bị đau lòng bàn chân. Form giày đẹp, đường keo sắc nét đúng hàng chính hãng.'],
                [4, 'Độ bám sân tốt, phần mũi giày ôm chân chắc chắn khi bước cứu cầu sát lưới. Thoáng khí ổn, đi lâu không bị bí chân.'],
                [5, 'Đã mua đôi thứ 2 tại shop, kiểm tra mã Seri bảo hành điện tử đầy đủ. Đế cao su chống trượt tốt cả trên sân gỗ lẫn sân thảm PVC.'],
                [5, 'Màu bên ngoài rất nổi bật, mang lên sân ai cũng hỏi. Giày ôm cổ chân giúp đổi hướng nhanh mà vẫn an tâm không lo lật sơ mi.'],
            ],
            'trangphuc' => [
                [5, 'Chất vải thể thao mỏng nhẹ, thấm hút mồ hôi cực nhanh. Mình đánh cầu buổi tối ra nhiều mồ hôi nhưng áo không bị dính người.'],
                [5, 'Đường may chắc chắn, form lên dáng gọn gàng đúng bảng size của shop. Giặt máy mấy lần vẫn giữ màu đẹp, không bị xù lông.'],
                [4, 'Vải co giãn 4 chiều thoải mái khi vươn tay đánh cầu cao. Giao hàng nhanh, đóng gói sạch sẽ.'],
                [5, 'Mua cả bộ cho đội đi đánh giải phong trào, ai mặc cũng khen mát và nhẹ. Giá hợp lý so với chất lượng chính hãng.'],
            ],
            'tui' => [
                [5, 'Túi rộng rãi, đựng thoải mái 3-4 cây vợt cùng ống cầu, quần áo và có ngăn để giày riêng rất sạch sẽ. Khóa kéo trơn mượt.'],
                [5, 'Có lớp lót cách nhiệt bảo vệ khung vợt khi đi ngoài nắng. Quai đeo có đệm mút êm vai, mang đi tập hằng ngày rất tiện.'],
                [4, 'Chất vải dày dặn, chống thấm nước nhẹ khi gặp mưa lất phất. Phối màu thể thao đẹp đúng như hình shop chụp.'],
            ],
            'other' => [
                [5, 'Hàng chính hãng dùng rất ổn định, chất lượng đúng như mô tả. Shop giao hàng nhanh và đóng gói cẩn thận.'],
                [5, 'Đã dùng thử trên sân thấy rất bền và đáng tiền, anh em trong CLB cũng đặt thêm mấy bộ. Sẽ tiếp tục ủng hộ Shop Cầu Lông!'],
                [4, 'Sản phẩm hoàn thiện tốt, giá hợp lý, hỗ trợ tư vấn nhanh. Rất hài lòng với trải nghiệm mua hàng tại shop.'],
            ],
        ];

        $ins = $pdo->prepare(
            'INSERT INTO reviews (product_id, user_name, rating, content, created_at)
             VALUES (:pid, :name, :rating, :content, :created)'
        );

        $pdo->beginTransaction();
        try {
            foreach ($missing as $p) {
                $pid = (int)$p['id'];
                $cat = mb_strtolower((string)$p['category'], 'UTF-8');

                if (str_contains($cat, 'vợt')) {
                    $pool = $pools['vot'];
                } elseif (str_contains($cat, 'giày')) {
                    $pool = $pools['giay'];
                } elseif (str_contains($cat, 'áo') || str_contains($cat, 'quần') || str_contains($cat, 'váy')) {
                    $pool = $pools['trangphuc'];
                } elseif (str_contains($cat, 'túi') || str_contains($cat, 'balo')) {
                    $pool = $pools['tui'];
                } else {
                    $pool = $pools['other'];
                }

                // Mỗi sản phẩm tạo 1 hoặc 2 đánh giá khác nhau (xác định ổn định theo id)
                $reviewCount = ($pid % 3 === 0) ? 1 : 2;
                $poolCount   = count($pool);
                $buyerCount  = count($buyers);

                for ($i = 0; $i < $reviewCount; $i++) {
                    $bIdx = ($pid * 3 + $i * 7) % $buyerCount;
                    $rIdx = ($pid + $i * 2) % $poolCount;
                    [$rating, $text] = $pool[$rIdx];

                    $daysAgo   = 2 + (($pid * 5 + $i * 11) % 42);
                    $hoursAgo  = ($pid + $i * 3) % 18;
                    $createdAt = date('Y-m-d H:i:s', strtotime("-{$daysAgo} days -{$hoursAgo} hours"));

                    $ins->execute([
                        ':pid'     => $pid,
                        ':name'    => $buyers[$bIdx],
                        ':rating'  => $rating,
                        ':content' => $text,
                        ':created' => $createdAt,
                    ]);
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
        }
    }
}
