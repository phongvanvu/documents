<?php

namespace App\Services\Ocr\Drivers;

use App\Services\Ocr\Contracts\OcrDriverInterface;
use App\Services\Ocr\OcrResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiVisionDriver implements OcrDriverInterface
{
    protected string $apiKey;

    protected string $model;

    protected int $timeout;

    public function __construct(array $config = [])
    {
        $this->apiKey = $config['api_key'] ?? config('ocr.ai_vision.api_key', env('GEMINI_API_KEY', ''));
        $this->model = $config['model'] ?? config('ocr.ai_vision.model', 'gemini-2.0-flash');
        $this->timeout = (int) ($config['timeout'] ?? config('ocr.ai_vision.timeout', 60));
    }

    public function getName(): string
    {
        return 'ai_vision';
    }

    public function isAvailable(): bool
    {
        return ! empty($this->apiKey);
    }

    public function process(string $absolutePath, array $options = []): OcrResult
    {
        if (! file_exists($absolutePath)) {
            return OcrResult::failed("Không tìm thấy tệp: {$absolutePath}", $this->getName());
        }

        if (empty($this->apiKey)) {
            return OcrResult::failed('Chưa cấu hình API Key cho AI Vision OCR.', $this->getName());
        }

        try {
            $mimeType = mime_content_type($absolutePath) ?: 'application/pdf';
            $fileData = base64_encode(file_get_contents($absolutePath));

            $prompt = 'Bạn là trợ lý OCR văn bản chuyên nghiệp. Hãy trích xuất toàn bộ nội dung chữ (OCR) trong tài liệu này với độ chính xác cao nhất. '.
                      'Đặc biệt chú ý giữ đúng 100% các dấu thanh tiếng Việt (huyền, sắc, hỏi, ngã, nặng), số hiệu văn bản, ngày tháng năm, cơ quan ban hành và toàn văn nội dung quy định. '.
                      'Chỉ xuất ra nội dung văn bản thuần túy, không thêm lời chào, không thêm markdown giải thích.';

            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}";

            $response = Http::timeout($this->timeout)->post($endpoint, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                            [
                                'inlineData' => [
                                    'mimeType' => $mimeType,
                                    'data' => $fileData,
                                ],
                            ],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.1,
                ],
            ]);

            if (! $response->successful()) {
                $err = "AI Vision OCR API thất bại: HTTP {$response->status()} - {$response->body()}";
                Log::error($err);

                return OcrResult::failed($err, $this->getName());
            }

            $json = $response->json();
            $ocrText = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';

            return OcrResult::successful(
                text: $ocrText,
                searchablePdfPath: null,
                engine: $this->getName(),
                meta: [
                    'model' => $this->model,
                ]
            );
        } catch (\Throwable $e) {
            Log::error('AiVisionDriver Exception: '.$e->getMessage());

            return OcrResult::failed('Lỗi gọi AI OCR: '.$e->getMessage(), $this->getName());
        }
    }
}
