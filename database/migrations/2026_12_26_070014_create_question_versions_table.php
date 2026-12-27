<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->text('question_text');
            $table->text('explanation')->nullable();
            $table->string('difficulty', 20)->default('medium');
            $table->decimal('marks', 6, 2)->default(1);
            $table->decimal('negative_marks', 6, 2)->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            // 1 while unpublished, so a question has at most one version being worked on.
            $table->unsignedTinyInteger('open_flag')->nullable()
                ->virtualAs("case when status <> 'published' then 1 end");
            $table->unique(['question_id', 'version_number']);
            $table->unique(['question_id', 'open_flag']);
            $table->unique(['id', 'question_id']);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->foreign(['published_version_id', 'id'], 'questions_published_version_foreign')
                ->references(['id', 'question_id'])->on('question_versions');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropForeign('questions_published_version_foreign');
        });

        Schema::dropIfExists('question_versions');
    }
};
