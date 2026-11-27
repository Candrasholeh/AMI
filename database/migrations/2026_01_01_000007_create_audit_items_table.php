<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('micro_id')->constrained('audit_micros')->onDelete('cascade');
            $table->text('indikator');
            $table->text('dokumen_pendukung')->nullable();
            $table->text('link_dokumen')->nullable();
            $table->integer('skor')->default(0);
            $table->text('catatan')->nullable();
            $table->integer('urutan')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_items');
    }
};