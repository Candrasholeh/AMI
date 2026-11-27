<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan pelaksanaan audit dari auditi (link Google Drive).
 * Bisa diisi sejak tanggal mulai audit dan TIDAK dibatasi tenggat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audits', function (Blueprint $table) {
            $table->string('link_laporan', 2048)->nullable()->after('link_surat_tugas');
            $table->timestamp('laporan_diunggah_pada')->nullable()->after('link_laporan');
        });
    }

    public function down(): void
    {
        Schema::table('audits', function (Blueprint $table) {
            $table->dropColumn(['link_laporan', 'laporan_diunggah_pada']);
        });
    }
};