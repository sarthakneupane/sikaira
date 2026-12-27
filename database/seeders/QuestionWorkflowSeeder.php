<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Question;
use App\Models\User;
use App\Services\Examination\QuestionService;
use Database\Seeders\Concerns\DevelopmentOnly;
use Database\Seeders\Concerns\SeedsQuestions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One question in each workflow situation, tagged "Workflow Demo". Every step goes through
 * QuestionService, so the history reads as if staff had done it. A demo question that exists
 * is left alone, whatever anyone has since done with it.
 */
class QuestionWorkflowSeeder extends Seeder
{
    use DevelopmentOnly, SeedsQuestions;

    private QuestionService $questions;

    private User $author;

    private User $reviewer;

    public function run(QuestionService $questions): void
    {
        $this->assertDevelopment();

        $this->questions = $questions;
        $this->author = $this->demoUser('questions@example.com', RoleName::QuestionManager->value);
        $this->reviewer = $this->demoUser('reviewer@example.com', RoleName::Reviewer->value);

        foreach (require database_path('seeders/data/questions_workflow.php') as $scenario => $row) {
            if ($this->findQuestion($row)) {
                continue;
            }

            DB::transaction(function () use ($scenario, $row): void {
                $data = $this->payload('NASU-GK', $row);
                $this->play($scenario, $this->questions->create($this->author, $data), $data);
            });
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function play(string $scenario, Question $question, array $data): void
    {
        match ($scenario) {
            'draft_incomplete', 'draft_ready' => null,
            'in_review' => $this->submit($question),
            'sent_back' => [
                $this->submit($question),
                $this->questions->sendBack($question, $this->reviewer, 'Add the year of the source to the explanation, then submit again.'),
            ],
            'rejected' => [
                $this->submit($question),
                $this->questions->reject($question, $this->reviewer, 'Ambiguous: "biggest" could mean area, depth or volume. Write a new question with one measure.'),
            ],
            'published_with_draft' => [
                $this->publish($question),
                $this->questions->update($question, $this->author, [
                    'explanation_en' => $data['explanation_en'].' Draft note: add the other two levels of government to this explanation.',
                    'revision' => $question->refresh()->revision,
                ] + $data),
            ],
            'archived' => [
                $this->publish($question),
                $this->questions->archive($question, $this->author),
            ],
            'restored' => [
                $this->publish($question),
                $this->questions->archive($question, $this->author),
                $this->questions->restore($question, $this->author),
            ],
        };
    }

    private function submit(Question $question): void
    {
        $this->questions->submitForReview($question, actor: $this->author);
    }

    private function publish(Question $question): void
    {
        $this->submit($question);
        $this->questions->publish($question, $this->reviewer);
    }
}
