<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\QuestionAction;
use App\Enums\QuestionState;
use App\Enums\RoleName;
use App\Exceptions\StaleQuestionException;
use App\Http\Resources\AttemptReviewResource;
use App\Models\ExamLevel;
use App\Models\MockExam;
use App\Models\MockExamQuestion;
use App\Models\Question;
use App\Models\QuestionHistory;
use App\Models\QuestionMedia;
use App\Models\Subject;
use App\Models\User;
use App\Services\Examination\AttemptService;
use App\Services\Examination\QuestionService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuestionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    private User $author;

    private User $reviewer;

    private ExamLevel $level;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->author = $this->userWith(RoleName::QuestionManager);
        $this->reviewer = $this->userWith(RoleName::Reviewer);
        $this->level = ExamLevel::factory()->create();
        $this->subject = Subject::factory()->create();
        $this->level->subjects()->attach($this->subject);
    }

    private function userWith(RoleName $role): User
    {
        return User::factory()->create()->assignRole($role->value);
    }

    private function service(): QuestionService
    {
        return app(QuestionService::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'subject_id' => $this->subject->id,
            'level_ids' => [$this->level->id],
            'question_type' => 'single_choice',
            'question_text_en' => 'Original wording',
            'difficulty' => 'medium',
            'marks' => 2,
            'negative_marks' => 0.4,
            'options' => [['option_text_en' => 'Right', 'is_correct' => true], ['option_text_en' => 'Wrong', 'is_correct' => false]],
        ];
    }

    private function inReview(array $overrides = []): Question
    {
        $question = $this->service()->create($this->author, $this->payload($overrides));
        $this->service()->submitForReview($question, null, $this->author);

        return $question->fresh();
    }

    private function published(array $overrides = []): Question
    {
        $question = $this->inReview($overrides);
        $this->service()->publish($question, $this->reviewer);

        return $question->fresh();
    }

    /**
     * @return list<QuestionAction>
     */
    private function actions(Question $question): array
    {
        return $question->history()->orderBy('id')->get()->pluck('action')->all();
    }

    private function decide(string $outcome, Question $question, array $data = []): TestResponse
    {
        return $this->post("/admin/questions/{$question->id}/{$outcome}", $data + ['revision' => $question->revision, 'comment' => 'Because.']);
    }

    public function test_every_action_is_recorded_with_who_did_it(): void
    {
        $question = $this->service()->create($this->author, $this->payload());
        $this->service()->update($question, $this->author, $this->payload());
        $this->service()->submitForReview($question, null, $this->author);
        $this->service()->sendBack($question, $this->reviewer, 'Fix the spelling.');
        $this->service()->submitForReview($question, null, $this->author);
        $this->service()->publish($question, $this->reviewer);
        $this->service()->update($question, $this->author, $this->payload(['question_text_en' => 'Second']));
        $this->service()->submitForReview($question, null, $this->author);
        $this->service()->reject($question, $this->reviewer, 'Out of syllabus.');
        $this->service()->archive($question, $this->author);
        $this->service()->restore($question, $this->author);

        $this->assertSame([
            QuestionAction::DraftCreated, QuestionAction::DraftSaved, QuestionAction::Submitted, QuestionAction::SentBack,
            QuestionAction::Submitted, QuestionAction::Published, QuestionAction::DraftCreated, QuestionAction::Submitted,
            QuestionAction::Rejected, QuestionAction::Archived, QuestionAction::Restored,
        ], $this->actions($question));
        $sent = $question->history()->where('action', QuestionAction::SentBack)->sole();
        $this->assertSame([$this->reviewer->id, 'Fix the spelling.', 1], [$sent->user_id, $sent->comment, $sent->version->version_number]);
    }

    public function test_history_cannot_be_changed_or_deleted(): void
    {
        $entry = $this->service()->create($this->author, $this->payload())->history()->sole();

        foreach ([fn () => $entry->update(['comment' => 'edited']), fn () => $entry->delete()] as $write) {
            try {
                $write();
                $this->fail('History was changed.');
            } catch (LogicException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_question_with_history_cannot_be_hard_deleted(): void
    {
        $question = $this->service()->create($this->author, $this->payload());

        $this->expectException(QueryException::class);

        $question->forceDelete();
    }

    public function test_a_failed_action_records_nothing(): void
    {
        $question = $this->service()->create($this->author, $this->payload(['options' => []]));

        try {
            $this->service()->submitForReview($question);
            $this->fail('An incomplete draft was submitted.');
        } catch (ValidationException) {
            $this->assertSame([QuestionAction::DraftCreated], $this->actions($question));
        }
    }

    public function test_the_history_is_saved_with_the_action_or_not_at_all(): void
    {
        $question = $this->inReview();
        QuestionHistory::creating(fn () => throw new LogicException('History unavailable.'));

        try {
            $this->service()->publish($question, $this->reviewer);
            $this->fail('Published without history.');
        } catch (LogicException) {
            $this->assertNull($question->fresh()->published_version_id);
            $this->assertSame(ContentStatus::Review, $question->versions()->sole()->status);
        }
    }

    public function test_send_back_returns_the_draft_with_the_comment(): void
    {
        $question = $this->inReview();

        $this->actingAs($this->reviewer);
        $this->decide('send-back', $question, ['comment' => 'Add an explanation.'])->assertRedirect(route('admin.questions.reviews'));

        $this->assertSame(ContentStatus::Draft, $question->fresh()->openVersion->status);
        $this->actingAs($this->author)->get("/admin/questions/{$question->id}/edit")
            ->assertSee('Sent back by '.$this->reviewer->name)->assertSee('Add an explanation.');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function outcomesNeedingAReason(): array
    {
        return ['send back' => ['send-back'], 'reject' => ['reject']];
    }

    #[DataProvider('outcomesNeedingAReason')]
    public function test_turning_a_version_down_needs_a_comment(string $outcome): void
    {
        $question = $this->inReview();

        $this->actingAs($this->reviewer);
        $this->decide($outcome, $question, ['comment' => '  '])->assertSessionHasErrors('comment');

        $this->assertSame(ContentStatus::Review, $question->fresh()->openVersion->status);
    }

    public function test_a_rejected_version_is_closed_and_a_revision_starts_a_new_one(): void
    {
        $question = $this->inReview();
        $this->actingAs($this->reviewer);
        $this->decide('reject', $question)->assertSessionHasNoErrors();
        $question->refresh();
        $rejected = $question->versions()->sole();

        $this->assertSame(QuestionState::Rejected, $question->state());
        $this->assertSame([$question->id], Question::inState(QuestionState::Rejected)->pluck('id')->all());
        $this->assertNull($question->openVersion);
        foreach ([
            fn () => $rejected->update(['question_text_en' => 'Changed']),
            fn () => $rejected->options()->first()->delete(),
            fn () => $rejected->levels()->detach($this->level->id),
        ] as $write) {
            try {
                $write();
                $this->fail('A rejected version was changed.');
            } catch (LogicException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->decide('publish', $question)->assertSessionHasErrors('status');

        $draft = $this->service()->update($question, $this->author, $this->payload(['question_text_en' => 'Reworked']));

        $this->assertSame(2, $draft->version_number);
        $this->assertSame('Original wording', $rejected->fresh()->question_text_en);
        $this->assertSame(QuestionState::Draft, $question->fresh()->state());
    }

    public function test_rejecting_a_newer_draft_leaves_the_live_version_alone(): void
    {
        $question = $this->published();
        $live = $question->published_version_id;
        $this->service()->update($question, $this->author, $this->payload(['question_text_en' => 'Proposed']));
        $this->service()->submitForReview($question);
        $this->service()->reject($question, $this->reviewer, 'No.');

        $question->refresh();
        $this->assertSame($live, $question->published_version_id);
        $this->assertSame(QuestionState::Published, $question->state());
    }

    public function test_the_review_page_shows_both_versions_and_what_changed(): void
    {
        $question = $this->published(['question_text_ne' => 'पहिलो']);
        $this->service()->update($question, $this->author, $this->payload(['question_text_en' => 'Proposed wording', 'marks' => 5]));
        $this->service()->submitForReview($question);

        $this->actingAs($this->reviewer)->get("/admin/questions/{$question->id}/review")
            ->assertOk()
            ->assertSee(['Submitted · version 2', 'Live now · version 1', 'Proposed wording', 'Original wording', 'Correct answer'])
            ->assertSee('Changed from the live version: Nepali question, English question, Marks.')
            ->assertSee(['Approve and publish', 'Send back', 'Reject']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function outcomes(): array
    {
        return ['approve' => ['publish'], 'send back' => ['send-back'], 'reject' => ['reject']];
    }

    #[DataProvider('outcomes')]
    public function test_a_decision_on_a_changed_question_is_refused(string $outcome): void
    {
        $question = $this->inReview();
        $seen = $question->revision;
        $this->service()->update($question, $this->author, $this->payload(['question_text_en' => 'Changed meanwhile']));
        $this->service()->submitForReview($question);
        $history = $question->history()->count();
        $this->actingAs($this->reviewer);
        $page = route('admin.questions.review', $question);

        $this->from($page)->followingRedirects()
            ->post("/admin/questions/{$question->id}/{$outcome}", ['revision' => $seen, 'comment' => 'x'])
            ->assertSee('Nothing was done')->assertSee('Changed meanwhile');

        $this->assertSame(ContentStatus::Review, $question->fresh()->openVersion->status);
        $this->assertSame($history, $question->history()->count());
    }

    public function test_the_second_of_two_reviewers_is_refused(): void
    {
        $question = $this->inReview();
        $seen = $question->revision;
        $this->service()->publish($question, $this->reviewer, $seen);

        $this->expectException(StaleQuestionException::class);

        $this->service()->reject($question, $this->userWith(RoleName::Reviewer), 'Too late.', $seen);
    }

    #[DataProvider('outcomes')]
    public function test_authors_cannot_review_their_own_question_when_that_is_off(string $outcome): void
    {
        config(['sikaira.questions.allow_self_approval' => false]);
        $admin = $this->userWith(RoleName::Admin);
        $question = $this->service()->create($admin, $this->payload());
        $this->service()->submitForReview($question);

        $this->actingAs($admin);
        $this->decide($outcome, $question->fresh())->assertSessionHasErrors('status');

        $this->assertSame(ContentStatus::Review, $question->fresh()->openVersion->status);
    }

    /**
     * @return array<string, array{RoleName, int, int}>
     */
    public static function access(): array
    {
        return [
            'admin' => [RoleName::Admin, 200, 302],
            'reviewer' => [RoleName::Reviewer, 200, 403],
            'question manager' => [RoleName::QuestionManager, 403, 302],
            'content manager' => [RoleName::ContentManager, 403, 403],
            'student' => [RoleName::Student, 403, 403],
        ];
    }

    #[DataProvider('access')]
    public function test_reviewing_and_archiving_follow_permissions(RoleName $role, int $review, int $archive): void
    {
        $question = $this->inReview();
        $this->actingAs($this->userWith($role));

        $this->get("/admin/questions/{$question->id}/review")->assertStatus($review);
        if ($review === 403) {
            foreach (['publish', 'send-back', 'reject'] as $outcome) {
                $this->decide($outcome, $question)->assertForbidden();
            }
        }
        $this->post("/admin/questions/{$question->id}/archive", ['revision' => $question->revision])->assertStatus($archive);
        $this->assertSame($archive === 302, $question->fresh()->archived_at !== null);
    }

    public function test_an_archived_question_leaves_the_listings_and_can_be_restored(): void
    {
        $question = $this->published();
        $this->actingAs($this->author);
        $this->post("/admin/questions/{$question->id}/archive", ['revision' => $question->revision])->assertSessionHasNoErrors();

        foreach (['/admin/questions', '/admin/questions/published'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Original wording');
        }
        $this->get('/admin/questions/archived')->assertOk()->assertSee('Original wording');
        $this->get("/admin/questions/{$question->id}")->assertOk()->assertSee(['Archived', 'Restore']);

        try {
            $this->service()->update($question, $this->author, $this->payload());
            $this->fail('An archived question was edited.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $this->post("/admin/questions/{$question->id}/restore", ['revision' => $question->fresh()->revision])->assertSessionHasNoErrors();
        $this->get('/admin/questions')->assertSee('Original wording');
    }

    public function test_a_stale_archive_is_refused(): void
    {
        $question = $this->published();

        $this->actingAs($this->author)->postJson("/admin/questions/{$question->id}/archive", ['revision' => 0])->assertStatus(409);

        $this->assertNull($question->fresh()->archived_at);
    }

    public function test_an_exam_entry_takes_the_live_version_and_keeps_it(): void
    {
        $question = $this->published();
        $first = $question->published_version_id;
        $old = MockExamQuestion::factory()->create(['question_id' => $question->id]);

        $this->service()->update($question, $this->author, $this->payload(['question_text_en' => 'Newer']));
        $this->service()->submitForReview($question);
        $this->service()->publish($question, $this->reviewer);
        $new = MockExamQuestion::factory()->create(['question_id' => $question->id]);

        $this->assertSame($first, $old->fresh()->question_version_id);
        $this->assertSame($question->fresh()->published_version_id, $new->question_version_id);
        $this->actingAs($this->author)->get("/admin/questions/{$question->id}")
            ->assertSeeInOrder(['Mock examinations', $old->mockExam->title, 'version 1']);
    }

    public function test_only_a_published_version_of_the_same_question_can_be_assigned(): void
    {
        $draft = $this->service()->create($this->author, $this->payload());
        $rejected = $this->inReview();
        $this->service()->reject($rejected, $this->reviewer, 'No.');
        $published = $this->published();
        $other = $this->published();

        foreach ([
            ['question_id' => $draft->id],
            ['question_id' => $rejected->id],
            ['question_id' => $published->id, 'question_version_id' => $other->published_version_id],
            ['question_id' => $rejected->id, 'question_version_id' => $rejected->versions()->sole()->id],
        ] as $attributes) {
            try {
                MockExamQuestion::factory()->create($attributes);
                $this->fail('An unusable version was assigned.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertDatabaseCount('mock_exam_questions', 0);
    }

    public function test_archiving_stops_new_use_but_not_existing_exams(): void
    {
        $question = $this->published();
        $exam = MockExam::factory()->create();
        MockExamQuestion::factory()->for($exam)->create(['question_id' => $question->id]);
        $this->service()->archive($question, $this->author);
        $attempts = app(AttemptService::class);
        $student = $this->userWith(RoleName::Student);

        $result = $attempts->submit($attempts->start($student, $exam), []);
        $this->assertSame(1, $result->total_questions);

        $this->expectException(ValidationException::class);
        MockExamQuestion::factory()->create(['question_id' => $question->id]);
    }

    private function upload(): QuestionMedia
    {
        $id = $this->actingAs($this->author)->postJson('/admin/question-media', ['image' => UploadedFile::fake()->image('a.png', 20, 20)])
            ->assertCreated()->json('id');

        return QuestionMedia::findOrFail($id);
    }

    public function test_a_student_sees_only_the_images_of_their_own_attempt(): void
    {
        $onQuestion = $this->upload();
        $onOption = $this->upload();
        $elsewhere = $this->upload();
        $options = $this->payload()['options'];
        $options[1]['image_id'] = $onOption->id;
        $question = $this->published(['question_image_id' => $onQuestion->id, 'options' => $options]);
        $this->published(['question_image_id' => $elsewhere->id]);
        $exam = MockExam::factory()->create();
        MockExamQuestion::factory()->for($exam)->create(['question_id' => $question->id]);
        $student = $this->userWith(RoleName::Student);
        $attempts = app(AttemptService::class);
        $attempt = $attempts->start($student, $exam);

        // A newer image on the question is not part of this attempt.
        $newer = $this->upload();
        $this->service()->update($question, $this->author, $this->payload(['question_image_id' => $newer->id]));
        $this->service()->submitForReview($question);
        $this->service()->publish($question, $this->reviewer);
        $url = fn (QuestionMedia $media): string => "/student/attempts/{$attempt->id}/images/{$media->id}";

        $this->actingAs($student);
        $this->get($url($onQuestion))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get($url($onOption))->assertOk();
        $this->get($url($elsewhere))->assertNotFound();
        $this->get($url($newer))->assertNotFound();
        $this->get("/admin/question-media/{$onQuestion->id}")->assertForbidden();
        $this->actingAs($this->userWith(RoleName::Student))->get($url($onQuestion))->assertForbidden();

        $review = (new AttemptReviewResource($attempts->submit($attempt, [])))->resolve();
        $this->assertStringEndsWith($url($onQuestion), $review['answers'][0]['question_image_url']);
        $this->assertStringNotContainsString($onQuestion->path, json_encode($review));

        auth()->logout();
        $this->get($url($onQuestion))->assertRedirect(route('login'));
    }

    public function test_the_database_still_allows_only_one_open_version(): void
    {
        $question = $this->service()->create($this->author, $this->payload());

        $this->expectException(QueryException::class);

        DB::table('question_versions')->insert([
            'question_id' => $question->id, 'version_number' => 2, 'subject_id' => $this->subject->id,
            'status' => 'draft', 'created_by' => $this->author->id,
        ]);
    }

    public function test_the_editor_warns_about_unsaved_input_after_a_refused_save(): void
    {
        $this->actingAs($this->author);
        $create = route('admin.questions.create');

        $this->get($create)->assertSee('x-on:submit="submitting = true"', false);
        $this->from($create)->followingRedirects()->post('/admin/questions', $this->payload(['level_ids' => [], 'question_text_en' => 'Kept after the error']))
            ->assertSee('Kept after the error')->assertSee(', true)"', false);
    }
}
