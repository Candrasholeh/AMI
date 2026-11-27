<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audits', function (Blueprint $table) {
            $table->id('id_audit');
            $table->string('kode_audit')->nullable();
            $table->string('nama_audit');
            $table->date('tanggal_mulai')->nullable();
            $table->date('deadline_auditi')->nullable();
            $table->date('deadline_auditor')->nullable();
            
            // Relasi Fakultas, Prodi, & Auditor
            $table->foreignId('fakultas_id')->constrained('fakultas')->onDelete('cascade');
            $table->foreignId('prodi_id')->constrained('prodis')->onDelete('cascade');
            $table->foreignId('auditor_id')->constrained('users')->onDelete('cascade');

            $table->enum('status', ['Proses', 'Belum Diaudit', 'Selesai'])->default('Proses');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audits');
    }
};