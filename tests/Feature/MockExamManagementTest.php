<?php

namespace Tests\Feature;

use App\Enums\ActiveStatus;
use App\Enums\ContentStatus;
use App\Enums\Difficulty;
use App\Enums\RoleName;
use App\Models\Chapter;
use App\Models\ExamLevel;
use App\Models\MockExam;
use App\Models\MockExamQuestion;
use App\Models\Question;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\User;
use App\Services\Examination\AttemptService;
use App\Services\Examination\MockExamService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MockExamManagementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    private User $admin;

    private ExamLevel $level;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = $this->userWith(RoleName::Admin);
        $this->level = ExamLevel::factory()->create();
    }

    private function userWith(RoleName $role): User
    {
        return User::factory()->create()->assignRole($role->value);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'exam_level_id' => $this->level->id,
            'title' => 'Model Set',
            'instructions_en' => 'Answer every question.',
            'duration_minutes' => 45,
            'question_count' => 50,
            'total_marks' => 100,
            'pass_marks' => 45,
            'negative_marking_enabled' => '1',
            'negative_marking_percent' => 20,
        ];
    }

    private function draft(array $attributes = []): MockExam
    {
        return MockExam::factory()->create($attributes + ['exam_level_id' => $this->level->id, 'status' => ContentStatus::Draft]);
    }

    public function test_an_admin_creates_a_draft_with_its_settings(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/mock-exams', $this->payload(['status' => 'published']));

        $exam = MockExam::sole();
        $response->assertRedirect("/admin/mock-exams/{$exam->id}");
        $this->assertSame(ContentStatus::Draft, $exam->status);
        $this->assertSame('model-set', $exam->slug);
        $this->assertSame($this->admin->id, $exam->created_by);
        $this->assertSame(50, $exam->question_count);
        $this->assertSame('20.00', $exam->negative_marking_percent);
        $this->assertSame('Answer every question.', $exam->instructions_en);
    }

    public function test_titles_repeated_in_a_level_get_distinct_slugs(): void
    {
        $this->actingAs($this->admin)->post('/admin/mock-exams', $this->payload());
        $this->actingAs($this->admin)->post('/admin/mock-exams', $this->payload());

        $this->assertSame(['model-set', 'model-set-2'], MockExam::orderBy('id')->pluck('slug')->all());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidSettings(): array
    {
        return [
            'no title' => [['title' => ''], 'title'],
            'unknown level' => [['exam_level_id' => 999999], 'exam_level_id'],
            'no duration' => [['duration_minutes' => 0], 'duration_minutes'],
            'no questions' => [['question_count' => 0], 'question_count'],
            'no marks' => [['total_marks' => 0], 'total_marks'],
            'pass above total' => [['pass_marks' => 101], 'pass_marks'],
            'deduction missing' => [['negative_marking_percent' => null], 'negative_marking_percent'],
            'deduction above all the marks' => [['negative_marking_percent' => 101], 'negative_marking_percent'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidSettings')]
    public function test_invalid_settings_are_refused(array $overrides, string $field): void
    {
        $this->actingAs($this->admin)->post('/admin/mock-exams', $this->payload($overrides))->assertSessionHasErrors($field);

        $this->assertDatabaseCount('mock_exams', 0);
    }

    public function test_a_deduction_is_dropped_when_negative_marking_is_off(): void
    {
        $payload = $this->payload();
        unset($payload['negative_marking_enabled']);

        $this->actingAs($this->admin)->post('/admin/mock-exams', $payload);

        $exam = MockExam::sole();
        $this->assertFalse($exam->negative_marking_enabled);
        $this->assertNull($exam->negative_marking_percent);
    }

    public function test_a_draft_is_edited_and_a_stale_save_is_refused(): void
    {
        $exam = $this->draft();
        $url = "/admin/mock-exams/{$exam->id}";

        $this->actingAs($this->admin)->put($url, $this->payload(['title' => 'First', 'revision' => 0]))->assertRedirect($url);
        $this->actingAs($this->admin)->from("{$url}/edit")->put($url, $this->payload(['title' => 'Second', 'revision' => 0]))
            ->assertRedirect("{$url}/edit")->assertSessionHas('conflict');

        $exam->refresh();
        $this->assertSame('First', $exam->title);
        $this->assertSame(1, $exam->revision);
    }

    public function test_a_published_exam_cannot_be_edited(): void
    {
        $exam = MockExam::factory()->create(['title' => 'Live']);
        $url = "/admin/mock-exams/{$exam->id}";

        $this->actingAs($this->admin)->get("{$url}/edit")->assertRedirect($url);
        $this->actingAs($this->admin)->put($url, $this->payload(['revision' => 0]))->assertSessionHasErrors('status');

        $this->assertSame('Live', $exam->fresh()->title);
    }

    public function test_the_level_cannot_change_while_the_exam_holds_questions(): void
    {
        $exam = $this->draft();
        MockExamQuestion::factory()->for($exam)->create();
        $other = ExamLevel::factory()->create();

        $this->actingAs($this->admin)->put("/admin/mock-exams/{$exam->id}", $this->payload(['exam_level_id' => $other->id, 'revision' => 0]))
            ->assertSessionHasErrors('exam_level_id');

        $this->assertSame($this->level->id, $exam->fresh()->exam_level_id);
    }

    public function test_archiving_and_restoring_returns_a_draft_and_keeps_the_questions(): void
    {
        $exam = MockExam::factory()->create(['title' => 'Old paper']);
        MockExamQuestion::factory()->for($exam)->create();
        $url = "/admin/mock-exams/{$exam->id}";

        $this->actingAs($this->admin)->post("{$url}/archive", ['revision' => 0])->assertRedirect($url);
        $this->assertSame(ContentStatus::Archived, $exam->fresh()->status);
        $this->actingAs($this->admin)->get('/admin/mock-exams')->assertDontSee('Old paper');
        $this->actingAs($this->admin)->get('/admin/mock-exams/archived')->assertSee('Old paper');

        $this->actingAs($this->admin)->post("{$url}/restore", ['revision' => 1]);

        $this->assertSame(ContentStatus::Draft, $exam->fresh()->status);
        $this->assertDatabaseCount('mock_exam_questions', 1);
    }

    public function test_the_list_filters_by_title_level_and_status(): void
    {
        $this->draft(['title' => 'Alpha paper']);
        MockExam::factory()->create(['title' => 'Beta paper']);
        $this->actingAs($this->admin);

        $this->get('/admin/mock-exams?q=Alpha')->assertSee('Alpha paper')->assertDontSee('Beta paper');
        $this->get('/admin/mock-exams?status=published')->assertSee('Beta paper')->assertDontSee('Alpha paper');
        $this->get("/admin/mock-exams?level={$this->level->id}")->assertSee('Alpha paper')->assertDontSee('Beta paper');
    }

    public function test_the_overview_and_forms_show_the_exam_as_plain_text(): void
    {
        $exam = $this->draft(['title' => '<script>x</script>', 'instructions_en' => 'Read carefully.']);
        MockExamQuestion::factory()->for($exam)->create();
        $this->actingAs($this->admin);

        $this->get("/admin/mock-exams/{$exam->id}")->assertOk()->assertSee('Read carefully.')
            ->assertSee('<script>x</script>')->assertDontSee('<script>x</script>', false);
        $this->get('/admin/mock-exams/create')->assertOk();
        $this->get("/admin/mock-exams/{$exam->id}/edit")->assertOk();
    }

    /**
     * A published question whose live version is set for the given level.
     */
    private function question(?ExamLevel $level = null, int $marks = 2): Question
    {
        $question = Question::factory()->create();
        $this->publishVersion($question, 1, $level ?? $this->level, $marks);

        return $question;
    }

    /**
     * Levels are set while the version is a draft: a published one cannot change.
     */
    private function publishVersion(Question $question, int $number, ExamLevel $level, int $marks = 2): QuestionVersion
    {
        $version = QuestionVersion::factory()->for($question)->create(['version_number' => $number, 'marks' => $marks]);
        $version->levels()->attach($level->id);
        $version->forceFill(['status' => ContentStatus::Published, 'published_at' => now()])->save();
        $question->forceFill(['published_version_id' => $version->id])->save();

        return $version;
    }

    /**
     * A draft holding the given number of questions.
     *
     * @return array{MockExam, list<int>} the exam and its entry ids in order
     */
    private function draftWithQuestions(int $count): array
    {
        $exam = $this->draft(['negative_marking_percent' => 20]);
        $ids = array_map(fn (): int => $this->question()->id, range(1, $count));
        app(MockExamService::class)->addQuestions($exam, $ids, 0);

        return [$exam->fresh(), $this->entryIds($exam)];
    }

    /**
     * @return list<int>
     */
    private function entryIds(MockExam $exam): array
    {
        return $exam->examQuestions()->orderBy('display_order')->pluck('id')->all();
    }

    public function test_questions_are_added_with_their_live_version_marks_and_deduction(): void
    {
        $exam = $this->draft(['negative_marking_percent' => 25]);
        $first = $this->question();
        $second = $this->question(marks: 4);

        $this->actingAs($this->admin)->post("/admin/mock-exams/{$exam->id}/questions", ['revision' => 0, 'question_ids' => [$second->id, $first->id]])
            ->assertRedirect("/admin/mock-exams/{$exam->id}");

        $entries = $exam->examQuestions()->orderBy('display_order')->get();
        $this->assertSame([$second->id, $first->id], $entries->pluck('question_id')->all());
        $this->assertSame([$second->published_version_id, $first->published_version_id], $entries->pluck('question_version_id')->all());
        $this->assertSame(['4.00', '2.00'], $entries->pluck('marks')->all());
        $this->assertSame(['1.00', '0.50'], $entries->pluck('negative_marks')->all());
        $this->assertSame(1, $exam->fresh()->revision);
    }

    public function test_only_eligible_questions_are_listed_and_accepted(): void
    {
        [$exam] = $this->draftWithQuestions(1);
        $eligible = $this->question();
        $otherLevel = $this->question(ExamLevel::factory()->create());
        $archived = $this->question();
        $archived->forceFill(['archived_at' => now()])->save();
        $unpublished = Question::factory()->create();
        $held = $exam->examQuestions()->value('question_id');
        $url = "/admin/mock-exams/{$exam->id}/questions";
        $this->actingAs($this->admin);

        $this->assertSame([$eligible->id], $this->get("{$url}/add")->assertOk()->viewData('questions')->modelKeys());

        foreach ([$otherLevel->id, $archived->id, $unpublished->id, $held] as $id) {
            $this->post($url, ['revision' => 1, 'question_ids' => [$eligible->id, $id]])->assertSessionHasErrors('question_ids');
        }

        $this->assertDatabaseCount('mock_exam_questions', 1);
    }

    public function test_questions_are_moved_and_removed_and_the_order_stays_unbroken(): void
    {
        [$exam, [$a, $b, $c]] = $this->draftWithQuestions(3);
        $url = "/admin/mock-exams/{$exam->id}/questions";
        $this->actingAs($this->admin);

        $this->post("{$url}/{$c}/move", ['revision' => 1, 'direction' => 'up']);
        $this->assertSame([$a, $c, $b], $this->entryIds($exam));

        $this->post("{$url}/{$a}/move", ['revision' => 2, 'direction' => 'up']);
        $this->assertSame(2, $exam->fresh()->revision);

        $this->delete("{$url}/{$c}", ['revision' => 2]);
        $this->assertSame([$a, $b], $this->entryIds($exam));
        $this->assertSame([1, 2], $exam->examQuestions()->orderBy('display_order')->pluck('display_order')->all());
    }

    public function test_typed_positions_and_marks_are_saved_together(): void
    {
        [$exam, [$a, $b, $c]] = $this->draftWithQuestions(3);
        $url = "/admin/mock-exams/{$exam->id}/questions";
        $this->actingAs($this->admin);

        $this->put($url, ['revision' => 1, 'positions' => [$a => 1, $b => 2, $c => 1], 'marks' => [$a => 2, $b => 5, $c => 2]]);

        $this->assertSame([$c, $a, $b], $this->entryIds($exam));
        $this->assertSame('5.00', MockExamQuestion::find($b)->marks);
        $this->assertSame('1.00', MockExamQuestion::find($b)->negative_marks);

        $this->put($url, ['revision' => 2, 'positions' => [$c => 3], 'marks' => [$c => 2]]);
        $this->assertSame([$a, $b, $c], $this->entryIds($exam));

        $this->put($url, ['revision' => 3, 'positions' => [$a => 1], 'marks' => [$a => 0]])->assertSessionHasErrors('marks.'.$a);
        $this->assertSame('2.00', MockExamQuestion::find($a)->marks);
    }

    public function test_changing_the_deduction_recalculates_the_entries(): void
    {
        [$exam, [$a]] = $this->draftWithQuestions(1);
        $url = "/admin/mock-exams/{$exam->id}";
        $this->actingAs($this->admin);

        $this->put($url, $this->payload(['negative_marking_percent' => 50, 'revision' => 1]));
        $this->assertSame('1.00', MockExamQuestion::find($a)->negative_marks);

        $payload = $this->payload(['revision' => 2]);
        unset($payload['negative_marking_enabled']);
        $this->put($url, $payload);
        $this->assertSame('0.00', MockExamQuestion::find($a)->negative_marks);
    }

    public function test_a_newer_version_is_used_only_when_asked_for(): void
    {
        [$exam, [$a]] = $this->draftWithQuestions(1);
        $entry = MockExamQuestion::find($a);
        $old = $entry->question_version_id;
        $new = $this->publishVersion($entry->question, 2, $this->level);
        $this->actingAs($this->admin);

        $this->get("/admin/mock-exams/{$exam->id}")->assertSee('Newer version available');
        $this->assertSame($old, $entry->fresh()->question_version_id);

        $this->post("/admin/mock-exams/{$exam->id}/questions/{$a}/version", ['revision' => 1]);
        $this->assertSame($new->id, $entry->fresh()->question_version_id);
        $this->get("/admin/mock-exams/{$exam->id}")->assertDontSee('Newer version available');
    }

    public function test_a_stale_revision_changes_no_questions(): void
    {
        [$exam, [$a, $b]] = $this->draftWithQuestions(2);

        $this->actingAs($this->admin)->delete("/admin/mock-exams/{$exam->id}/questions/{$a}", ['revision' => 0])->assertSessionHas('conflict');

        $this->assertSame([$a, $b], $this->entryIds($exam));
    }

    public function test_the_questions_of_a_published_exam_cannot_be_changed(): void
    {
        [$exam, [$a, $b]] = $this->draftWithQuestions(2);
        $exam->forceFill(['status' => ContentStatus::Published])->save();
        $url = "/admin/mock-exams/{$exam->id}/questions";
        $this->actingAs($this->admin);

        $this->get("{$url}/add")->assertRedirect("/admin/mock-exams/{$exam->id}");
        $this->post($url, ['revision' => 1, 'question_ids' => [$this->question()->id]])->assertSessionHasErrors('status');
        $this->put($url, ['revision' => 1, 'positions' => [$b => 1], 'marks' => [$b => 9]])->assertSessionHasErrors('status');
        $this->post("{$url}/{$b}/move", ['revision' => 1, 'direction' => 'up'])->assertSessionHasErrors('status');
        $this->post("{$url}/{$b}/version", ['revision' => 1])->assertSessionHasErrors('status');
        $this->delete("{$url}/{$a}", ['revision' => 1])->assertSessionHasErrors('status');

        $this->assertSame([$a, $b], $this->entryIds($exam));
        $this->assertSame('2.00', MockExamQuestion::find($b)->marks);
    }

    public function test_an_entry_of_another_exam_is_not_reachable(): void
    {
        [, [$a]] = $this->draftWithQuestions(1);
        $other = $this->draft();

        $this->actingAs($this->admin)->delete("/admin/mock-exams/{$other->id}/questions/{$a}", ['revision' => 0])->assertNotFound();

        $this->assertDatabaseCount('mock_exam_questions', 1);
    }

    /**
     * A question filed under the subject for this level.
     */
    private function filed(Subject $subject, Difficulty $difficulty = Difficulty::Medium, ?Chapter $chapter = null): Question
    {
        $question = Question::factory()->create();
        $version = QuestionVersion::factory()->for($question)->create([
            'subject_id' => $subject->id, 'chapter_id' => $chapter?->id, 'difficulty' => $difficulty,
        ]);
        $version->levels()->attach($this->level->id);
        $version->forceFill(['status' => ContentStatus::Published, 'published_at' => now()])->save();
        $question->forceFill(['published_version_id' => $version->id])->save();

        return $question;
    }

    /**
     * @param  list<array<string, mixed>>  $rules
     */
    private function randomFill(MockExam $exam, array $rules, int $revision = 0): TestResponse
    {
        return $this->actingAs($this->admin)->post("/admin/mock-exams/{$exam->id}/auto-fill", ['revision' => $revision, 'rules' => $rules]);
    }

    /**
     * @return list<int> question ids in exam order
     */
    private function questionIds(MockExam $exam): array
    {
        return $exam->examQuestions()->orderBy('display_order')->pluck('question_id')->all();
    }

    public function test_random_fill_follows_subject_and_difficulty_rules_in_rule_order(): void
    {
        $exam = $this->draft();
        [$first, $second] = Subject::factory()->count(2)->create();
        $hard = collect(range(1, 3))->map(fn () => $this->filed($first, Difficulty::Hard)->id);
        $this->filed($first, Difficulty::Easy);
        $others = collect(range(1, 2))->map(fn () => $this->filed($second)->id);

        $this->randomFill($exam, [
            ['subject_id' => $second->id, 'count' => 2],
            ['subject_id' => $first->id, 'difficulty' => 'hard', 'count' => 3],
        ])->assertRedirect("/admin/mock-exams/{$exam->id}");

        $added = $this->questionIds($exam);
        $this->assertEqualsCanonicalizing($others->all(), array_slice($added, 0, 2));
        $this->assertEqualsCanonicalizing($hard->all(), array_slice($added, 2));
    }

    public function test_overlapping_rules_share_the_questions_between_them(): void
    {
        $exam = $this->draft();
        $subject = Subject::factory()->create();
        $chapter = Chapter::factory()->create(['subject_id' => $subject->id]);
        $inChapter = collect(range(1, 2))->map(fn () => $this->filed($subject, chapter: $chapter)->id);
        collect(range(1, 2))->each(fn () => $this->filed($subject));

        // The broad rule comes first and must leave the chapter's questions to the narrow one.
        $this->randomFill($exam, [
            ['subject_id' => $subject->id, 'count' => 2],
            ['chapter_id' => $chapter->id, 'count' => 2],
        ])->assertSessionHasNoErrors();

        $added = $this->questionIds($exam);
        $this->assertCount(4, array_unique($added));
        $this->assertEqualsCanonicalizing($inChapter->all(), array_slice($added, 2));
    }

    public function test_a_shortfall_adds_nothing_and_says_which_rule(): void
    {
        $exam = $this->draft();
        [$first, $second] = Subject::factory()->count(2)->create();
        $this->filed($first);
        $this->filed($second);

        $this->randomFill($exam, [
            ['subject_id' => $first->id, 'count' => 1],
            ['subject_id' => $second->id, 'count' => 3],
        ])->assertSessionHasErrors(['rules.1' => 'Rule 2 asks for 3 but only 1 can be filled.']);

        $this->randomFill($exam, [['count' => 2], ['subject_id' => $first->id, 'count' => 1]])
            ->assertSessionHasErrors(['rules.1' => 'Rule 2 asks for 1 but only 0 can be filled (1 match, the others are needed by other rules).']);

        $this->assertDatabaseCount('mock_exam_questions', 0);
        $this->assertSame(0, $exam->fresh()->revision);
    }

    public function test_random_fill_takes_only_eligible_questions_not_already_held(): void
    {
        [$exam] = $this->draftWithQuestions(1);
        $held = $this->questionIds($exam);
        $eligible = $this->question();
        $this->question(ExamLevel::factory()->create());
        $this->question()->forceFill(['archived_at' => now()])->save();

        $this->randomFill($exam, [['count' => 2]], 1)->assertSessionHasErrors('rules.0');
        $this->randomFill($exam, [['count' => 1]], 1)->assertSessionHasNoErrors();

        $this->assertSame([...$held, $eligible->id], $this->questionIds($exam));
    }

    public function test_random_fill_is_refused_for_a_stale_page_a_published_exam_and_bad_rules(): void
    {
        $exam = $this->draft();
        $this->question();

        $this->randomFill($exam, [['count' => 1]], 5)->assertSessionHas('conflict');
        $this->randomFill($exam, [['count' => 0]])->assertSessionHasErrors('rules.0.count');
        $this->randomFill($exam, [['count' => 300], ['count' => 300]])->assertSessionHasErrors('rules');
        $this->randomFill($exam, [])->assertSessionHasErrors('rules');

        $exam->forceFill(['status' => ContentStatus::Published])->save();
        $this->randomFill($exam, [['count' => 1]])->assertSessionHasErrors('status');
        $this->get("/admin/mock-exams/{$exam->id}/auto-fill")->assertRedirect("/admin/mock-exams/{$exam->id}");

        $this->assertDatabaseCount('mock_exam_questions', 0);
    }

    public function test_the_random_fill_screen_counts_what_is_available(): void
    {
        $exam = $this->draft(['question_count' => 5]);
        $subject = Subject::factory()->create(['name' => 'History']);
        $subject->examLevels()->attach($this->level->id);
        $this->filed($subject, Difficulty::Easy);
        $this->filed($subject, Difficulty::Hard);

        $this->actingAs($this->admin)->get("/admin/mock-exams/{$exam->id}/auto-fill")->assertOk()
            ->assertViewHas('availability', [['subject' => 'History', 'total' => 2, 'counts' => [1, 0, 1]]])
            ->assertViewHas('remaining', 5);
    }

    /**
     * A draft that passes every publication check.
     *
     * @return array{MockExam, list<int>} the exam and its entry ids
     */
    private function publishableDraft(): array
    {
        $exam = $this->draft(['question_count' => 2, 'total_marks' => 4, 'negative_marking_percent' => 20]);
        $subject = Subject::factory()->create();
        $subject->examLevels()->attach($this->level->id);
        app(MockExamService::class)->addQuestions($exam, [$this->filed($subject)->id, $this->filed($subject)->id], 0);
        // The factory's versions carry one mark each.
        $exam->examQuestions()->get()->each->update(['marks' => 2, 'negative_marks' => 0.4]);

        return [$exam->fresh(), $this->entryIds($exam)];
    }

    private function publish(MockExam $exam): TestResponse
    {
        return $this->actingAs($this->admin)->post("/admin/mock-exams/{$exam->id}/publish", ['revision' => $exam->fresh()->revision]);
    }

    public function test_a_complete_draft_is_published_and_unpublished(): void
    {
        [$exam] = $this->publishableDraft();

        $this->publish($exam)->assertSessionHasNoErrors();

        $exam->refresh();
        $this->assertSame(ContentStatus::Published, $exam->status);
        $this->assertSame($this->admin->id, $exam->published_by);
        $this->assertNotNull($exam->published_at);

        $this->post("/admin/mock-exams/{$exam->id}/unpublish", ['revision' => $exam->revision])->assertSessionHasNoErrors();

        $exam->refresh();
        $this->assertSame(ContentStatus::Draft, $exam->status);
        $this->assertNull($exam->published_at);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function publicationFaults(): array
    {
        return [
            'too few questions' => ['count', 'The exam is set for 3 questions but holds 2.'],
            'marks do not add up' => ['total', 'The questions add up to 4 marks but the total is 5.'],
            'archived question' => ['archived', 'Archived question: question 2.'],
            'question of another level' => ['level', 'Not set for this level: questions 1, 2.'],
            'inactive subject' => ['subject', 'Filed under an inactive subject, chapter or topic: questions 1, 2.'],
            'inactive level' => ['inactive', 'The level or its examination is inactive.'],
            'wrong deduction' => ['deduction', 'Negative marks do not match the deduction: question 1.'],
        ];
    }

    #[DataProvider('publicationFaults')]
    public function test_an_invalid_draft_cannot_be_published(string $fault, string $message): void
    {
        [$exam, [$a, $b]] = $this->publishableDraft();

        match ($fault) {
            'count' => $exam->update(['question_count' => 3]),
            'total' => $exam->update(['total_marks' => 5]),
            'archived' => MockExamQuestion::find($b)->question->forceFill(['archived_at' => now()])->save(),
            'level' => $exam->update(['exam_level_id' => tap(ExamLevel::factory()->create(), fn (ExamLevel $level) => Subject::sole()->examLevels()->attach($level->id))->id]),
            'subject' => Subject::sole()->update(['status' => ActiveStatus::Inactive]),
            'inactive' => $this->level->update(['status' => ActiveStatus::Inactive]),
            'deduction' => MockExamQuestion::find($a)->update(['negative_marks' => 1]),
        };

        $this->publish($exam)->assertSessionHasErrors('publish');

        $this->assertContains($message, session('errors')->get('publish'));
        $this->assertSame(ContentStatus::Draft, $exam->fresh()->status);
        $this->get("/admin/mock-exams/{$exam->id}")->assertSee($message);
    }

    public function test_an_attempted_exam_stays_locked_through_archive_and_restore(): void
    {
        [$exam, [$a]] = $this->publishableDraft();
        $this->publish($exam);
        app(AttemptService::class)->start($this->userWith(RoleName::Student), $exam->fresh());
        $url = "/admin/mock-exams/{$exam->id}";
        $revision = fn (): array => ['revision' => $exam->fresh()->revision];

        $this->actingAs($this->admin)->post("{$url}/unpublish", $revision())->assertSessionHasErrors('status');
        $this->assertSame(ContentStatus::Published, $exam->fresh()->status);

        $this->post("{$url}/archive", $revision());
        $this->post("{$url}/restore", $revision());
        $this->assertSame(ContentStatus::Draft, $exam->fresh()->status);

        $this->delete("{$url}/questions/{$a}", $revision())->assertSessionHasErrors('status');
        $this->put($url, $this->payload($revision()))->assertSessionHasErrors('status');
        $this->get("{$url}/edit")->assertRedirect($url);
        $this->get("{$url}/questions/add")->assertRedirect($url);
        $this->get("{$url}/auto-fill")->assertRedirect($url);
        $this->assertDatabaseCount('mock_exam_questions', 2);

        $this->publish($exam)->assertSessionHasNoErrors();
        $this->assertSame(ContentStatus::Published, $exam->fresh()->status);
    }

    public function test_an_attempt_cannot_start_on_an_exam_that_was_just_unpublished(): void
    {
        [$exam] = $this->publishableDraft();
        $this->publish($exam);
        $stale = $exam->fresh();
        app(MockExamService::class)->unpublish($stale, $stale->revision);

        $this->expectException(ValidationException::class);

        app(AttemptService::class)->start($this->userWith(RoleName::Student), $stale);
    }

    public function test_the_preview_marks_answers_only_when_asked(): void
    {
        [$exam] = $this->publishableDraft();
        $entry = $exam->examQuestions()->orderBy('display_order')->first();
        $url = "/admin/mock-exams/{$exam->id}/preview";
        $this->actingAs($this->admin);

        $this->get($url)->assertOk()->assertSee($entry->version->question_text_en)->assertDontSee('Correct answer');
        $this->assertDatabaseCount('exam_attempts', 0);
    }

    public function test_a_copy_keeps_settings_versions_order_and_marks_and_leaves_the_original(): void
    {
        [$exam] = $this->publishableDraft();
        $this->publish($exam);
        $entry = $exam->examQuestions()->orderBy('display_order')->first();
        $this->publishVersion($entry->question, 2, $this->level);
        $snapshot = fn (MockExam $of): array => $of->examQuestions()->orderBy('display_order')
            ->get(['question_id', 'question_version_id', 'display_order', 'marks', 'negative_marks'])->toArray();

        $response = $this->actingAs($this->admin)->post("/admin/mock-exams/{$exam->id}/duplicate");

        $copy = MockExam::latest('id')->first();
        $response->assertRedirect("/admin/mock-exams/{$copy->id}");
        $this->assertSame("{$exam->title} (copy)", $copy->title);
        $this->assertNotSame($exam->slug, $copy->slug);
        $this->assertSame(ContentStatus::Draft, $copy->status);
        $this->assertNull($copy->published_at);
        $this->assertSame($exam->question_count, $copy->question_count);
        $this->assertSame($exam->negative_marking_percent, $copy->negative_marking_percent);
        $this->assertSame($snapshot($exam), $snapshot($copy));
        $this->assertSame(ContentStatus::Published, $exam->fresh()->status);
    }

    public function test_a_copy_leaves_out_archived_questions(): void
    {
        [$exam, [$a, $b]] = $this->draftWithQuestions(2);
        MockExamQuestion::find($a)->question->forceFill(['archived_at' => now()])->save();

        $this->actingAs($this->admin)->post("/admin/mock-exams/{$exam->id}/duplicate")
            ->assertSessionHas('status', 'Copy created as a draft. 1 archived question was left out.');

        $copied = MockExam::latest('id')->first()->examQuestions()->get();
        $this->assertSame([MockExamQuestion::find($b)->question_id], $copied->pluck('question_id')->all());
        $this->assertSame([1], $copied->pluck('display_order')->all());
    }

    public function test_only_changed_rows_need_to_be_sent_when_arranging(): void
    {
        [$exam, [$a, $b]] = $this->draftWithQuestions(2);
        $url = "/admin/mock-exams/{$exam->id}/questions";
        $this->actingAs($this->admin);

        $this->put($url, ['revision' => 1, 'marks' => [$b => 7]])->assertSessionHasNoErrors();
        $this->assertSame('7.00', MockExamQuestion::find($b)->marks);
        $this->assertSame('2.00', MockExamQuestion::find($a)->marks);
        $this->assertSame([$a, $b], $this->entryIds($exam));

        $this->put($url, ['revision' => 2, 'positions' => [$b => 1]])->assertSessionHasNoErrors();
        $this->assertSame([$b, $a], $this->entryIds($exam));
    }

    public function test_a_question_whose_subject_left_the_level_blocks_publication(): void
    {
        [$exam] = $this->publishableDraft();
        Subject::sole()->examLevels()->attach(ExamLevel::factory()->create()->id);
        Subject::sole()->examLevels()->detach($this->level->id);

        $this->publish($exam)->assertSessionHasErrors('publish');

        $this->assertContains('Subject is no longer part of this level: questions 1, 2.', session('errors')->get('publish'));
    }

    /**
     * @return array<string, array{RoleName}>
     */
    public static function rolesWithoutAccess(): array
    {
        return [
            'content manager' => [RoleName::ContentManager],
            'question manager' => [RoleName::QuestionManager],
            'reviewer' => [RoleName::Reviewer],
            'student' => [RoleName::Student],
        ];
    }

    #[DataProvider('rolesWithoutAccess')]
    public function test_other_roles_cannot_reach_or_change_mock_exams(RoleName $role): void
    {
        $exam = $this->draft(['title' => 'Untouched']);
        $url = "/admin/mock-exams/{$exam->id}";
        $this->actingAs($this->userWith($role));

        foreach (['/admin/mock-exams', '/admin/mock-exams/archived', '/admin/mock-exams/create', $url, "{$url}/edit"] as $page) {
            $this->get($page)->assertForbidden();
        }

        $this->post('/admin/mock-exams', $this->payload())->assertForbidden();
        $this->put($url, $this->payload(['revision' => 0]))->assertForbidden();
        $this->post("{$url}/archive", ['revision' => 0])->assertForbidden();
        $this->post("{$url}/restore", ['revision' => 0])->assertForbidden();
        $this->get("{$url}/questions/add")->assertForbidden();
        $this->post("{$url}/questions", ['revision' => 0])->assertForbidden();
        $this->put("{$url}/questions", ['revision' => 0])->assertForbidden();
        $this->post("{$url}/questions/1/move", ['revision' => 0])->assertForbidden();
        $this->post("{$url}/questions/1/version", ['revision' => 0])->assertForbidden();
        $this->delete("{$url}/questions/1", ['revision' => 0])->assertForbidden();
        $this->get("{$url}/auto-fill")->assertForbidden();
        $this->post("{$url}/auto-fill", ['revision' => 0])->assertForbidden();
        $this->get("{$url}/preview")->assertForbidden();
        $this->post("{$url}/duplicate")->assertForbidden();
        $this->post("{$url}/publish", ['revision' => 0])->assertForbidden();
        $this->post("{$url}/unpublish", ['revision' => 0])->assertForbidden();

        $this->assertDatabaseCount('mock_exams', 1);
        $this->assertSame('Untouched', $exam->fresh()->title);
    }
}
