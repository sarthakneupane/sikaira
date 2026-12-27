<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\Difficulty;
use App\Enums\QuestionAction;
use App\Enums\QuestionState;
use App\Enums\RoleName;
use App\Models\Chapter;
use App\Models\ExamLevel;
use App\Models\MockExam;
use App\Models\MockExamQuestion;
use App\Models\Question;
use App\Models\QuestionHistory;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Services\Examination\QuestionService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevelopmentUserSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class SeedDatasetTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES = [
        'users', 'examinations', 'exam_levels', 'subjects', 'exam_level_subject', 'chapters', 'topics',
        'questions', 'question_versions', 'question_options', 'question_version_levels', 'question_tags',
        'question_tag', 'question_histories', 'mock_exams', 'mock_exam_questions',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config(['sikaira.admin' => ['name' => null, 'email' => null, 'password' => null]]);
    }

    private function seedLocalMachine(): void
    {
        $this->app['env'] = 'local';
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return array_combine(self::TABLES, array_map(fn (string $table): int => DB::table($table)->count(), self::TABLES));
    }

    /**
     * The question whose English wording this is, in any version.
     */
    private function questionSaying(string $english): Question
    {
        return QuestionVersion::where('question_text_en', $english)->firstOrFail()->question;
    }

    private function workflowQuestion(string $scenario): Question
    {
        return $this->questionSaying((require database_path('seeders/data/questions_workflow.php'))[$scenario][2][1]);
    }

    public function test_a_local_machine_gets_the_syllabus_hierarchy(): void
    {
        $this->seedLocalMachine();

        $levels = ExamLevel::whereRelation('examination', 'code', 'NASU-NT')->orderBy('display_order')->get();

        $this->assertSame(['STAGE-1', 'STAGE-2', 'FINAL'], $levels->pluck('code')->all());
        $this->assertSame(['NASU-GK', 'NASU-GMAT'], $levels[0]->subjects->pluck('code')->all());
        $this->assertSame(['NASU-P2', 'NASU-P3-GA'], $levels[1]->subjects->pluck('code')->all());
        $this->assertSame(['NASU-CST', 'NASU-INT'], $levels[2]->subjects->pluck('code')->all());
        $this->assertEquals(
            ['NASU-GK' => 11, 'NASU-GMAT' => 3, 'NASU-P2' => 3, 'NASU-P3-GA' => 3, 'NASU-CST' => 0, 'NASU-INT' => 0],
            Subject::withCount('chapters')->get()->pluck('chapters_count', 'code')->all(),
        );
        $this->assertSame(0, Chapter::where('subject_id', Subject::where('code', 'NASU-GK')->value('id'))->doesntHave('topics')->count());
    }

    public function test_running_the_seeders_again_changes_nothing(): void
    {
        $this->seedLocalMachine();
        $before = $this->counts();
        $revisions = Question::sum('revision');

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, $this->counts());
        $this->assertEquals($revisions, Question::sum('revision'));
    }

    public function test_a_revised_question_is_not_seeded_again(): void
    {
        $this->seedLocalMachine();
        $question = $this->questionSaying('Which planet is closest to the Sun?');
        $version = $question->publishedVersion;
        app(QuestionService::class)->update($question, User::where('email', 'questions@example.com')->sole(), [
            'question_type' => $question->question_type->value,
            'question_text_ne' => $version->question_text_ne,
            'question_text_en' => 'Which planet orbits nearest the Sun?',
            'subject_id' => $version->subject_id,
            'level_ids' => $version->levels->modelKeys(),
            'difficulty' => $version->difficulty->value,
            'marks' => 2,
            'negative_marks' => 0.4,
            'revision' => $question->revision,
        ]);
        $before = Question::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, Question::count());
    }

    public function test_the_bank_holds_one_hundred_published_bilingual_questions_at_the_intended_difficulty(): void
    {
        $this->seedLocalMachine();

        $bank = Question::with(['publishedVersion.options', 'publishedVersion.levels', 'publishedVersion.subject', 'publishedVersion.topic', 'tags'])
            ->whereDoesntHave('tags', fn ($tags) => $tags->where('slug', 'workflow-demo'))->get();

        $this->assertCount(100, $bank);

        foreach ($bank as $question) {
            $version = $question->publishedVersion;
            $label = $version->question_text_en;

            $this->assertSame(QuestionState::Published, $question->state(), $label);
            $this->assertNotEmpty($version->question_text_ne, $label);
            $this->assertNotEmpty($version->explanation_ne, $label);
            $this->assertNotEmpty($version->explanation_en, $label);
            $this->assertCount(4, $version->options, $label);
            $this->assertCount(1, $version->options->where('is_correct', true), $label);
            $this->assertCount(4, $version->options->pluck('option_text_en')->unique(), $label);
            $this->assertCount(4, $version->options->filter(fn ($option): bool => filled($option->option_text_ne)), $label);
            $this->assertSame(['STAGE-1'], $version->levels->pluck('code')->all(), $label);
            $this->assertNotNull($version->topic, $label);
            $this->assertEquals(2, $version->marks, $label);
            $this->assertEquals(0.4, $version->negative_marks, $label);
            $this->assertNotEmpty($question->tags->all(), $label);
        }

        $versions = $bank->pluck('publishedVersion');

        $stageOne = Topic::whereHas('chapter.subject', fn ($subject) => $subject->whereIn('code', ['NASU-GK', 'NASU-GMAT']))->pluck('id');
        $this->assertEmpty($stageOne->diff($versions->pluck('topic_id'))->all(), 'Stage I topics without a question.');

        $this->assertEquals(['NASU-GK' => 60, 'NASU-GMAT' => 40], $versions->countBy(fn ($v): string => $v->subject->code)->all());
        $this->assertEquals(
            [Difficulty::Easy->value => 30, Difficulty::Medium->value => 50, Difficulty::Hard->value => 20],
            $versions->countBy(fn ($v): string => $v->difficulty->value)->all(),
        );
        $this->assertGreaterThan(15, $versions->filter(fn ($v): bool => $v->options->first()->is_correct)->count());
        $this->assertLessThan(40, $versions->filter(fn ($v): bool => $v->options->first()->is_correct)->count());
    }

    public function test_every_workflow_situation_is_demonstrated_with_its_history(): void
    {
        $this->seedLocalMachine();

        $states = [
            'draft_incomplete' => QuestionState::Draft,
            'draft_ready' => QuestionState::Draft,
            'in_review' => QuestionState::InReview,
            'sent_back' => QuestionState::Draft,
            'rejected' => QuestionState::Rejected,
            'published_with_draft' => QuestionState::PublishedWithDraft,
            'archived' => QuestionState::Published,
            'restored' => QuestionState::Published,
        ];

        foreach ($states as $scenario => $state) {
            $this->assertSame($state, $this->workflowQuestion($scenario)->state(), $scenario);
        }

        $this->assertCount(1, $this->workflowQuestion('draft_incomplete')->openVersion->options);
        $this->assertNotNull($this->workflowQuestion('archived')->archived_at);
        $this->assertNull($this->workflowQuestion('restored')->archived_at);

        $newer = $this->workflowQuestion('published_with_draft');
        $this->assertSame(1, $newer->publishedVersion->version_number);
        $this->assertSame(2, $newer->openVersion->version_number);
        $this->assertStringNotContainsString('Draft note', $newer->publishedVersion->explanation_en);

        $rejected = $this->workflowQuestion('rejected');
        $this->assertSame(ContentStatus::Rejected, $rejected->latestVersion->status);
        $this->assertNotEmpty(QuestionHistory::whereBelongsTo($rejected->latestVersion, 'version')->where('action', QuestionAction::Rejected)->value('comment'));

        $this->assertSame(
            [QuestionAction::DraftCreated, QuestionAction::Submitted, QuestionAction::SentBack],
            $this->workflowQuestion('sent_back')->history()->orderBy('id')->get()->pluck('action')->all(),
        );
        $this->assertSame(
            [QuestionAction::DraftCreated, QuestionAction::Submitted, QuestionAction::Published, QuestionAction::Archived, QuestionAction::Restored],
            $this->workflowQuestion('restored')->history()->orderBy('id')->get()->pluck('action')->all(),
        );
    }

    public function test_the_mock_exams_are_two_full_papers_of_distinct_published_versions(): void
    {
        $this->seedLocalMachine();

        $exams = MockExam::with(['examQuestions.version.subject', 'examQuestions.question'])->orderBy('slug')->get();

        $this->assertSame([ContentStatus::Published, ContentStatus::Draft], $exams->pluck('status')->all());

        foreach ($exams as $exam) {
            $this->assertCount(50, $exam->examQuestions);
            $this->assertEquals(100, $exam->examQuestions->sum('marks'));
            $this->assertEquals(['NASU-GK' => 30, 'NASU-GMAT' => 20], $exam->examQuestions->countBy(fn ($e): string => $e->version->subject->code)->all());

            foreach ($exam->examQuestions as $entry) {
                $this->assertSame($entry->question->published_version_id, $entry->question_version_id);
                $this->assertSame(ContentStatus::Published, $entry->version->status);
                $this->assertNull($entry->question->archived_at);
            }
        }

        $this->assertSame(100, MockExamQuestion::distinct()->count('question_id'));
    }

    public function test_demo_accounts_get_one_role_each_and_only_their_role_permissions(): void
    {
        $this->seedLocalMachine();

        foreach (DevelopmentUserSeeder::ACCOUNTS as [$name, $email, $role, , $verified]) {
            $user = User::where('email', $email)->sole();

            $this->assertSame([$role->value], $user->getRoleNames()->all(), $email);
            $this->assertSame($verified, $user->hasVerifiedEmail(), $email);
            $this->assertStringEndsWith('@example.com', $email);
        }

        $this->assertSame(8, User::role(RoleName::Student->value)->count());
        $this->assertTrue(User::where('email', 'reviewer@example.com')->sole()->can('questions.publish'));
        $this->assertFalse(User::where('email', 'sita.student@example.com')->sole()->can('dashboard.view'));
    }

    public function test_an_existing_account_is_neither_changed_nor_promoted(): void
    {
        $this->app['env'] = 'local';
        $this->seed(RolesAndPermissionsSeeder::class);
        $existing = User::factory()->create(['email' => 'admin@example.com', 'name' => 'Somebody Else']);

        $this->seed(DevelopmentUserSeeder::class);

        $existing->refresh();
        $this->assertSame('Somebody Else', $existing->name);
        $this->assertSame([], $existing->getRoleNames()->all());
    }

    public function test_demo_data_is_refused_in_production(): void
    {
        $this->app['env'] = 'production';

        try {
            (new DevelopmentUserSeeder)->run();
            $this->fail('Demo accounts were created in production.');
        } catch (RuntimeException) {
            $this->assertSame(0, User::count());
        }
    }

    public function test_outside_a_local_machine_only_reference_data_is_seeded(): void
    {
        config(['sikaira.admin' => ['name' => 'Root', 'email' => 'root@example.com', 'password' => 'a-long-password']]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(6, Subject::count());
        $this->assertSame(1, User::count());
        $this->assertSame(0, Question::count());
        $this->assertSame(0, MockExam::count());
    }
}
