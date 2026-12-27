<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_level_subject', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_level_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->unique(['exam_level_id', 'subject_id']);
            $table->index(['exam_level_id', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_level_subject');
    }
};
