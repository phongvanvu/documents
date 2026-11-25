<?php

namespace App\Services\Ocr\Drivers;

use App\Services\Ocr\Contracts\OcrDriverInterface;
use App\Services\Ocr\OcrResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaperlessNgxDriver implements OcrDriverInterface
{
    protected string $baseUrl;

    protected string $apiToken;

    protected string $language;

    protected int $timeout;

    public function __construct(array $config = [])
    {
        $this->baseUrl = rtrim($config['base_url'] ?? config('ocr.paperless_ngx.base_url', 'http://127.0.0.1:8000'), '/');
        $this->apiToken = $config['api_token'] ?? config('ocr.paperless_ngx.api_token', '');
        $this->language = $config['language'] ?? config('ocr.paperless_ngx.language', 'vie');
        $this->timeout = (int) ($config['timeout'] ?? config('ocr.paperless_ngx.timeout', 120));
    }

    public function getName(): string
    {
        return 'paperless_ngx';
    }

    public function isAvailable(): bool
    {
        if (empty($this->baseUrl)) {
            return false;
        }

        try {
            $response = Http::timeout(3)
                ->withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/api/documents/");

            return $response->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function process(string $absolutePath, array $options = []): OcrResult
    {
        @set_time_limit(300);

        if (! file_exists($absolutePath)) {
            return OcrResult::failed("Không tìm thấy tệp tin cần xử lý: {$absolutePath}", $this->getName());
        }

        try {
            $fileName = basename($absolutePath);
            $fileHandle = fopen($absolutePath, 'r');

            // 1. Tải tệp lên Paperless-ngx qua POST /api/documents/post_document/
            $postData = [
                'title' => $options['title'] ?? pathinfo($fileName, PATHINFO_FILENAME),
            ];
            if (! empty($options['created'])) {
                $postData['created'] = $options['created'];
            }

            $uploadResponse = Http::timeout($this->timeout)
                ->withHeaders($this->getHeaders())
                ->attach('document', $fileHandle, $fileName)
                ->post("{$this->baseUrl}/api/documents/post_document/", $postData);

            if (is_resource($fileHandle)) {
                fclose($fileHandle);
            }

            if (! $uploadResponse->successful()) {
                $err = "Paperless-ngx Upload thất bại: HTTP {$uploadResponse->status()} - {$uploadResponse->body()}";
                Log::error($err);

                return OcrResult::failed($err, $this->getName());
            }

            // Paperless-ngx trả về task ID (dạng chuỗi UUID hoặc JSON có task_id)
            $taskId = trim($uploadResponse->body(), '"');
            if (str_contains($taskId, '{')) {
                $decoded = json_decode($taskId, true);
                $taskId = $decoded['task_id'] ?? $taskId;
            }

            // 2. Chờ task xử lý hoàn thành (Polling task status)
            $documentId = $this->waitForTaskCompletion($taskId);
            if (! $documentId) {
                return OcrResult::failed("Không thể hoàn tất OCR task trên Paperless-ngx (Task ID: {$taskId})", $this->getName());
            }

            // 3. Lấy nội dung text OCR qua GET /api/documents/{id}/
            $docResponse = Http::timeout(30)
                ->withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/api/documents/{$documentId}/");

            if (! $docResponse->successful()) {
                return OcrResult::failed("Không lấy được dữ liệu văn bản từ Paperless-ngx (Doc ID: {$documentId})", $this->getName());
            }

            $docData = $docResponse->json();
            $ocrText = $docData['content'] ?? '';

            // 4. Tải tệp Searchable PDF/A về máy chủ local
            $searchableRelativePath = null;
            $downloadResponse = Http::timeout(60)
                ->withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/api/documents/{$documentId}/download/");

            if ($downloadResponse->successful()) {
                $dir = public_path('uploads/searchable');
                if (! File::isDirectory($dir)) {
                    File::makeDirectory($dir, 0755, true, true);
                }

                $targetName = 'searchable_'.time().'_'.$fileName;
                $targetPath = $dir.DIRECTORY_SEPARATOR.$targetName;
                File::put($targetPath, $downloadResponse->body());
                $searchableRelativePath = 'uploads/searchable/'.$targetName;
            }

            return OcrResult::successful(
                text: $ocrText,
                searchablePdfPath: $searchableRelativePath,
                engine: $this->getName(),
                meta: [
                    'paperless_document_id' => $documentId,
                    'paperless_task_id' => $taskId,
                ]
            );
        } catch (\Throwable $e) {
            Log::error('PaperlessNgxDriver Exception: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return OcrResult::failed('Lỗi khi kết nối tới Paperless-ngx: '.$e->getMessage(), $this->getName());
        }
    }

    protected function waitForTaskCompletion(string $taskId, int $maxRetries = 60, int $intervalSec = 2): ?int
    {
        for ($i = 0; $i < $maxRetries; $i++) {
            @set_time_limit(120);
            sleep($intervalSec);

            try {
                $response = Http::timeout(10)
                    ->withHeaders($this->getHeaders())
                    ->get("{$this->baseUrl}/api/tasks/", [
                        'task_id' => $taskId,
                    ]);

                if (! $response->successful()) {
                    continue;
                }

                $data = $response->json();
                $tasksList = [];
                if (isset($data['results']) && is_array($data['results'])) {
                    $tasksList = $data['results'];
                } elseif (is_array($data)) {
                    $tasksList = isset($data[0]) ? $data : [$data];
                }

                if (! empty($tasksList)) {
                    $task = $tasksList[0];
                    $status = strtolower($task['status'] ?? '');

                    if ($status === 'success') {
                        // Paperless-ngx v3+: related_document_ids hoặc related_document
                        if (! empty($task['related_document_ids'])) {
                            $docId = is_array($task['related_document_ids'])
                                ? $task['related_document_ids'][0]
                                : explode(',', (string) $task['related_document_ids'])[0];

                            return (int) trim($docId);
                        }

                        if (! empty($task['related_document'])) {
                            return (int) $task['related_document'];
                        }

                        if (! empty($task['result_data']['document_id'])) {
                            return (int) $task['result_data']['document_id'];
                        }
                    }

                    if ($status === 'failure' || $status === 'failed') {
                        Log::error('Paperless-ngx Task thất bại: '.($task['result'] ?? json_encode($task['result_data'] ?? 'Không rõ lý do')));

                        return null;
                    }
                }
            } catch (\Throwable $e) {
                // Tiếp tục thử lần sau
            }
        }

        return null;
    }

    protected function getHeaders(): array
    {
        $headers = [
            'Accept' => 'application/json',
        ];

        if (! empty($this->apiToken)) {
            $headers['Authorization'] = 'Token '.$this->apiToken;
        }

        return $headers;
    }
}
