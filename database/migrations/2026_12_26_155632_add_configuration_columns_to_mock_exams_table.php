<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mock_exams', function (Blueprint $table) {
            $table->text('instructions_ne')->nullable()->after('description');
            $table->text('instructions_en')->nullable()->after('instructions_ne');
            // How many questions the paper is meant to hold; the entries are what it holds.
            $table->unsignedSmallInteger('question_count')->nullable()->after('duration_minutes');
            // Share of a question's marks deducted for a wrong answer.
            $table->decimal('negative_marking_percent', 5, 2)->nullable()->after('negative_marking_enabled');
            // Raised on every change. An editor holding an older number is refused.
            $table->unsignedInteger('revision')->default(0)->after('status');
            $table->timestamp('published_at')->nullable()->after('revision');
            $table->foreignId('published_by')->nullable()->after('published_at')->constrained('users')->restrictOnDelete();
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('mock_exams', function (Blueprint $table) {
            $table->dropConstrainedForeignId('published_by');
            $table->dropColumn([
                'instructions_ne', 'instructions_en', 'question_count',
                'negative_marking_percent', 'revision', 'published_at',
            ]);
        });
    }

    /**
     * Exams that already exist take their values from what they hold. A percentage is only
     * filled in where every entry uses the same one.
     */
    private function backfill(): void
    {
        DB::statement('UPDATE mock_exams m SET m.question_count =
            NULLIF((SELECT COUNT(*) FROM mock_exam_questions q WHERE q.mock_exam_id = m.id), 0),
            m.updated_at = m.updated_at');

        DB::statement('UPDATE mock_exams m SET m.negative_marking_percent =
            (SELECT IF(COUNT(DISTINCT q.negative_marks / q.marks) = 1, NULLIF(ROUND(MAX(q.negative_marks / q.marks) * 100, 2), 0), NULL)
                FROM mock_exam_questions q WHERE q.mock_exam_id = m.id AND q.marks > 0),
            m.updated_at = m.updated_at
            WHERE m.negative_marking_enabled = 1');

        DB::statement("UPDATE mock_exams SET published_at = updated_at, updated_at = updated_at WHERE status = 'published'");
    }
};
