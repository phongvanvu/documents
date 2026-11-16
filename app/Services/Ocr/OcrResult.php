<?php

namespace App\Services\Ocr;

class OcrResult
{
    /**
     * @param  bool  $success  Trạng thái OCR thành công hay không
     * @param  string|null  $text  Toàn bộ chuỗi văn bản UTF-8 trích xuất được
     * @param  string|null  $searchablePdfPath  Đường dẫn tệp Searchable PDF tạo ra (relative hoặc absolute)
     * @param  string|null  $error  Thông báo lỗi nếu thất bại
     * @param  string  $engine  Tên engine xử lý
     * @param  array  $meta  Dữ liệu bổ sung (thời gian xử lý, số trang, ...)
     */
    public function __construct(
        public bool $success,
        public ?string $text = null,
        public ?string $searchablePdfPath = null,
        public ?string $error = null,
        public string $engine = 'unknown',
        public array $meta = []
    ) {}

    public static function successful(string $text, ?string $searchablePdfPath = null, string $engine = 'unknown', array $meta = []): self
    {
        return new self(
            success: true,
            text: trim($text),
            searchablePdfPath: $searchablePdfPath,
            error: null,
            engine: $engine,
            meta: $meta
        );
    }

    public static function failed(string $error, string $engine = 'unknown', array $meta = []): self
    {
        return new self(
            success: false,
            text: null,
            searchablePdfPath: null,
            error: $error,
            engine: $engine,
            meta: $meta
        );
    }
}
