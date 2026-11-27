<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_macros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('audits', 'id_audit')->onDelete('cascade');
            $table->string('title');
            $table->integer('urutan')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_macros');
    }
};