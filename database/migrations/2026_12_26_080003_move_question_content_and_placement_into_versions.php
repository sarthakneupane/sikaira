<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A one-off, approved exception to "never mass-update versions": published rows must gain
     * the new columns, and their wording and placement stay exactly what they were.
     */
    public function up(): void
    {
        $devanagari = "'[ऀ-ॿ]'";

        DB::statement("UPDATE question_versions v JOIN questions q ON q.id = v.question_id SET
            v.subject_id = q.subject_id, v.chapter_id = q.chapter_id, v.topic_id = q.topic_id,
            v.question_text_ne = IF(v.question_text REGEXP {$devanagari}, v.question_text, NULL),
            v.question_text_en = IF(v.question_text REGEXP {$devanagari}, NULL, v.question_text),
            v.explanation_ne = IF(v.explanation REGEXP {$devanagari}, v.explanation, NULL),
            v.explanation_en = IF(v.explanation REGEXP {$devanagari}, NULL, v.explanation),
            v.updated_by = v.created_by");

        DB::statement("UPDATE question_options SET
            option_text_ne = IF(option_text REGEXP {$devanagari}, option_text, NULL),
            option_text_en = IF(option_text REGEXP {$devanagari}, NULL, option_text)");

        // Until now a question was reachable from every level of its subject.
        DB::statement('INSERT INTO question_version_levels (question_version_id, exam_level_id)
            SELECT v.id, l.exam_level_id FROM question_versions v JOIN exam_level_subject l ON l.subject_id = v.subject_id');

        Schema::table('question_versions', function (Blueprint $table) {
            $table->dropColumn(['question_text', 'explanation']);
            $table->unsignedBigInteger('subject_id')->nullable(false)->change();
            $table->foreign('subject_id')->references('id')->on('subjects')->restrictOnDelete();
            $table->foreign('chapter_id')->references('id')->on('chapters')->restrictOnDelete();
            $table->foreign('topic_id')->references('id')->on('topics')->restrictOnDelete();
        });

        Schema::table('question_options', fn (Blueprint $table) => $table->dropColumn('option_text'));

        Schema::table('questions', function (Blueprint $table) {
            $table->dropForeign(['subject_id']);
            $table->dropForeign(['chapter_id']);
            $table->dropForeign(['topic_id']);
            $table->dropIndex(['subject_id', 'topic_id']);
            $table->dropColumn(['subject_id', 'chapter_id', 'topic_id']);
        });
    }

    /**
     * Restores the old columns from the live version, or the newest one if nothing is live.
     */
    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->unsignedBigInteger('topic_id')->nullable()->after('id');
            $table->unsignedBigInteger('subject_id')->nullable()->after('topic_id');
            $table->unsignedBigInteger('chapter_id')->nullable()->after('subject_id');
        });
        Schema::table('question_versions', function (Blueprint $table) {
            $table->text('question_text')->nullable();
            $table->text('explanation')->nullable();
        });
        Schema::table('question_options', fn (Blueprint $table) => $table->text('option_text')->nullable());

        DB::statement('UPDATE questions q JOIN question_versions v ON v.id = COALESCE(q.published_version_id,
            (SELECT id FROM question_versions WHERE question_id = q.id ORDER BY version_number DESC LIMIT 1))
            SET q.subject_id = v.subject_id, q.chapter_id = v.chapter_id, q.topic_id = v.topic_id');
        DB::statement("UPDATE question_versions SET question_text = COALESCE(question_text_en, question_text_ne, ''),
            explanation = COALESCE(explanation_en, explanation_ne)");
        DB::statement("UPDATE question_options SET option_text = COALESCE(option_text_en, option_text_ne, '')");

        Schema::table('question_versions', function (Blueprint $table) {
            $table->dropForeign(['subject_id']);
            $table->dropForeign(['chapter_id']);
            $table->dropForeign(['topic_id']);
        });
        Schema::table('questions', function (Blueprint $table) {
            $table->foreign('subject_id')->references('id')->on('subjects')->restrictOnDelete();
            $table->foreign('chapter_id')->references('id')->on('chapters')->restrictOnDelete();
            $table->foreign('topic_id')->references('id')->on('topics')->restrictOnDelete();
            $table->index(['subject_id', 'topic_id']);
        });
    }
};
