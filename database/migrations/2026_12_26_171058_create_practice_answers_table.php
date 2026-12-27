<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per checked answer. It names the exact version, which is immutable once published.
        Schema::create('practice_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->foreignId('question_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('selected_option_id')->constrained('question_options')->restrictOnDelete();
            $table->boolean('is_correct');
            $table->timestamp('created_at');
            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_answers');
    }
};
