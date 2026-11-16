<?php

namespace App\Jobs;

use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Services\Ocr\OcrManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessPdfOcrJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  int  $modelId  ID của văn bản hoặc tệp đính kèm
     * @param  string  $modelType  'document' hoặc 'attachment'
     */
    public function __construct(
        public int $modelId,
        public string $modelType = 'document'
    ) {}

    /**
     * Execute the job.
     */
    public function handle(OcrManager $ocrManager): void
    {
        if (! $ocrManager->isOcrEnabled()) {
            return;
        }

        $model = $this->modelType === 'attachment'
            ? DocumentAttachment::find($this->modelId)
            : Document::find($this->modelId);

        if (! $model) {
            return;
        }

        $relativeFilePath = $this->modelType === 'attachment'
            ? $model->attachment_path
            : $model->file_path;

        if (empty($relativeFilePath)) {
            $model->update(['ocr_status' => 'skipped']);

            return;
        }

        $fullPath = public_path($relativeFilePath);
        if (! file_exists($fullPath)) {
            $fullPath = base_path($relativeFilePath);
        }

        if (! file_exists($fullPath)) {
            $model->update(['ocr_status' => 'failed']);
            Log::warning("ProcessPdfOcrJob: Tệp tin không tồn tại trên đĩa ({$fullPath})");

            return;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $supportedExts = ['pdf', 'png', 'jpg', 'jpeg', 'tif', 'tiff', 'bmp'];
        if (! in_array($ext, $supportedExts, true)) {
            $model->update(['ocr_status' => 'skipped']);

            return;
        }

        // Cập nhật trạng thái đang xử lý
        $model->update(['ocr_status' => 'processing']);

        try {
            $driver = $ocrManager->driver();
            $result = $driver->process($fullPath);

            if ($result->success) {
                $model->update([
                    'ocr_content' => $result->text,
                    'searchable_file_path' => $result->searchablePdfPath,
                    'ocr_status' => 'completed',
                    'ocr_engine' => $result->engine,
                    'ocr_processed_at' => now(),
                ]);

                log_activity('Hoàn thành nhận diện OCR cho '.($this->modelType === 'attachment' ? 'phụ lục' : 'văn bản')." #{$model->id} qua {$result->engine}");
            } else {
                $model->update([
                    'ocr_status' => 'failed',
                    'ocr_engine' => $result->engine,
                    'ocr_processed_at' => now(),
                ]);

                Log::warning('ProcessPdfOcrJob lỗi: '.($result->error ?? 'Không rõ lý do'));
            }
        } catch (\Throwable $e) {
            $model->update([
                'ocr_status' => 'failed',
                'ocr_processed_at' => now(),
            ]);
            Log::error('ProcessPdfOcrJob Exception: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
        }
    }
}
