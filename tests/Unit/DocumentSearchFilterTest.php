<?php

namespace Tests\Unit;

use App\Models\Document;
use App\Models\DocumentAttachment;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DocumentSearchFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('document_attachments');
        Schema::dropIfExists('documents');

        Schema::create('documents', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('document_number');
            $table->date('issued_date')->nullable();
            $table->text('content')->nullable();
            $table->longText('ocr_content')->nullable();
            $table->string('ocr_status', 30)->default('pending');
            $table->unsignedInteger('document_type_id')->nullable();
            $table->unsignedInteger('authority_id')->nullable();
            $table->string('status', 50)->default('Còn hiệu lực');
            $table->boolean('is_secret')->default(false);
            $table->boolean('is_favorite')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::create('document_attachments', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('document_id');
            $table->string('attachment_title')->nullable();
            $table->string('attachment_path')->nullable();
            $table->longText('ocr_content')->nullable();
            $table->string('ocr_status', 30)->default('pending');
            $table->timestamp('created_at')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('document_attachments');
        Schema::dropIfExists('documents');

        parent::tearDown();
    }

    public function test_default_search_excludes_ocr_content(): void
    {
        $matchByNumber = Document::create([
            'document_number' => '100/QD-BV',
            'content' => 'Quyết định ban hành quy chế làm việc',
            'ocr_content' => 'Nội dung quét khác',
        ]);

        $matchByExcerpt = Document::create([
            'document_number' => '101/TB-BV',
            'content' => 'Thông báo về tiêu chuẩn phòng chống cháy nổ',
            'ocr_content' => 'Nội dung quét thông thường',
        ]);

        Document::create([
            'document_number' => '102/CV-BV',
            'content' => 'Công văn hướng dẫn nghiệp vụ',
            'ocr_content' => 'Điều 5 quy định về phòng chống dịch bệnh',
        ]);

        $docWithAttachmentOcr = Document::create([
            'document_number' => '103/KH-BV',
            'content' => 'Kế hoạch kiểm tra định kỳ',
            'ocr_content' => 'Kế hoạch chung',
        ]);
        DocumentAttachment::create([
            'document_id' => $docWithAttachmentOcr->id,
            'attachment_title' => 'Phụ lục đính kèm',
            'ocr_content' => 'Danh mục thiết bị phòng chống thiên tai',
        ]);

        $withoutFullText = Document::filter(['q' => 'phòng chống'])->pluck('id')->all();
        $this->assertEquals([$matchByExcerpt->id], $withoutFullText);

        $explicitFalse = Document::filter(['q' => 'phòng chống', 'full_text' => '0'])->pluck('id')->all();
        $this->assertEquals([$matchByExcerpt->id], $explicitFalse);

        $numberResults = Document::filter(['q' => '100/QD'])->pluck('id')->all();
        $this->assertEquals([$matchByNumber->id], $numberResults);
    }

    public function test_full_text_search_includes_document_and_attachment_ocr_content(): void
    {
        $matchByExcerpt = Document::create([
            'document_number' => '201/TB-BV',
            'content' => 'Thông báo về tiêu chuẩn phòng chống cháy nổ',
            'ocr_content' => null,
        ]);

        $matchByDocumentOcr = Document::create([
            'document_number' => '202/CV-BV',
            'content' => 'Công văn hướng dẫn nghiệp vụ',
            'ocr_content' => 'Điều 5 quy định về phòng chống dịch bệnh',
        ]);

        $matchByAttachmentOcr = Document::create([
            'document_number' => '203/KH-BV',
            'content' => 'Kế hoạch kiểm tra định kỳ',
            'ocr_content' => null,
        ]);
        DocumentAttachment::create([
            'document_id' => $matchByAttachmentOcr->id,
            'attachment_title' => 'Phụ lục 1',
            'ocr_content' => 'Danh mục thiết bị phòng chống thiên tai',
        ]);

        Document::create([
            'document_number' => '204/BC-BV',
            'content' => 'Báo cáo tổng kết năm',
            'ocr_content' => 'Không có từ khóa liên quan',
        ]);

        $results = Document::filter(['q' => 'phòng chống', 'full_text' => '1'])
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $this->assertEquals([
            $matchByExcerpt->id,
            $matchByDocumentOcr->id,
            $matchByAttachmentOcr->id,
        ], $results);
    }

    public function test_get_ocr_snippet_falls_back_to_loaded_attachments(): void
    {
        $doc = Document::create([
            'document_number' => '301/KH-BV',
            'content' => 'Kế hoạch',
            'ocr_content' => 'Trang bìa kế hoạch năm 2026',
        ]);

        DocumentAttachment::create([
            'document_id' => $doc->id,
            'attachment_title' => 'Phụ lục chi tiết',
            'ocr_content' => 'Quy định chi tiết về công tác thi đua khen thưởng hàng năm.',
        ]);

        $doc->load('attachments');

        $snippet = $doc->getOcrSnippet('thi đua');
        $this->assertNotNull($snippet);
        $this->assertStringContainsString('<mark class="bg-warning text-dark px-1 rounded">thi đua</mark>', $snippet);

        $docSnippet = $doc->getOcrSnippet('Trang bìa');
        $this->assertNotNull($docSnippet);
        $this->assertStringContainsString('<mark class="bg-warning text-dark px-1 rounded">Trang bìa</mark>', $docSnippet);
    }
}
