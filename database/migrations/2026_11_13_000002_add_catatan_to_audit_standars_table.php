<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kesimpulan auditor untuk setiap Standar (Pendidikan / Penelitian / Pengabdian).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_standars', function (Blueprint $table) {
            $table->text('catatan')->nullable()->after('urutan');
        });
    }

    public function down(): void
    {
        Schema::table('audit_standars', function (Blueprint $table) {
            $table->dropColumn('catatan');
        });
    }
};