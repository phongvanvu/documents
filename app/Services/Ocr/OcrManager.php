<?php

namespace App\Services\Ocr;

use App\Models\SystemSetting;
use App\Services\Ocr\Contracts\OcrDriverInterface;
use App\Services\Ocr\Drivers\AiVisionDriver;
use App\Services\Ocr\Drivers\LocalOcrMyPdfDriver;
use App\Services\Ocr\Drivers\NullDriver;
use App\Services\Ocr\Drivers\PaperlessNgxDriver;
use Illuminate\Support\Manager;

class OcrManager extends Manager
{
    /**
     * Lấy tên driver mặc định từ cấu hình hệ thống hoặc CSDL.
     */
    public function getDefaultDriver(): string
    {
        try {
            $dbDriver = SystemSetting::get('ocr_driver');
            if (! empty($dbDriver)) {
                return $dbDriver;
            }
        } catch (\Throwable $e) {
            // Trường hợp chạy test hoặc chưa migrate CSDL
        }

        return config('ocr.default', 'paperless_ngx');
    }

    /**
     * Khởi tạo Driver Paperless-ngx.
     */
    public function createPaperlessNgxDriver(): OcrDriverInterface
    {
        $config = config('ocr.paperless_ngx', []);

        try {
            $dbUrl = SystemSetting::get('paperless_url');
            $dbToken = SystemSetting::get('paperless_token');
            if (! empty($dbUrl)) {
                $config['base_url'] = $dbUrl;
            }
            if (! empty($dbToken)) {
                $config['api_token'] = $dbToken;
            }
        } catch (\Throwable $e) {
        }

        return new PaperlessNgxDriver($config);
    }

    /**
     * Khởi tạo Driver Local (OCRmyPDF + Tesseract).
     */
    public function createLocalDriver(): OcrDriverInterface
    {
        return new LocalOcrMyPdfDriver(config('ocr.local', []));
    }

    /**
     * Khởi tạo Driver AI Vision OCR.
     */
    public function createAiVisionDriver(): OcrDriverInterface
    {
        $config = config('ocr.ai_vision', []);

        try {
            $dbKey = SystemSetting::get('ai_ocr_key');
            if (! empty($dbKey)) {
                $config['api_key'] = $dbKey;
            }
        } catch (\Throwable $e) {
        }

        return new AiVisionDriver($config);
    }

    /**
     * Khởi tạo Null Driver.
     */
    public function createNullDriver(): OcrDriverInterface
    {
        return new NullDriver;
    }

    /**
     * Kiểm tra tính năng OCR có đang được kích hoạt hay không.
     */
    public function isOcrEnabled(): bool
    {
        try {
            $val = SystemSetting::get('ocr_enabled');
            if ($val !== '' && $val !== null) {
                return filter_var($val, FILTER_VALIDATE_BOOLEAN);
            }
        } catch (\Throwable $e) {
        }

        return (bool) config('ocr.enabled', true);
    }
}
