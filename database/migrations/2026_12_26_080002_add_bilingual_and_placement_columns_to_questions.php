<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Accent sensitive, so that words differing only by a mark such as chandrabindu stay distinct. */
    private const COLLATION = 'utf8mb4_0900_as_ci';

    public function up(): void
    {
        Schema::table('question_versions', function (Blueprint $table) {
            $table->text('question_text_ne')->nullable()->collation(self::COLLATION)->after('version_number');
            $table->text('question_text_en')->nullable()->collation(self::COLLATION)->after('question_text_ne');
            $table->text('explanation_ne')->nullable()->collation(self::COLLATION)->after('question_text_en');
            $table->text('explanation_en')->nullable()->collation(self::COLLATION)->after('explanation_ne');
            $table->unsignedBigInteger('subject_id')->nullable()->after('explanation_en');
            $table->unsignedBigInteger('chapter_id')->nullable()->after('subject_id');
            $table->unsignedBigInteger('topic_id')->nullable()->after('chapter_id');
            $table->foreignId('question_image_id')->nullable()->after('topic_id')->constrained('question_media')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->restrictOnDelete();
        });

        Schema::table('question_options', function (Blueprint $table) {
            $table->text('option_text_ne')->nullable()->collation(self::COLLATION)->after('question_version_id');
            $table->text('option_text_en')->nullable()->collation(self::COLLATION)->after('option_text_ne');
            $table->foreignId('image_id')->nullable()->after('option_text_en')->constrained('question_media')->restrictOnDelete();
        });

        Schema::table('questions', function (Blueprint $table) {
            // Raised on every change. An editor holding an older number is refused.
            $table->unsignedInteger('revision')->default(0)->after('published_version_id');
        });

        Schema::create('question_version_levels', function (Blueprint $table) {
            $table->foreignId('question_version_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_level_id')->constrained()->restrictOnDelete();
            $table->primary(['question_version_id', 'exam_level_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_version_levels');
        Schema::table('questions', fn (Blueprint $table) => $table->dropColumn('revision'));
        Schema::table('question_options', function (Blueprint $table) {
            $table->dropConstrainedForeignId('image_id');
            $table->dropColumn(['option_text_ne', 'option_text_en']);
        });
        Schema::table('question_versions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('question_image_id');
            $table->dropConstrainedForeignId('updated_by');
            $table->dropColumn(['question_text_ne', 'question_text_en', 'explanation_ne', 'explanation_en', 'subject_id', 'chapter_id', 'topic_id']);
        });
    }
};
