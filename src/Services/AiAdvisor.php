<?php
declare(strict_types=1);

/**
 * Chatbot AI Tư vấn Cầu Lông theo kiến trúc RAG Mini:
 *  1. Nhận diện ý định (Hỏi mua / tư vấn sản phẩm vs. Trò chuyện thông thường) để KHÔNG xả thẻ sản phẩm bừa bãi.
 *  2. Retrieve: Truy vấn sản phẩm thật từ MySQL khi khách hỏi về vợt, giày, trang phục, ngân sách, hãng.
 *  3. Generate: Gọi Gemini API (fix lỗi HTTP/2 & IPv6 trên XAMPP Windows, tự động fallback model).
 */
class AiAdvisor
{
    private PDO $pdo;
    private string $apiKey;
    private string $primaryModel;

    public function __construct(PDO $pdo)
    {
        $this->pdo          = $pdo;
        $this->apiKey       = trim(env('GEMINI_API_KEY', ''));
        $rawModel           = trim(env('GEMINI_MODEL', 'gemini-3.5-flash-lite'));
        $this->primaryModel = preg_replace('/^models\//i', '', $rawModel) ?: 'gemini-3.5-flash-lite';
    }

    /**
     * @param array<int, array{role:string, text:string}> $history
     * @return array{ok:bool, reply:string, products:array<int, array<string, mixed>>, source:string, model_used:string}
     */
    public function ask(string $question, array $history = []): array
    {
        $question = trim($question);
        if ($question === '') {
            return [
                'ok'         => false,
                'reply'      => 'Bạn cứ nhắn bất kỳ câu hỏi nào, mình sẵn sàng trò chuyện và tư vấn cầu lông cho bạn nhé!',
                'products'   => [],
                'source'     => 'validation',
                'model_used' => '',
            ];
        }

        $isShopping      = $this->hasShoppingIntent($question);
        $matchedProducts = $isShopping ? $this->retrieveProducts($question) : [];
        $currentUserName = $this->getLoggedInName();

        if ($this->apiKey === '') {
            return [
                'ok'         => true,
                'reply'      => $this->buildNaturalFallback($question, $matchedProducts, $isShopping, $currentUserName),
                'products'   => $isShopping ? $this->formatProductsForUi(array_slice($matchedProducts, 0, 4)) : [],
                'source'     => 'local_rag',
                'model_used' => 'Local RAG (Chưa có GEMINI_API_KEY)',
            ];
        }

        $models = array_values(array_unique(array_filter([
            $this->primaryModel,
            'gemini-3.8-flash',
            'gemini-3.5-flash-lite',
            'gemini-3.1-pro-preview',
            'gemini-flash-latest',
        ])));

        $systemPrompt = $this->buildSystemPrompt($matchedProducts, $isShopping, $currentUserName);
        $contents     = $this->buildContents($question, $history);

        $lastErr = '';
        foreach ($models as $model) {
            $res = $this->callGemini($model, $systemPrompt, $contents);
            if ($res['ok'] && $res['text'] !== '') {
                return [
                    'ok'         => true,
                    'reply'      => $res['text'],
                    'products'   => $isShopping ? $this->formatProductsForUi(array_slice($matchedProducts, 0, 4)) : [],
                    'source'     => 'gemini',
                    'model_used' => $model,
                ];
            }
            $lastErr = $res['error'];
            if (!in_array($res['status'], [0, 404, 429, 500, 503], true)) {
                break;
            }
        }

        return [
            'ok'         => true,
            'reply'      => $this->buildNaturalFallback($question, $matchedProducts, $isShopping, $currentUserName)
                            . "\n\n*(Trạng thái kết nối Gemini: {$lastErr})*",
            'products'   => $isShopping ? $this->formatProductsForUi(array_slice($matchedProducts, 0, 4)) : [],
            'source'     => 'local_fallback',
            'model_used' => 'Fallback',
        ];
    }

    private function getLoggedInName(): string
    {
        if (($_SESSION['role'] ?? '') === 'customer' && !empty($_SESSION['user']['name'])) {
            return (string)$_SESSION['user']['name'];
        }
        if (($_SESSION['role'] ?? '') === 'admin' && !empty($_SESSION['admin']['username'])) {
            return 'Admin ' . (string)$_SESSION['admin']['username'];
        }
        return '';
    }

