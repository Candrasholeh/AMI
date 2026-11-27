<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah tingkat paling atas "Standar" (Tri Dharma: Pendidikan, Penelitian, Pengabdian)
 * di atas Bab (macro) > Sub bab (micro) > Indikator (item).
 *
 * Data lama TIDAK dihapus: semua bab lama otomatis dimasukkan ke "Standar Pendidikan".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_standars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('audits', 'id_audit')->onDelete('cascade');
            $table->string('title');
            $table->integer('urutan')->default(1);
            $table->timestamps();
        });

        Schema::table('audit_macros', function (Blueprint $table) {
            $table->foreignId('standar_id')->nullable()->after('audit_id')
                  ->constrained('audit_standars')->onDelete('cascade');
        });

        // Migrasi data lama: bungkus bab lama ke dalam satu standar per audit
        $now = now();
        foreach (DB::table('audit_macros')->distinct()->pluck('audit_id') as $auditId) {
            $standarId = DB::table('audit_standars')->insertGetId([
                'audit_id'   => $auditId,
                'title'      => 'Standar Pendidikan',
                'urutan'     => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('audit_macros')->where('audit_id', $auditId)->update(['standar_id' => $standarId]);
        }
    }

    public function down(): void
    {
        Schema::table('audit_macros', function (Blueprint $table) {
            $table->dropConstrainedForeignId('standar_id');
        });

        Schema::dropIfExists('audit_standars');
    }
};