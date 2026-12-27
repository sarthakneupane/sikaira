<?php

namespace Tests\Feature;

use App\Enums\AttemptStatus;
use App\Enums\RoleName;
use App\Http\Resources\AttemptReviewResource;
use App\Models\ExamLevel;
use App\Models\MockExam;
use App\Models\MockExamQuestion;
use App\Models\Question;
use App\Models\QuestionVersion;
use App\Models\User;
use App\Services\Examination\AttemptService;
use App\Services\Examination\QuestionService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class ExamAttemptTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    private AttemptService $service;

    private MockExam $exam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AttemptService::class);
        $this->exam = MockExam::factory()->create();
        MockExamQuestion::factory()->count(3)->for($this->exam)->create(['marks' => 2, 'negative_marks' => 0.5]);
    }

    private function student(): User
    {
        return User::factory()->create()->assignRole(RoleName::Student->value);
    }

    /**
     * Answers the first question correctly, the second wrongly and leaves the third blank.
     *
     * @return array<int, int>
     */
    private function selections(): array
    {
        [$first, $second] = $this->exam->questions()->orderBy('questions.id')->get()->all();

        return [
            $first->id => $first->publishedVersion->options()->where('is_correct', true)->value('id'),
            $second->id => $second->publishedVersion->options()->where('is_correct', false)->value('id'),
        ];
    }

    public function test_only_the_owner_can_view_or_submit_an_attempt(): void
    {
        $owner = $this->student();
        $attempt = $this->service->start($owner, $this->exam);

        $this->assertTrue($owner->can('view', $attempt));
        $this->assertTrue($owner->can('submit', $attempt));
        $this->assertFalse($this->student()->can('view', $attempt));
        $this->assertFalse($this->student()->can('submit', $attempt));
    }

    public function test_scoring_uses_the_marks_captured_at_the_start(): void
    {
        $attempt = $this->service->start($this->student(), $this->exam);
        MockExamQuestion::query()->update(['marks' => 100]);

        $result = $this->service->submit($attempt, $this->selections());

        $this->assertSame(AttemptStatus::Submitted, $result->status);
        $this->assertSame(
            [3, 2, 1, 1, 1, '1.50'],
            [$result->total_questions, $result->attempted_questions, $result->correct_answers,
                $result->incorrect_answers, $result->unanswered_questions, $result->obtained_marks],
        );
    }

    public function test_starting_twice_returns_the_open_attempt(): void
    {
        $student = $this->student();

        $first = $this->service->start($student, $this->exam);

        $this->assertTrue($this->service->start($student, $this->exam)->is($first));
        $this->assertDatabaseCount('exam_attempt_answers', 3);
    }

    public function test_an_attempt_cannot_be_submitted_twice(): void
    {
        $attempt = $this->service->start($this->student(), $this->exam);
        $this->service->submit($attempt, []);

        $this->expectException(ValidationException::class);

        $this->service->submit($attempt, $this->selections());
    }

    public function test_answers_sent_after_the_time_limit_are_ignored(): void
    {
        $attempt = $this->service->start($this->student(), $this->exam);
        $selections = $this->selections();
        $this->travel($this->exam->duration_minutes + 1)->minutes();

        $result = $this->service->submit($attempt, $selections);

        $this->assertSame(0, $result->attempted_questions);
    }

    public function test_history_is_unchanged_after_a_question_is_edited(): void
    {
        $attempt = $this->service->start($this->student(), $this->exam);
        $selections = $this->selections();
        $question = $this->exam->questions()->orderBy('questions.id')->first();
        $seen = $question->publishedVersion;

        // Publish a new version that rewords the question and moves the correct answer.
        $writer = $this->student();
        $questions = app(QuestionService::class);
        $level = ExamLevel::factory()->create();
        $level->subjects()->attach($seen->subject_id);
        $questions->update($question, $writer, [
            'subject_id' => $seen->subject_id, 'level_ids' => [$level->id], 'topic_id' => null, 'question_type' => 'single_choice',
            'question_text_en' => 'Rewritten?', 'explanation_en' => 'New reason.', 'difficulty' => 'hard',
            'marks' => 9, 'negative_marks' => 3,
            'options' => [['option_text_en' => 'A', 'is_correct' => false], ['option_text_en' => 'B', 'is_correct' => true]],
        ]);
        $questions->submitForReview($question);
        $questions->publish($question, $writer);
        $this->exam->update(['duration_minutes' => 1, 'pass_marks' => 99]);
        $this->travel(10)->minutes();

        $result = $this->service->submit($attempt, $selections);
        $review = (new AttemptReviewResource($result))->resolve();

        $this->assertSame('1.50', $result->obtained_marks);
        $this->assertNull($review['pass_marks']);
        $first = collect($review['answers'])->firstWhere('question_id', $question->id);
        $this->assertSame($seen->question_text_en, $first['question_text_en']);
        $this->assertSame($seen->explanation_en, $first['explanation_en']);
        $this->assertCount(4, $first['options']);
        $this->assertTrue($first['is_correct']);

        // The exam keeps the version it was built with, for new attempts too.
        $next = $this->service->start($this->student(), $this->exam->fresh());
        $this->assertNotSame($seen->id, $question->fresh()->published_version_id);
        $this->assertSame(
            $seen->id,
            $next->answers()->where('question_id', $question->id)->value('question_version_id'),
        );
    }

    public function test_versions_used_in_attempts_cannot_be_deleted(): void
    {
        $attempt = $this->service->start($this->student(), $this->exam);
        $versionId = $attempt->answers()->value('question_version_id');

        $this->expectException(QueryException::class);

        // Bypasses the model guard to prove the database blocks it on its own.
        QuestionVersion::whereKey($versionId)->delete();
    }

    public function test_answers_are_not_revealed_before_submission(): void
    {
        $attempt = $this->service->start($this->student(), $this->exam);

        $this->expectException(LogicException::class);

        (new AttemptReviewResource($attempt))->resolve();
    }

    public function test_an_unpublished_question_cannot_be_served(): void
    {
        $this->expectException(ValidationException::class);

        MockExamQuestion::factory()->for($this->exam)->create(['question_id' => Question::factory()]);
    }

    public function test_an_option_from_another_question_is_rejected(): void
    {
        $attempt = $this->service->start($this->student(), $this->exam);
        $questionId = $attempt->answers()->value('question_id');
        $foreignOption = Question::factory()->published()->create()->publishedVersion->options()->value('question_options.id');

        try {
            $this->service->submit($attempt, [$questionId => $foreignOption]);
            $this->fail('A foreign option was accepted.');
        } catch (ValidationException) {
            $this->assertSame(AttemptStatus::InProgress, $attempt->fresh()->status);
        }

        // The database refuses it too, even if application code were bypassed.
        $this->expectException(QueryException::class);
        $attempt->answers()->first()->forceFill(['selected_option_id' => $foreignOption])->save();
    }
}
