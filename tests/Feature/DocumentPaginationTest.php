<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\IssuingAuthority;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DocumentPaginationTest extends TestCase
{
    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('documents');
        Schema::dropIfExists('document_types');
        Schema::dropIfExists('issuing_authorities');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('username')->unique();
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();
            $table->string('password');
            $table->string('role')->default('viewer');
            $table->string('avatar')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('system_settings', function (Blueprint $table): void {
            $table->string('setting_key')->primary();
            $table->text('setting_value')->nullable();
        });

        Schema::create('document_types', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('type_name');
        });

        Schema::create('issuing_authorities', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('authority_name');
        });

        Schema::create('documents', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('document_number');
            $table->date('issued_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->date('expired_date')->nullable();
            $table->text('content')->nullable();
            $table->longText('ocr_content')->nullable();
            $table->string('ocr_status', 30)->default('pending');
            $table->string('file_path', 255)->nullable();
            $table->string('searchable_file_path', 255)->nullable();
            $table->unsignedInteger('document_type_id')->nullable();
            $table->unsignedInteger('authority_id')->nullable();
            $table->string('status', 50)->default('Còn hiệu lực');
            $table->boolean('is_favorite')->default(false);
            $table->text('personal_note')->nullable();
            $table->boolean('is_secret')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });

        $this->viewer = User::create([
            'username' => 'viewer_pagination',
            'full_name' => 'Người xem phân trang',
            'password' => bcrypt('secret123'),
            'role' => 'viewer',
        ]);

        $type = DocumentType::create(['type_name' => 'Quyết định']);
        $authority = IssuingAuthority::create(['authority_name' => 'Bệnh viện 19-8']);

        for ($i = 1; $i <= 55; $i++) {
            Document::create([
                'document_number' => sprintf('%03d/QD-BV', $i),
                'issued_date' => '2026-11-01',
                'content' => "Nội dung văn bản số {$i}",
                'document_type_id' => $type->id,
                'authority_id' => $authority->id,
                'status' => 'Còn hiệu lực',
                'is_secret' => false,
            ]);
        }
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('documents');
        Schema::dropIfExists('document_types');
        Schema::dropIfExists('issuing_authorities');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_default_pagination_shows_20_documents_per_page(): void
    {
        $response = $this->actingAs($this->viewer)->get('/documents');

        $response->assertStatus(200);
        $response->assertSee('Hiển thị từ 1 đến 20 trên tổng số 55 văn bản', false);
        $response->assertSee('20 văn bản / trang', false);
        $response->assertSee('50 văn bản / trang', false);
        $response->assertViewHas('documents', fn ($paginator) => $paginator->perPage() === 20 && $paginator->count() === 20);
    }

    public function test_can_switch_pagination_to_50_documents_per_page(): void
    {
        $page1 = $this->actingAs($this->viewer)->get('/documents?per_page=50');

        $page1->assertStatus(200);
        $page1->assertSee('Hiển thị từ 1 đến 50 trên tổng số 55 văn bản', false);
        $page1->assertViewHas('documents', fn ($paginator) => $paginator->perPage() === 50 && $paginator->count() === 50);

        $page2 = $this->actingAs($this->viewer)->get('/documents?per_page=50&page=2');

        $page2->assertStatus(200);
        $page2->assertSee('Hiển thị từ 51 đến 55 trên tổng số 55 văn bản', false);
        $page2->assertViewHas('documents', fn ($paginator) => $paginator->perPage() === 50 && $paginator->count() === 5);
    }

    public function test_invalid_per_page_falls_back_to_20(): void
    {
        $response = $this->actingAs($this->viewer)->get('/documents?per_page=999');

        $response->assertStatus(200);
        $response->assertSee('Hiển thị từ 1 đến 20 trên tổng số 55 văn bản', false);
        $response->assertViewHas('documents', fn ($paginator) => $paginator->perPage() === 20);
    }
}
