<?php

namespace App\Services\Ocr\Contracts;

use App\Services\Ocr\OcrResult;

interface OcrDriverInterface
{
    /**
     * Xử lý OCR một tệp tài liệu PDF hoặc hình ảnh scan.
     *
     * @param  string  $absolutePath  Đường dẫn tuyệt đối đến tệp cần xử lý
     * @param  array  $options  Các tham số cấu hình bổ sung
     */
    public function process(string $absolutePath, array $options = []): OcrResult;

    /**
     * Kiểm tra xem Driver này có khả dụng trong môi trường hiện tại không.
     */
    public function isAvailable(): bool;

    /**
     * Lấy tên định danh của Driver.
     */
    public function getName(): string;
}
