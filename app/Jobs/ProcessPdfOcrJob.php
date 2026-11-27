<?php

namespace App\Jobs;

use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Services\Ocr\OcrManager;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProcessPdfOcrJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $tries = 2;

    public int $backoff = 30;

    public int $uniqueFor = 1800;

    /**
     * @param  int  $modelId  ID của văn bản hoặc tệp đính kèm
     * @param  string  $modelType  'document' hoặc 'attachment'
     * @param  bool  $force  Cho phép chạy lại ngay cả khi đã hoàn tất OCR
     */
    public function __construct(
        public int $modelId,
        public string $modelType = 'document',
        public bool $force = false
    ) {}

    /**
     * Khóa duy nhất tránh đưa trùng một tệp vào hàng đợi.
     */
    public function uniqueId(): string
    {
        return "{$this->modelType}:{$this->modelId}";
    }

    /**
     * Execute the job.
     */
    public function handle(OcrManager $ocrManager): void
    {
        @set_time_limit(300);

        if (! $ocrManager->isOcrEnabled()) {
            return;
        }

        $model = $this->modelType === 'attachment'
            ? DocumentAttachment::find($this->modelId)
            : Document::find($this->modelId);

        if (! $model) {
            return;
        }

        if (! $this->force && $model->ocr_status === 'completed') {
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

        $driver = $ocrManager->driver();

        // Nếu chạy qua hàng đợi nền mà dịch vụ OCR đang tắt, nhả job về hàng đợi để thử lại sau (không đánh dấu lỗi hàng loạt)
        if ($this->job !== null && ! $driver->isAvailable()) {
            $this->release(300);

            return;
        }

        // Cập nhật trạng thái đang xử lý
        $model->update([
            'ocr_status' => 'processing',
            'ocr_processed_at' => now(),
        ]);

        try {
            $options = [];
            if ($this->modelType === 'document') {
                $options['title'] = trim(($model->document_number ?? '').' '.Str::limit($model->content ?? '', 120));
                $docDate = $model->issued_date ?? $model->effective_date ?? $model->created_at ?? now();
                $options['created'] = Carbon::parse($docDate)->format('Y-m-d');
            } else {
                $options['title'] = trim(($model->attachment_title ?? 'Phụ lục').' - '.($model->document?->document_number ?? ''));
                $docDate = $model->document?->issued_date ?? $model->document?->effective_date ?? $model->created_at ?? now();
                $options['created'] = Carbon::parse($docDate)->format('Y-m-d');
            }

            $result = $driver->process($fullPath, $options);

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
