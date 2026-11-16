<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OCR Enabled
    |--------------------------------------------------------------------------
    | Cho phép bật/tắt chức năng tự động nhận diện quang học OCR khi tải văn bản.
    */
    'enabled' => env('OCR_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Default OCR Driver
    |--------------------------------------------------------------------------
    | Driver mặc định: 'paperless_ngx', 'local', hoặc 'ai_vision'
    */
    'default' => env('OCR_DRIVER', 'paperless_ngx'),

    /*
    |--------------------------------------------------------------------------
    | Paperless-ngx Configuration
    |--------------------------------------------------------------------------
    | Cấu hình kết nối tới hệ thống Paperless-ngx qua REST API.
    */
    'paperless_ngx' => [
        'base_url' => env('PAPERLESS_URL', 'http://127.0.0.1:8000'),
        'api_token' => env('PAPERLESS_TOKEN', ''),
        'language' => env('PAPERLESS_LANGUAGE', 'vie'),
        'timeout' => (int) env('PAPERLESS_TIMEOUT', 120),
    ],

    /*
    |--------------------------------------------------------------------------
    | Local OCR Engine Configuration (OCRmyPDF + Tesseract)
    |--------------------------------------------------------------------------
    | Cấu hình chạy các công cụ CLI trực tiếp trên máy chủ.
    */
    'local' => [
        'ocrmypdf_binary' => env('OCRMYPDF_PATH', 'ocrmypdf'),
        'tesseract_binary' => env('TESSERACT_PATH', 'tesseract'),
        'language' => env('OCR_LOCAL_LANGUAGE', 'vie+eng'),
        'timeout' => (int) env('OCR_LOCAL_TIMEOUT', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Vision OCR Configuration
    |--------------------------------------------------------------------------
    | Cấu hình nhận diện quang học chất lượng cao thông qua AI API.
    */
    'ai_vision' => [
        'provider' => env('AI_OCR_PROVIDER', 'gemini'),
        'api_key' => env('AI_OCR_KEY', ''),
        'model' => env('AI_OCR_MODEL', 'gemini-2.0-flash'),
        'timeout' => (int) env('AI_OCR_TIMEOUT', 60),
    ],
];
