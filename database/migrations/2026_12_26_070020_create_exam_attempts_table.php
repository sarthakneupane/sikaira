<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('mock_exam_id')->constrained()->restrictOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->string('status', 20)->default('in_progress');
            // Snapshot of the exam's rules at the start of the attempt.
            $table->unsignedSmallInteger('duration_minutes')->default(0);
            $table->decimal('pass_marks', 8, 2)->nullable();
            // 1 while in progress, otherwise NULL. NULLs never collide in a unique index,
            // so this allows only one open attempt per user and exam.
            $table->unsignedTinyInteger('active_flag')->nullable()
                ->virtualAs("case when status = 'in_progress' then 1 end");
            $table->unsignedInteger('total_questions')->default(0);
            $table->unsignedInteger('attempted_questions')->default(0);
            $table->unsignedInteger('correct_answers')->default(0);
            $table->unsignedInteger('incorrect_answers')->default(0);
            $table->unsignedInteger('unanswered_questions')->default(0);
            $table->decimal('obtained_marks', 8, 2)->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'mock_exam_id', 'active_flag']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempts');
    }
};
