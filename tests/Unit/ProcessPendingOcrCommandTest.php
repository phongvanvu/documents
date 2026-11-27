<?php

namespace Tests\Unit;

use App\Jobs\ProcessPdfOcrJob;
use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\SystemSetting;
use App\Services\Ocr\Contracts\OcrDriverInterface;
use App\Services\Ocr\OcrManager;
use App\Services\Ocr\OcrResult;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProcessPendingOcrCommandTest extends TestCase
{
    private string $tempUploadDir;

    private string $statusFilePath;

    private ?string $originalStatusContent = null;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->statusFilePath = storage_path('framework/ocr_auto_status.json');
        if (File::exists($this->statusFilePath)) {
            $this->originalStatusContent = File::get($this->statusFilePath);
            File::delete($this->statusFilePath);
        }

        $this->tempUploadDir = public_path('uploads/test_ocr_tmp');
        File::ensureDirectoryExists($this->tempUploadDir);

        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('document_attachments');
        Schema::dropIfExists('documents');

        Schema::create('system_settings', function (Blueprint $table): void {
            $table->string('setting_key')->primary();
            $table->text('setting_value')->nullable();
        });

        Schema::create('documents', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('document_number');
            $table->date('issued_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->text('content')->nullable();
            $table->longText('ocr_content')->nullable();
            $table->string('ocr_status', 30)->default('pending');
            $table->string('ocr_engine', 50)->nullable();
            $table->timestamp('ocr_processed_at')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('searchable_file_path', 255)->nullable();
            $table->boolean('is_secret')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::create('document_attachments', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('document_id');
            $table->string('attachment_title')->nullable();
            $table->string('attachment_path', 255)->nullable();
            $table->string('searchable_file_path', 255)->nullable();
            $table->longText('ocr_content')->nullable();
            $table->string('ocr_status', 30)->default('pending');
            $table->string('ocr_engine', 50)->nullable();
            $table->timestamp('ocr_processed_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempUploadDir);
        File::delete($this->statusFilePath);
        if ($this->originalStatusContent !== null) {
            File::put($this->statusFilePath, $this->originalStatusContent);
        }

        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('document_attachments');
        Schema::dropIfExists('documents');
        Cache::flush();

        parent::tearDown();
    }

    private function createDummyFile(string $filename): string
    {
        $absolute = $this->tempUploadDir.DIRECTORY_SEPARATOR.$filename;
        File::put($absolute, "%PDF-1.4\n%Dummy file\n");

        return 'uploads/test_ocr_tmp/'.$filename;
    }

    private function registerFakeOcrDriver(bool $available, array &$processedPaths): void
    {
        $fakeDriver = new class($available, $processedPaths) implements OcrDriverInterface
        {
            public function __construct(
                private bool $available,
                private array &$processedPaths,
            ) {}

            public function getName(): string
            {
                return 'fake_test';
            }

            public function isAvailable(): bool
            {
                return $this->available;
            }

            public function process(string $absolutePath, array $options = []): OcrResult
            {
                $this->processedPaths[] = $absolutePath;

                return OcrResult::successful(
                    text: 'Văn bản OCR giả lập cho '.basename($absolutePath),
                    searchablePdfPath: null,
                    engine: $this->getName(),
                );
            }
        };

        $manager = app(OcrManager::class);
        $manager->extend('fake_test', fn () => $fakeDriver);
        $this->app->instance(OcrManager::class, $manager);

        SystemSetting::set('ocr_enabled', '1');
        SystemSetting::set('ocr_driver', 'fake_test');
    }

    public function test_skips_gracefully_when_ocr_driver_is_unavailable(): void
    {
        $processedPaths = [];
        $this->registerFakeOcrDriver(false, $processedPaths);

        $doc = Document::create([
            'document_number' => '01/QD-TEST',
            'file_path' => $this->createDummyFile('doc1.pdf'),
            'ocr_status' => 'pending',
        ]);

        $this->artisan('ocr:process-pending', ['--limit' => 3, '--sleep' => 0, '--force' => true])
            ->assertExitCode(0);

        $this->assertCount(0, $processedPaths);
        $this->assertSame('pending', $doc->fresh()->ocr_status);
    }

    public function test_processes_bounded_batch_gradually_for_documents_and_attachments(): void
    {
        $processedPaths = [];
        $this->registerFakeOcrDriver(true, $processedPaths);

        $doc1 = Document::create([
            'document_number' => '10/QD-TEST',
            'file_path' => $this->createDummyFile('doc10.pdf'),
            'ocr_status' => 'pending',
        ]);

        $docWord = Document::create([
            'document_number' => '11/CV-WORD',
            'file_path' => $this->createDummyFile('doc11.docx'),
            'ocr_status' => 'pending',
        ]);

        $docDone = Document::create([
            'document_number' => '12/TB-DONE',
            'file_path' => $this->createDummyFile('doc12.pdf'),
            'ocr_status' => 'completed',
            'ocr_content' => 'Đã có chữ',
        ]);

        $doc2 = Document::create([
            'document_number' => '13/QD-TEST',
            'file_path' => $this->createDummyFile('doc13.pdf'),
            'ocr_status' => 'pending',
        ]);

        $doc3 = Document::create([
            'document_number' => '14/QD-TEST',
            'file_path' => $this->createDummyFile('doc14.pdf'),
            'ocr_status' => 'pending',
        ]);

        $attPdf = DocumentAttachment::create([
            'document_id' => $docDone->id,
            'attachment_title' => 'Phụ lục PDF',
            'attachment_path' => $this->createDummyFile('att1.pdf'),
            'ocr_status' => 'pending',
        ]);

        // Đợt 1: limit = 3 chỉ xử lý 3 PDF mới nhất (doc3, doc2, doc1), bỏ qua docx và completed
        $this->artisan('ocr:process-pending', ['--limit' => 3, '--sleep' => 0, '--force' => true])
            ->assertExitCode(0);

        $this->assertCount(3, $processedPaths);
        $this->assertSame('completed', $doc3->fresh()->ocr_status);
        $this->assertSame('completed', $doc2->fresh()->ocr_status);
        $this->assertSame('completed', $doc1->fresh()->ocr_status);
        $this->assertSame('pending', $docWord->fresh()->ocr_status);
        $this->assertSame('pending', $attPdf->fresh()->ocr_status);

        // Đợt 2: tiếp tục xử lý phần còn lại là phụ lục PDF
        $this->artisan('ocr:process-pending', ['--limit' => 3, '--sleep' => 0, '--force' => true])
            ->assertExitCode(0);

        $this->assertCount(4, $processedPaths);
        $this->assertSame('completed', $attPdf->fresh()->ocr_status);
    }

    public function test_respects_auto_enabled_setting_unless_forced(): void
    {
        $processedPaths = [];
        $this->registerFakeOcrDriver(true, $processedPaths);
        SystemSetting::set('ocr_auto_enabled', '0');

        $doc = Document::create([
            'document_number' => '20/QD-TEST',
            'file_path' => $this->createDummyFile('doc20.pdf'),
            'ocr_status' => 'pending',
        ]);

        $this->artisan('ocr:process-pending', ['--limit' => 3, '--sleep' => 0])
            ->assertExitCode(0);

        $this->assertCount(0, $processedPaths);
        $this->assertSame('pending', $doc->fresh()->ocr_status);

        $this->artisan('ocr:process-pending', ['--limit' => 3, '--sleep' => 0, '--force' => true])
            ->assertExitCode(0);

        $this->assertCount(1, $processedPaths);
        $this->assertSame('completed', $doc->fresh()->ocr_status);
    }

    public function test_recovers_stale_processing_documents_and_process_pdf_job_is_idempotent(): void
    {
        $processedPaths = [];
        $this->registerFakeOcrDriver(true, $processedPaths);

        $staleDoc = Document::create([
            'document_number' => '30/QD-STALE',
            'file_path' => $this->createDummyFile('stale.pdf'),
            'ocr_status' => 'processing',
            'ocr_processed_at' => now()->subMinutes(20),
        ]);

        $this->artisan('ocr:process-pending', ['--limit' => 3, '--sleep' => 0, '--force' => true])
            ->assertExitCode(0);

        $this->assertCount(1, $processedPaths);
        $this->assertSame('completed', $staleDoc->fresh()->ocr_status);

        // ProcessPdfOcrJob với force=false không chạy lại tệp đã hoàn tất
        $job = new ProcessPdfOcrJob($staleDoc->id, 'document');
        $this->assertSame("document:{$staleDoc->id}", $job->uniqueId());
        $job->handle(app(OcrManager::class));

        $this->assertCount(1, $processedPaths);
    }
}
