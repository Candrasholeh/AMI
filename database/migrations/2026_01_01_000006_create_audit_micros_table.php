<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_micros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('macro_id')->constrained('audit_macros')->onDelete('cascade');
            $table->string('title');
            $table->integer('urutan')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_micros');
    }
};