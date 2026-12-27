<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Checked before any change: MySQL cannot roll schema statements back.
        $unpublished = DB::table('mock_exam_questions')
            ->join('questions', 'questions.id', '=', 'mock_exam_questions.question_id')
            ->whereNull('questions.published_version_id')->count();

        if ($unpublished > 0) {
            throw new RuntimeException("{$unpublished} mock exam entries point to questions with no published version. Publish or remove them, then migrate again.");
        }

        Schema::table('mock_exam_questions', function (Blueprint $table) {
            $table->unsignedBigInteger('question_version_id')->nullable()->after('question_id');
        });

        // Until now an exam served the live version, so that is the one each entry keeps.
        DB::statement('UPDATE mock_exam_questions m JOIN questions q ON q.id = m.question_id SET m.question_version_id = q.published_version_id');

        Schema::table('mock_exam_questions', function (Blueprint $table) {
            $table->unsignedBigInteger('question_version_id')->nullable(false)->change();
            $table->foreign(['question_version_id', 'question_id'], 'exam_questions_version_question_foreign')
                ->references(['id', 'question_id'])->on('question_versions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('mock_exam_questions', function (Blueprint $table) {
            $table->dropForeign('exam_questions_version_question_foreign');
            // MySQL keeps the index it made for the key.
            $table->dropIndex('exam_questions_version_question_foreign');
            $table->dropColumn('question_version_id');
        });
    }
};