    /**
     * Phân biệt câu hỏi có ý định tìm/mua/tư vấn sản phẩm cầu lông hay chỉ là trò chuyện thông thường
     */
    private function hasShoppingIntent(string $question): bool
    {
        $q = mb_strtolower($question, 'UTF-8');
        $keywords = [
            'vợt', 'giày', 'áo', 'quần', 'váy', 'balo', 'túi', 'ống cầu', 'quả cầu',
            'phụ kiện', 'quấn cán', 'cước', 'đan vợt', 'mức căng',
            'yonex', 'lining', 'li-ning', 'victor', 'mizuno', 'taro', 'kumpoo', 'asics', 'kawasaki',
            'astrox', 'arcsaber', 'bladex', 'halbertec', 'axforce', 'ryuga', 'wave claw',
            'mua', 'giá', 'triệu', 'trieu', 'tư vấn', 'gợi ý', 'so sánh', 'chọn', 'size', '3u', '4u', '5u',
            'thiên công', 'phản tạt', 'chân bè', 'người mới', 'bảo hành', 'sản phẩm', 'hàng',
        ];
        foreach ($keywords as $kw) {
            if (str_contains($q, $kw)) {
                return true;
            }
        }
        return (bool)preg_match('/\d+\s*(tr|triệu|k|nghìn|đ)/u', $q);
    }

    private function retrieveProducts(string $question): array
    {
        $qLower = mb_strtolower($question, 'UTF-8');

        $category = '';
        $catMap   = [
            'vợt'      => 'Vợt cầu lông',
            'giày'     => 'Giày cầu lông',
            'áo'       => 'Áo cầu lông',
            'quần'     => 'Quần cầu lông',
            'váy'      => 'Váy cầu lông',
            'balo'     => 'Túi cầu lông',
            'túi'      => 'Túi cầu lông',
            'ống cầu'  => 'Ống cầu lông',
            'quả cầu'  => 'Ống cầu lông',
            'phụ kiện' => 'Phụ kiện cầu lông',
            'quấn cán' => 'Phụ kiện cầu lông',
            'cước'     => 'Phụ kiện cầu lông',
        ];
        foreach ($catMap as $kw => $catName) {
            if (str_contains($qLower, $kw)) {
                $category = $catName;
                break;
            }
        }

        $brand    = '';
        $brandMap = [
            'yonex'    => 'Yonex',
            'li-ning'  => 'Lining',
            'lining'   => 'Lining',
            'victor'   => 'Victor',
            'mizuno'   => 'Mizuno',
            'taro'     => 'Taro',
            'kumpoo'   => 'Kumpoo',
            'asics'    => 'Asics',
            'kawasaki' => 'Kawasaki',
            'vnb'      => 'VNB',
        ];
        foreach ($brandMap as $kw => $bName) {
            if (str_contains($qLower, $kw)) {
                $brand = $bName;
                break;
            }
        }

        $minPrice = null;
        $maxPrice = null;
        if (preg_match('/(?:dưới|duoi|tối đa|nhỏ hơn|<|tầm|khoảng|khoang)\s*(\d+(?:[.,]\d+)?)\s*(triệu|trieu|tr|củ|k|nghìn)/u', $qLower, $m)) {
            $num  = (float)str_replace(',', '.', $m[1]);
            $unit = $m[2];
            $val  = in_array($unit, ['k', 'nghìn'], true) ? $num * 1000 : $num * 1000000;
            if (str_contains($m[0], 'tầm') || str_contains($m[0], 'khoảng') || str_contains($m[0], 'khoang')) {
                $minPrice = max(0, $val * 0.7);
                $maxPrice = $val * 1.25;
            } else {
                $maxPrice = $val;
            }
        } elseif (preg_match('/(?:trên|tren|hơn|>)\s*(\d+(?:[.,]\d+)?)\s*(triệu|trieu|tr|củ|k)/u', $qLower, $m)) {
            $num      = (float)str_replace(',', '.', $m[1]);
            $minPrice = $m[2] === 'k' ? $num * 1000 : $num * 1000000;
        }

        $where = ["stock > 0", "brand <> 'Shop Cầu Lông'"];
        $bind  = [];

        if ($category !== '') {
            $where[]      = 'category = :cat';
            $bind[':cat'] = $category;
        }
        if ($brand !== '') {
            $where[]        = 'brand = :brand';
            $bind[':brand'] = $brand;
        }
        if ($minPrice !== null) {
            $where[]       = 'price >= :minp';
            $bind[':minp'] = $minPrice;
        }
        if ($maxPrice !== null) {
            $where[]       = 'price <= :maxp';
            $bind[':maxp'] = $maxPrice;
        }

        $orderBy = ($maxPrice !== null) ? 'price DESC, id DESC' : 'id DESC';
        $sql     = 'SELECT id, name, image, price, old_price, brand, category, specs, promotion, stock
                    FROM products
                    WHERE ' . implode(' AND ', $where) . "
                    ORDER BY {$orderBy} LIMIT 8";
        $st = $this->pdo->prepare($sql);
        $st->execute($bind);
        $rows = $st->fetchAll();

        if (empty($rows) && $category !== '') {
            $st2 = $this->pdo->prepare("SELECT id, name, image, price, old_price, brand, category, specs, promotion, stock FROM products WHERE stock > 0 AND brand <> 'Shop Cầu Lông' AND category = :cat ORDER BY price ASC LIMIT 6");
            $st2->execute([':cat' => $category]);
            $rows = $st2->fetchAll();
        }
        if (empty($rows)) {
            $rows = $this->pdo->query("SELECT id, name, image, price, old_price, brand, category, specs, promotion, stock FROM products WHERE stock > 0 AND brand <> 'Shop Cầu Lông' AND category = 'Vợt cầu lông' ORDER BY id DESC LIMIT 6")->fetchAll();
        }

        return $rows;
    }

