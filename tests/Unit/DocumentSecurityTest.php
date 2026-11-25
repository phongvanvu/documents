<?php

namespace Tests\Unit;

use App\Models\Document;
use App\Models\User;
use Tests\TestCase;

class DocumentSecurityTest extends TestCase
{
    /**
     * Kiểm tra văn bản Mật chỉ cho phép Admin đọc, chặn Viewer và Editor.
     */
    public function test_secret_document_can_only_be_viewed_by_admin(): void
    {
        $admin = new User(['role' => 'admin']);
        $editor = new User(['role' => 'editor']);
        $viewer = new User(['role' => 'viewer']);

        $secretDoc = new Document;
        $secretDoc->is_secret = true;
        $secretDoc->document_number = '123/QD-BCA';

        // Admin được phép xem
        $this->assertTrue($secretDoc->canBeViewedBy($admin));

        // Editor và Viewer bị chặn
        $this->assertFalse($secretDoc->canBeViewedBy($editor));
        $this->assertFalse($secretDoc->canBeViewedBy($viewer));

        // Khách chưa đăng nhập bị chặn
        $this->assertFalse($secretDoc->canBeViewedBy(null));
    }

    /**
     * Kiểm tra văn bản thông thường cho phép mọi vai trò xem.
     */
    public function test_normal_document_can_be_viewed_by_all(): void
    {
        $admin = new User(['role' => 'admin']);
        $editor = new User(['role' => 'editor']);
        $viewer = new User(['role' => 'viewer']);

        $normalDoc = new Document;
        $normalDoc->is_secret = false;
        $normalDoc->document_number = '1860/QD-KTNN';

        $this->assertTrue($normalDoc->canBeViewedBy($admin));
        $this->assertTrue($normalDoc->canBeViewedBy($editor));
        $this->assertTrue($normalDoc->canBeViewedBy($viewer));
        $this->assertTrue($normalDoc->canBeViewedBy(null));
    }

    /**
     * Kiểm tra cơ chế tự động nhận diện ký hiệu Mật từ số hiệu văn bản.
     */
    public function test_auto_detection_of_secret_document_from_number(): void
    {
        $docWithSecretNumber = new Document;
        $docWithSecretNumber->document_number = '456/M-BCA';
        $this->assertTrue($docWithSecretNumber->is_secret);

        $docWithMatText = new Document;
        $docWithMatText->document_number = '789/BCA-MẬT';
        $this->assertTrue($docWithMatText->is_secret);

        $docNormal = new Document;
        $docNormal->document_number = '6126/BV198-KHTH';
        $this->assertFalse($docNormal->is_secret);
    }
}
