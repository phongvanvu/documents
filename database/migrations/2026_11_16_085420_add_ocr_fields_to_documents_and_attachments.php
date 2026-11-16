<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->longText('ocr_content')->nullable()->after('content');
            $table->string('ocr_status', 30)->default('pending')->after('ocr_content');
            $table->string('searchable_file_path', 255)->nullable()->after('file_path');
            $table->string('ocr_engine', 50)->nullable()->after('ocr_status');
            $table->timestamp('ocr_processed_at')->nullable()->after('ocr_engine');

            // Tạo FULLTEXT index trên MySQL / MariaDB để tăng tốc tìm kiếm
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $table->fullText(['document_number', 'content', 'ocr_content'], 'ft_documents_fulltext');
            }
        });

        Schema::table('document_attachments', function (Blueprint $table) {
            $table->longText('ocr_content')->nullable()->after('note');
            $table->string('ocr_status', 30)->default('pending')->after('ocr_content');
            $table->string('searchable_file_path', 255)->nullable()->after('attachment_path');
            $table->string('ocr_engine', 50)->nullable()->after('ocr_status');
            $table->timestamp('ocr_processed_at')->nullable()->after('ocr_engine');

            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $table->fullText(['attachment_name', 'attachment_title', 'ocr_content'], 'ft_attachments_fulltext');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $table->dropIndex('ft_documents_fulltext');
            }
            $table->dropColumn([
                'ocr_content',
                'ocr_status',
                'searchable_file_path',
                'ocr_engine',
                'ocr_processed_at',
            ]);
        });

        Schema::table('document_attachments', function (Blueprint $table) {
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $table->dropIndex('ft_attachments_fulltext');
            }
            $table->dropColumn([
                'ocr_content',
                'ocr_status',
                'searchable_file_path',
                'ocr_engine',
                'ocr_processed_at',
            ]);
        });
    }
};
