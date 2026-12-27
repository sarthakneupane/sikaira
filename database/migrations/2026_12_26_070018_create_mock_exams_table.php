<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mock_exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_level_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->decimal('total_marks', 8, 2);
            $table->decimal('pass_marks', 8, 2)->nullable();
            $table->boolean('negative_marking_enabled')->default(false);
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['exam_level_id', 'slug']);
            $table->index(['exam_level_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mock_exams');
    }
};
