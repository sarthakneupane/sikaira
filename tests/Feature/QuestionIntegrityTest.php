<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\RoleName;
use App\Models\ExamLevel;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Services\Examination\QuestionService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class QuestionIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    private User $writer;

    private User $reviewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->writer = User::factory()->create()->assignRole(RoleName::QuestionManager->value);
        $this->reviewer = User::factory()->create()->assignRole(RoleName::Reviewer->value);
    }

    /**
     * @param  list<bool>  $correct  one entry per option
     * @return array<string, mixed>
     */
    private function payload(array $correct = [true, false], string $text = 'Original text?'): array
    {
        $level = ExamLevel::factory()->create();
        $subject = Subject::factory()->create();
        $level->subjects()->attach($subject);

        return [
            'subject_id' => $subject->id,
            'level_ids' => [$level->id],
            'topic_id' => null,
            'question_type' => 'single_choice',
            'question_text_en' => $text,
            'explanation_en' => 'Because.',
            'difficulty' => 'easy',
            'marks' => 2,
            'negative_marks' => 0.4,
            'options' => array_map(fn (bool $flag, int $i): array => ['option_text_en' => "Option {$i}", 'is_correct' => $flag], $correct, array_keys($correct)),
        ];
    }

    private function service(): QuestionService
    {
        return app(QuestionService::class);
    }

    private function publishedQuestion(): Question
    {
        $question = $this->service()->create($this->writer, $this->payload());
        $this->service()->submitForReview($question);
        $this->service()->publish($question, $this->reviewer);

        return $question->fresh();
    }

    public function test_create_and_update_reject_two_correct_options(): void
    {
        $this->actingAs($this->writer)->post('/admin/questions', $this->payload([true, true]))
            ->assertSessionHasErrors('options');
        $this->assertDatabaseCount('questions', 0);

        $question = $this->service()->create($this->writer, $this->payload());

        $this->actingAs($this->writer)->put("/admin/questions/{$question->id}", $this->payload([true, true]) + ['revision' => 0])
            ->assertSessionHasErrors('options');
    }

    public function test_the_database_allows_only_one_correct_option(): void
    {
        $version = $this->service()->create($this->writer, $this->payload())->versions()->sole();

        $this->expectException(QueryException::class);

        $version->options()->create(['option_text_en' => 'Second right answer', 'is_correct' => true, 'display_order' => 3]);
    }

    public function test_incomplete_drafts_can_be_saved_but_not_reviewed(): void
    {
        foreach ([[false, false], [true], []] as $correct) {
            $question = $this->service()->create($this->writer, $this->payload($correct));

            $this->actingAs($this->writer)->post("/admin/questions/{$question->id}/review")
                ->assertSessionHasErrors('options');
            $this->assertSame(ContentStatus::Draft, $question->versions()->sole()->status);
        }
    }

    public function test_publishing_requires_review_and_revalidates(): void
    {
        $question = $this->service()->create($this->writer, $this->payload());

        $this->actingAs($this->reviewer)->post("/admin/questions/{$question->id}/publish", ['revision' => $question->fresh()->revision])
            ->assertSessionHasErrors('status');

        $this->service()->submitForReview($question);
        // Damage the version after submission: publishing must check again.
        $question->versions()->sole()->options()->get()->firstWhere('is_correct', true)->delete();

        $this->actingAs($this->reviewer)->post("/admin/questions/{$question->id}/publish", ['revision' => $question->fresh()->revision])
            ->assertSessionHasErrors('options');
        $this->assertNull($question->fresh()->published_version_id);
    }

    public function test_the_workflow_through_the_endpoints_respects_permissions(): void
    {
        $this->actingAs($this->writer)->post('/admin/questions', $this->payload())->assertSessionHasNoErrors();
        $question = Question::sole();
        $this->actingAs($this->writer)->post("/admin/questions/{$question->id}/review")->assertSessionHasNoErrors();
        $this->actingAs($this->writer)->post("/admin/questions/{$question->id}/publish", ['revision' => $question->fresh()->revision])->assertForbidden();
        $this->actingAs($this->reviewer)->put("/admin/questions/{$question->id}", $this->payload())->assertForbidden();
        $this->actingAs($this->reviewer)->post("/admin/questions/{$question->id}/publish", ['revision' => $question->fresh()->revision])->assertSessionHasNoErrors();

        $this->assertSame($this->reviewer->id, $question->fresh()->publishedVersion->reviewed_by);
    }

    public function test_editing_a_published_question_creates_a_new_version(): void
    {
        $question = $this->publishedQuestion();
        $first = $question->publishedVersion;

        $draft = $this->service()->update($question, $this->writer, $this->payload([false, true], 'Corrected text?'));

        $this->assertSame(2, $draft->version_number);
        $this->assertSame($first->id, $question->fresh()->published_version_id);
        $this->assertSame('Original text?', $first->fresh()->question_text_en);
        $this->assertTrue($first->options()->first()->is_correct);

        $this->service()->update($question, $this->writer, $this->payload([false, true], 'Corrected again?'));
        $this->assertSame(2, $question->versions()->count());

        $this->service()->submitForReview($question);
        $this->service()->publish($question, $this->reviewer);
        $this->assertSame($draft->id, $question->fresh()->published_version_id);
    }

    public function test_published_versions_and_their_options_are_locked(): void
    {
        $version = $this->publishedQuestion()->publishedVersion;
        $option = $version->options()->first();

        foreach ([
            fn () => $version->update(['question_text_en' => 'Changed']),
            fn () => $version->delete(),
            fn () => $option->update(['is_correct' => false]),
            fn () => $option->delete(),
            fn () => $version->options()->create(['option_text_en' => 'Extra', 'is_correct' => false, 'display_order' => 9]),
        ] as $write) {
            try {
                $write();
                $this->fail('A published version was changed.');
            } catch (LogicException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
