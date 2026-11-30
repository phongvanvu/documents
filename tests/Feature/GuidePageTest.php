<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GuidePageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_guest_is_redirected_to_login_from_guide(): void
    {
        $response = $this->get('/guide');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_viewer_can_view_rendered_guide_with_toc_and_tables(): void
    {
        $viewer = User::create([
            'username' => 'viewer_test',
            'full_name' => 'Người xem thử nghiệm',
            'password' => bcrypt('secret123'),
            'role' => 'viewer',
        ]);

        $response = $this->actingAs($viewer)->get('/guide');

        $response->assertStatus(200);
        $response->assertSee('Hướng dẫn sử dụng phần mềm', false);
        $response->assertSee('HƯỚNG DẪN SỬ DỤNG PHẦN MỀM QUẢN LÝ VĂN BẢN PHÁP QUY', false);
        $response->assertSee('Mục lục nhanh', false);
        $response->assertSee('id="1-giới-thiệu-chung--cách-truy-cập-hệ-thống"', false);
        $response->assertSee('<div class="table-responsive my-3"><table class="table table-bordered', false);
        $response->assertSee(route('guide'), false);
    }

    public function test_authenticated_admin_can_view_guide_page(): void
    {
        $admin = User::create([
            'username' => 'admin_test',
            'full_name' => 'Quản trị thử nghiệm',
            'password' => bcrypt('secret123'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/guide');

        $response->assertStatus(200);
        $response->assertSee('Quản trị Danh mục, Người dùng &amp; Hệ thống', false);
    }
}
