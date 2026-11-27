<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link surat (Google Drive) yang dikirim admin saat membuat audit:
 *  - surat pemberitahuan untuk prodi/auditi (satu link per fakultas pada kegiatan yang sama)
 *  - surat tugas untuk auditor (satu link per auditor pada kegiatan yang sama)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audits', function (Blueprint $table) {
            $table->string('link_surat_pemberitahuan', 2048)->nullable()->after('status');
            $table->string('link_surat_tugas', 2048)->nullable()->after('link_surat_pemberitahuan');
        });
    }

    public function down(): void
    {
        Schema::table('audits', function (Blueprint $table) {
            $table->dropColumn(['link_surat_pemberitahuan', 'link_surat_tugas']);
        });
    }
};