<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append only. The restricting keys also mean a question with history cannot be hard deleted.
        Schema::create('question_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('question_version_id')->nullable();
            $table->string('action', 30);
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('comment')->nullable();
            $table->timestamp('created_at');
            $table->foreign(['question_version_id', 'question_id'], 'histories_version_question_foreign')
                ->references(['id', 'question_id'])->on('question_versions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_histories');
    }
};
