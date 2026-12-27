<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('question_type', 30)->default('single_choice');
            // Its foreign key is added by the question_versions migration, once that table exists.
            $table->unsignedBigInteger('published_version_id')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->timestamp('archived_at')->nullable();
            $table->index(['subject_id', 'topic_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