    private function buildSystemPrompt(array $products, bool $isShopping, string $userName): string
    {
        $userContext = $userName !== ''
            ? "Khách hàng hiện đang đăng nhập với tên: {$userName}."
            : 'Khách hàng hiện chưa đăng nhập (khách vãng lai).';

        $base = <<<PROMPT
Bạn là Trợ lý AI thân thiện, dí dỏm và am hiểu cầu lông của cửa hàng "Shop Cầu Lông Sports" tại Việt Nam (Hotline: 0925 931 331).
{$userContext}

Phong cách giao tiếp:
- Trả lời tự nhiên như người thật, gần gũi, KHÔNG cứng nhắc hay máy móc.
- Nếu khách hỏi chuyện phiếm, chào hỏi hoặc hỏi thông tin ngoài lề (ví dụ: "tôi tên là gì", "bạn là ai", "chào bạn"), hãy trò chuyện tự nhiên, vui vẻ và trả lời đúng câu hỏi đó — KHÔNG ép bán hàng hay liệt kê sản phẩm khi khách không hỏi mua.
- Nếu khách hỏi tư vấn vợt, giày, size, mức căng cước hoặc sản phẩm: CHỈ gợi ý các sản phẩm CÓ THẬT trong danh sách kho hàng bên dưới (không bịa tên/giá), giải thích ngắn gọn lý do phù hợp (100–200 từ).
PROMPT;

        if (!$isShopping || empty($products)) {
            return $base;
        }

        $catalogLines = [];
        foreach ($products as $p) {
            $catalogLines[] = sprintf(
                '- [ID #%d] %s | Hãng: %s | Danh mục: %s | Giá: %s | Kho: %d | Thông số: %s',
                (int)$p['id'],
                $p['name'],
                $p['brand'],
                $p['category'],
                vnd($p['price']),
                (int)$p['stock'],
                $p['specs'] ?: 'Chính hãng'
            );
        }

        return $base . "\n\nDANH SÁCH SẢN PHẨM THẬT TRONG KHO PHÙ HỢP:\n" . implode("\n", $catalogLines);
    }

    /** @param array<int, array{role:string, text:string}> $history */
    private function buildContents(string $question, array $history): array
    {
        $contents = [];
        $recent   = array_slice($history, -8);
        foreach ($recent as $msg) {
            $role = ($msg['role'] ?? '') === 'model' ? 'model' : 'user';
            $text = trim((string)($msg['text'] ?? ''));
            if ($text !== '') {
                $contents[] = [
                    'role'  => $role,
                    'parts' => [['text' => $text]],
                ];
            }
        }
        $contents[] = [
            'role'  => 'user',
            'parts' => [['text' => $question]],
        ];
        return $contents;
    }

    /** @return array{ok:bool, status:int, text:string, error:string} */
    private function callGemini(string $model, string $systemPrompt, array $contents): array
    {
        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            rawurlencode($model),
            rawurlencode($this->apiKey)
        );

        $payload = json_encode([
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents'         => $contents,
            'generationConfig' => [
                'temperature'     => 0.75,
                'maxOutputTokens' => 700,
            ],
        ], JSON_UNESCAPED_UNICODE);

