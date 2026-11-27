<?php

namespace App\Console\Commands;

use App\Jobs\ProcessPdfOcrJob;
use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\SystemSetting;
use App\Services\Ocr\OcrManager;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class ProcessPendingOcrCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ocr:process-pending
                            {--limit= : Số lượng file PDF tối đa mỗi đợt}
                            {--sleep= : Số giây nghỉ giữa mỗi file}
                            {--max-seconds=420 : Giới hạn tổng thời gian chạy mỗi đợt (giây)}
                            {--include-failed : Thử lại cả các file lỗi OCR trước đó}
                            {--force : Bỏ qua kiểm tra lịch/bật tắt tự động trong Cài đặt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Nhận diện OCR định kỳ theo từng đợt nhỏ cho toàn bộ tệp PDF chưa OCR trong CSDL mà không gây treo máy';

    public function handle(OcrManager $ocrManager): int
    {
        $lock = Cache::lock('ocr:process-pending-lock', 900);

        if (! $lock->get()) {
            $this->info('Tiến trình OCR định kỳ khác đang chạy, bỏ qua lượt này.');

            return self::SUCCESS;
        }

        try {
            if (! $ocrManager->isOcrEnabled()) {
                $this->writeStatus([
                    'last_checked_at' => now()->toIso8601String(),
                    'status' => 'disabled',
                    'message' => 'Tính năng OCR đang tắt trong Cài đặt hệ thống.',
                ]);
                $this->info('Tính năng OCR đang tắt.');

                return self::SUCCESS;
            }

            $force = (bool) $this->option('force');

            if (! $force) {
                $autoEnabled = filter_var(SystemSetting::get('ocr_auto_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
                if (! $autoEnabled) {
                    $this->info('OCR tự động định kỳ đang tạm dừng.');

                    return self::SUCCESS;
                }

                $scheduleMode = SystemSetting::get('ocr_auto_schedule_mode', 'always');
                if ($scheduleMode === 'off_hours' && ! now()->isWeekend() && now()->hour >= 7 && now()->hour < 18) {
                    $this->info('Đang trong giờ hành chính (chế độ chỉ chạy ngoài giờ), bỏ qua lượt này.');

                    return self::SUCCESS;
                }

                $intervalMinutes = max(1, min(1440, (int) SystemSetting::get('ocr_auto_interval_minutes', '5')));
                $previousStatus = $this->readStatus();
                if (! empty($previousStatus['last_run_at'])) {
                    try {
                        $lastRun = Carbon::parse($previousStatus['last_run_at']);
                        if ($lastRun->diffInMinutes(now()) < $intervalMinutes) {
                            return self::SUCCESS;
                        }
                    } catch (\Throwable $e) {
                        // Tiếp tục chạy nếu timestamp cũ không hợp lệ
                    }
                }
            }

            $driver = $ocrManager->driver();
            if (! $driver->isAvailable()) {
                $message = 'Dịch vụ OCR (Paperless-ngx) chưa sẵn sàng / đang tắt.';
                $this->writeStatus([
                    'last_checked_at' => now()->toIso8601String(),
                    'status' => 'driver_unavailable',
                    'message' => $message,
                ], preserveLastRun: true);
                Log::warning('ocr:process-pending: '.$message);
                $this->warn($message);

                return self::SUCCESS;
            }

            $this->recoverStaleProcessingRecords();

            $rawLimit = $this->option('limit') !== null
                ? (int) $this->option('limit')
                : (int) SystemSetting::get('ocr_auto_batch_size', '3');
            $limit = max(1, min(50, $rawLimit));

            $rawSleep = $this->option('sleep') !== null
                ? (int) $this->option('sleep')
                : (int) SystemSetting::get('ocr_auto_delay_seconds', '5');
            $sleepSeconds = max(0, min(60, $rawSleep));

            $maxSeconds = max(60, (int) $this->option('max-seconds'));
            $includeFailed = (bool) $this->option('include-failed')
                || filter_var(SystemSetting::get('ocr_auto_retry_failed', '0'), FILTER_VALIDATE_BOOLEAN);

            $statuses = $includeFailed ? ['pending', 'failed'] : ['pending'];

            $items = collect();

            $documents = Document::whereNotNull('file_path')
                ->where('file_path', 'like', '%.pdf')
                ->where(function ($q) use ($statuses): void {
                    $q->whereNull('ocr_status')
                        ->orWhereIn('ocr_status', $statuses);
                })
                ->orderByDesc('id')
                ->limit($limit)
                ->get(['id', 'document_number']);

            foreach ($documents as $doc) {
                $items->push([
                    'type' => 'document',
                    'id' => $doc->id,
                    'label' => $doc->document_number ?? "VB #{$doc->id}",
                ]);
            }

            if ($items->count() < $limit) {
                $remaining = $limit - $items->count();
                $attachments = DocumentAttachment::whereNotNull('attachment_path')
                    ->where('attachment_path', 'like', '%.pdf')
                    ->where(function ($q) use ($statuses): void {
                        $q->whereNull('ocr_status')
                            ->orWhereIn('ocr_status', $statuses);
                    })
                    ->orderByDesc('id')
                    ->limit($remaining)
                    ->get(['id', 'attachment_title']);

                foreach ($attachments as $att) {
                    $items->push([
                        'type' => 'attachment',
                        'id' => $att->id,
                        'label' => $att->attachment_title ?? "Phụ lục #{$att->id}",
                    ]);
                }
            }

            if ($items->isEmpty()) {
                $nowIso = now()->toIso8601String();
                $this->writeStatus([
                    'last_run_at' => $nowIso,
                    'last_checked_at' => $nowIso,
                    'status' => 'idle',
                    'processed' => 0,
                    'completed' => 0,
                    'failed' => 0,
                    'skipped' => 0,
                    'message' => 'Toàn bộ tệp PDF trong CSDL đã hoàn tất nhận diện OCR.',
                ]);
                $this->info('Không còn tệp PDF nào cần OCR.');

                return self::SUCCESS;
            }

            $startedAt = time();
            $processed = 0;
            $completed = 0;
            $failed = 0;
            $skipped = 0;
            $totalItems = $items->count();

            foreach ($items as $index => $item) {
                if ((time() - $startedAt) >= $maxSeconds) {
                    $this->warn("Đã đạt giới hạn thời gian đợt ({$maxSeconds}s), tạm dừng để nhường cho lượt sau.");
                    break;
                }

                if (! $force) {
                    $stillEnabled = filter_var(SystemSetting::get('ocr_auto_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
                    if (! $stillEnabled) {
                        $this->info('Admin đã tạm dừng OCR tự động, dừng đợt hiện tại.');
                        break;
                    }
                }

                ProcessPdfOcrJob::dispatchSync($item['id'], $item['type'], $includeFailed);
                $processed++;

                $statusAfter = $item['type'] === 'attachment'
                    ? DocumentAttachment::whereKey($item['id'])->value('ocr_status')
                    : Document::whereKey($item['id'])->value('ocr_status');

                if ($statusAfter === 'completed') {
                    $completed++;
                } elseif ($statusAfter === 'skipped') {
                    $skipped++;
                } else {
                    $failed++;
                }

                if (($index + 1) < $totalItems && $sleepSeconds > 0 && ((time() - $startedAt) + $sleepSeconds) < $maxSeconds) {
                    sleep($sleepSeconds);
                }
            }

            $nowIso = now()->toIso8601String();
            $summary = "Đợt OCR xong {$processed} tệp: {$completed} thành công, {$failed} lỗi, {$skipped} bỏ qua.";

            $this->writeStatus([
                'last_run_at' => $nowIso,
                'last_checked_at' => $nowIso,
                'status' => 'completed',
                'processed' => $processed,
                'completed' => $completed,
                'failed' => $failed,
                'skipped' => $skipped,
                'message' => $summary,
            ]);

            $this->info($summary);

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }

    /**
     * Khôi phục các bản ghi bị kẹt ở trạng thái 'processing' quá 15 phút về 'pending'.
     */
    protected function recoverStaleProcessingRecords(): void
    {
        $cutoff = now()->subMinutes(15);

        Document::where('ocr_status', 'processing')
            ->where(function ($q) use ($cutoff): void {
                $q->whereNull('ocr_processed_at')
                    ->orWhere('ocr_processed_at', '<', $cutoff);
            })
            ->update(['ocr_status' => 'pending']);

        DocumentAttachment::where('ocr_status', 'processing')
            ->where(function ($q) use ($cutoff): void {
                $q->whereNull('ocr_processed_at')
                    ->orWhere('ocr_processed_at', '<', $cutoff);
            })
            ->update(['ocr_status' => 'pending']);
    }

    protected function statusFilePath(): string
    {
        return storage_path('framework/ocr_auto_status.json');
    }

    protected function readStatus(): array
    {
        $path = $this->statusFilePath();
        if (! File::exists($path)) {
            return [];
        }

        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function writeStatus(array $data, bool $preserveLastRun = false): void
    {
        $path = $this->statusFilePath();
        $dir = dirname($path);
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true, true);
        }

        if ($preserveLastRun) {
            $existing = $this->readStatus();
            if (! empty($existing['last_run_at']) && empty($data['last_run_at'])) {
                $data['last_run_at'] = $existing['last_run_at'];
            }
        }

        File::put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
