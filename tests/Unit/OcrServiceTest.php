<?php

namespace Tests\Unit;

use App\Models\Document;
use App\Services\Ocr\Drivers\NullDriver;
use App\Services\Ocr\OcrManager;
use App\Services\Ocr\OcrResult;
use Tests\TestCase;

class OcrServiceTest extends TestCase
{
    /**
     * Kiểm tra OcrResult khởi tạo thành công và thất bại.
     */
    public function test_ocr_result_instantiation(): void
    {
        $successResult = OcrResult::successful(
            text: 'Nội dung văn bản nhận diện được',
            searchablePdfPath: 'uploads/searchable/test.pdf',
            engine: 'paperless_ngx',
            meta: ['task_id' => '123']
        );

        $this->assertTrue($successResult->success);
        $this->assertEquals('Nội dung văn bản nhận diện được', $successResult->text);
        $this->assertEquals('uploads/searchable/test.pdf', $successResult->searchablePdfPath);
        $this->assertEquals('paperless_ngx', $successResult->engine);
        $this->assertNull($successResult->error);

        $failResult = OcrResult::failed('Lỗi kết nối máy chủ', 'paperless_ngx');
        $this->assertFalse($failResult->success);
        $this->assertEquals('Lỗi kết nối máy chủ', $failResult->error);
        $this->assertNull($failResult->text);
    }

    /**
     * Kiểm tra NullDriver trả về kết quả hợp lệ.
     */
    public function test_null_driver_returns_safe_result(): void
    {
        $driver = new NullDriver;
        $this->assertTrue($driver->isAvailable());
        $this->assertEquals('null', $driver->getName());

        $result = $driver->process('dummy/path.pdf');
        $this->assertTrue($result->success);
        $this->assertEquals('', $result->text);
    }

    /**
     * Kiểm tra OcrManager trả về driver khả dụng.
     */
    public function test_ocr_manager_resolution(): void
    {
        $manager = app(OcrManager::class);
        $this->assertNotNull($manager);

        $nullDriver = $manager->driver('null');
        $this->assertInstanceOf(NullDriver::class, $nullDriver);
    }

    /**
     * Kiểm tra hàm bóc tách đoạn trích dẫn (snippet) và highlight từ khóa từ ocr_content.
     */
    public function test_document_ocr_snippet_generation(): void
    {
        $doc = new Document;
        $doc->ocr_content = 'Căn cứ Nghị định số 123/2026/NĐ-CP của Chính phủ về tiêu chuẩn chức danh lãnh đạo trong Công an nhân dân.';

        $snippet = $doc->getOcrSnippet('tiêu chuẩn');
        $this->assertNotNull($snippet);
        $this->assertStringContainsString('<mark class="bg-warning text-dark px-1 rounded">tiêu chuẩn</mark>', $snippet);

        // Trường hợp không tìm thấy từ khóa
        $nonExistent = $doc->getOcrSnippet('từ_khóa_không_tồn_tại');
        $this->assertNull($nonExistent);
    }

    /**
     * Kiểm tra các accessor URL file và huy hiệu OCR.
     */
    public function test_document_ocr_badge_and_file_helpers(): void
    {
        $doc = new Document;
        $doc->ocr_status = 'completed';
        $this->assertStringContainsString('Đã OCR', $doc->ocr_badge);

        $doc->ocr_status = 'processing';
        $this->assertStringContainsString('Đang OCR', $doc->ocr_badge);

        $doc->ocr_status = 'failed';
        $this->assertStringContainsString('Lỗi OCR', $doc->ocr_badge);

        $doc->ocr_status = 'pending';
        $this->assertStringContainsString('Chờ OCR', $doc->ocr_badge);
    }
}
