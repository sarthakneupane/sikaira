<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('question_version_id');
            $table->unsignedInteger('display_order')->default(0);
            $table->unsignedBigInteger('selected_option_id')->nullable();
            $table->boolean('is_correct')->nullable();
            // Snapshot taken when the attempt starts, so later edits do not rewrite history.
            $table->decimal('marks', 6, 2);
            $table->decimal('negative_marks', 6, 2)->default(0);
            $table->decimal('obtained_marks', 6, 2)->default(0);
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
            $table->unique(['exam_attempt_id', 'question_id']);
            // The version must belong to the question, and the selected option to that version.
            $table->foreign(['question_version_id', 'question_id'], 'answers_version_question_foreign')
                ->references(['id', 'question_id'])->on('question_versions')->restrictOnDelete();
            $table->foreign(['selected_option_id', 'question_version_id'], 'answers_option_version_foreign')
                ->references(['id', 'question_version_id'])->on('question_options')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempt_answers');
    }
};
