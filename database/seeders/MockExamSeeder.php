<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\ExamLevel;
use App\Models\MockExam;
use App\Models\Question;
use App\Models\User;
use App\Services\Examination\MockExamService;
use Database\Seeders\Concerns\DevelopmentOnly;
use Database\Seeders\Concerns\SeedsQuestions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Two full Stage I papers from the seeded bank. The bank holds each chapter at twice its
 * weight in the paper, so alternate questions make two papers that do not overlap.
 */
class MockExamSeeder extends Seeder
{
    use DevelopmentOnly, SeedsQuestions;

    private const EXAMS = [
        ['nayab-subba-stage-1-model-set-1', 'Nayab Subba Stage I – Model Set 1 (नमुना सेट १)', true],
        ['nayab-subba-stage-1-model-set-2', 'Nayab Subba Stage I – Model Set 2 (नमुना सेट २)', false],
    ];

    public function run(MockExamService $exams): void
    {
        $this->assertDevelopment();

        $level = ExamLevel::where('code', 'STAGE-1')->whereRelation('examination', 'code', 'NASU-NT')->firstOrFail();
        $admin = $this->demoUser('admin@example.com', RoleName::Admin->value);

        foreach (self::EXAMS as $set => [$slug, $title, $publish]) {
            if (MockExam::withTrashed()->where('exam_level_id', $level->id)->where('slug', $slug)->exists()) {
                continue;
            }

            $questions = $this->paper($set);

            // A question staff have archived or removed would leave the paper short.
            if ($questions === null) {
                $this->command?->warn("Skipped {$title}: some of its questions are no longer available.");

                continue;
            }

            try {
                $this->create($exams, $level, $admin, $slug, $title, $questions, $publish);
            } catch (ValidationException $exception) {
                $this->command?->warn("Skipped {$title}: ".implode(' ', array_merge(...array_values($exception->errors()))));
            }
        }
    }

    /**
     * Written and published the way staff do it, so a seeded paper passes the same checks.
     *
     * @param  list<Question>  $questions
     */
    private function create(MockExamService $exams, ExamLevel $level, User $admin, string $slug, string $title, array $questions, bool $publish): void
    {
        DB::transaction(function () use ($exams, $level, $admin, $slug, $title, $questions, $publish): void {
            $exam = $exams->create($admin, [
                'exam_level_id' => $level->id,
                'title' => $title,
                'description' => '30 General Knowledge and 20 General Mental Ability questions.',
                'duration_minutes' => 45,
                'question_count' => count($questions),
                'total_marks' => 100,
                'pass_marks' => 45,
                'negative_marking_enabled' => true,
                'negative_marking_percent' => 20,
            ]);
            // The fixed slug is what makes a second run recognise the paper.
            $exam->forceFill(['slug' => $slug])->save();
            $exams->addQuestions($exam, array_map(fn (Question $question): int => $question->id, $questions), $exam->revision);

            if ($publish) {
                $exams->publish($exam, $admin, $exam->fresh()->revision);
            }
        });
    }

    /**
     * @return list<Question>|null
     */
    private function paper(int $set): ?array
    {
        $paper = [];

        foreach (QuestionBankSeeder::FILES as $file) {
            $chapters = collect(require database_path("seeders/data/{$file}"))->groupBy(fn (array $row): string => strtok($row[0], '.'));

            foreach ($chapters as $rows) {
                foreach ($rows->nth(2, $set) as $row) {
                    $question = $this->findQuestion($row);

                    if ($question?->published_version_id === null || $question->archived_at !== null || $question->trashed()) {
                        return null;
                    }

                    $paper[] = $question;
                }
            }
        }

        return $paper;
    }
}
