<?php
declare(strict_types=1);

/**
 * Đọc toàn bộ cấu hình thanh toán SePay từ file .env
 * (Không lưu trực tiếp STK hay API Key trong file PHP để an toàn khi đẩy lên GitHub)
 */
return [
    'bank_code'       => env('SEPAY_BANK_CODE', 'MB'),
    'bank_name'       => env('SEPAY_BANK_NAME', 'MB Bank'),
    'account_no'      => env('SEPAY_ACCOUNT_NO', ''),
    'account_name'    => env('SEPAY_ACCOUNT_NAME', 'SHOP CAU LONG SPORTS'),
    'webhook_api_key' => env('SEPAY_WEBHOOK_API_KEY', ''),
];
