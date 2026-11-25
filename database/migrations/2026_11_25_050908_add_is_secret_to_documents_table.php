<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->boolean('is_secret')->default(false)->after('status')->index();
        });

        // Tự động đồng bộ các văn bản có ký hiệu Mật trước đây
        DB::table('documents')
            ->where('document_number', 'LIKE', '%-M%')
            ->orWhere('document_number', 'LIKE', '%/M%')
            ->orWhere('document_number', 'LIKE', '% M %')
            ->orWhere('document_number', 'LIKE', '%MẬT%')
            ->update(['is_secret' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('is_secret');
        });
    }
};