        $raw    = false;
        $status = 0;
        $err    = '';

        // Cách 1: cURL ép HTTP/1.1 + IPv4 (khắc phục lỗi "Recv failure: Connection was reset" trên XAMPP Windows)
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Expect:'],
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => 25,
                CURLOPT_USERAGENT      => 'ShopCauLong-PHP/1.0',
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
            ]);
            $raw    = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err    = curl_error($ch);
            curl_close($ch);
        }

        // Cách 2: Nếu cURL vẫn gặp lỗi kết nối mạng -> tự động thử lại bằng PHP Stream TLS
        if ($raw === false) {
            $ctx = stream_context_create([
                'http' => [
                    'method'           => 'POST',
                    'header'           => "Content-Type: application/json\r\nConnection: close\r\n",
                    'content'          => $payload,
                    'protocol_version' => 1.1,
                    'timeout'          => 25,
                    'ignore_errors'    => true,
                ],
                'ssl' => [
                    'verify_peer'      => false,
                    'verify_peer_name' => false,
                ],
            ]);
            $raw = @file_get_contents($url, false, $ctx);
            if ($raw !== false) {
                $status = 200;
                if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                    $status = (int)$m[1];
                }
            } else {
                return ['ok' => false, 'status' => 0, 'text' => '', 'error' => $err ?: 'Không kết nối được máy chủ Google Gemini'];
            }
        }

        $data = json_decode((string)$raw, true);
        if ($status < 200 || $status >= 300) {
            $apiMsg = (string)($data['error']['message'] ?? "HTTP {$status}");
            return ['ok' => false, 'status' => $status, 'text' => '', 'error' => $apiMsg];
        }

        $parts = $data['candidates'][0]['content']['parts'] ?? [];
        $text  = '';
        foreach ($parts as $part) {
            if (isset($part['text'])) {
                $text .= $part['text'];
            }
        }

        return ['ok' => trim($text) !== '', 'status' => $status, 'text' => trim($text), 'error' => ''];
    }

    private function buildNaturalFallback(string $question, array $products, bool $isShopping, string $userName): string
    {
        $q = mb_strtolower($question, 'UTF-8');

        if (!$isShopping) {
            if (str_contains($q, 'tên') && (str_contains($q, 'tôi') || str_contains($q, 'mình'))) {
                return $userName !== ''
                    ? "Chào **{$userName}**! Theo tài khoản đang đăng nhập trên hệ thống thì tên của bạn là **{$userName}** đó. Bạn cần mình hỗ trợ gì không?"
                    : 'Hiện bạn chưa đăng nhập tài khoản nên mình chưa biết tên bạn nè. Bạn cứ giới thiệu tên hoặc hỏi mình bất kỳ điều gì về cầu lông nhé!';
            }
            if (preg_match('/^(chào|hello|hi|xin chào|hey)\b/u', $q)) {
                $greet = $userName !== '' ? "Chào **{$userName}**!" : 'Chào bạn!';
                return "{$greet} Mình là trợ lý AI của Shop Cầu Lông. Hôm nay bạn muốn trò chuyện hay cần tư vấn vợt, giày cầu lông cứ nhắn mình nhé!";
            }
            return 'Hehe, câu này hơi ngoài chủ đề cầu lông một chút! Nếu bạn cần tư vấn chọn vợt, giày, size hay mức căng cước phù hợp thì cứ nhắn mình hỗ trợ ngay nhé.';
        }

        $lines = ["Mình đã tìm được các mẫu chính hãng phù hợp nhất trong kho của Shop Cầu Lông cho bạn:"];
        foreach (array_slice($products, 0, 4) as $p) {
            $lines[] = '• **' . $p['name'] . '** — ' . vnd($p['price']) . ' (' . $p['brand'] . ')';
        }
        $lines[] = 'Bạn bấm vào thẻ sản phẩm bên dưới để xem thông số chi tiết và chọn Size nhé!';
        return implode("\n", $lines);
    }

    private function formatProductsForUi(array $products): array
    {
        return array_map(fn($p) => [
            'id'         => (int)$p['id'],
            'name'       => (string)$p['name'],
            'image'      => (string)$p['image'],
            'brand'      => (string)$p['brand'],
            'price_text' => vnd($p['price']),
            'url'        => 'chi-tiet-san-pham.php?id=' . (int)$p['id'],
        ], $products);
    }
}
