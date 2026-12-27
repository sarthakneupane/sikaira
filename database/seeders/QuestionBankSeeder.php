<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Services\Examination\QuestionService;
use Database\Seeders\Concerns\DevelopmentOnly;
use Database\Seeders\Concerns\SeedsQuestions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The Stage I question bank. Each new question is written, submitted by the question manager
 * and published by the reviewer. One that is already there is left exactly as it is.
 */
class QuestionBankSeeder extends Seeder
{
    use DevelopmentOnly, SeedsQuestions;

    public const FILES = ['NASU-GK' => 'questions_gk.php', 'NASU-GMAT' => 'questions_gmat.php'];

    public function run(QuestionService $questions): void
    {
        $this->assertDevelopment();

        $author = $this->demoUser('questions@example.com', RoleName::QuestionManager->value);
        $reviewer = $this->demoUser('reviewer@example.com', RoleName::Reviewer->value);

        foreach (self::FILES as $subjectCode => $file) {
            foreach (require database_path("seeders/data/{$file}") as $row) {
                if ($this->findQuestion($row)) {
                    continue;
                }

                DB::transaction(function () use ($questions, $author, $reviewer, $subjectCode, $row): void {
                    $question = $questions->create($author, $this->payload($subjectCode, $row));
                    $questions->submitForReview($question, actor: $author);
                    $questions->publish($question, $reviewer);
                });
            }
        }
    }
}
