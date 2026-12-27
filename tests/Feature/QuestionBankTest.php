<?php

namespace Tests\Feature;

use App\Enums\QuestionState;
use App\Enums\RoleName;
use App\Models\Chapter;
use App\Models\ExamLevel;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Services\Examination\QuestionService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuestionBankTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function userWith(RoleName $role): User
    {
        return User::factory()->create()->assignRole($role->value);
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->userWith(RoleName::Admin));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(string $text, array $overrides = []): array
    {
        $subject = $overrides['subject_id'] ?? Subject::factory()->create()->id;
        $levels = ExamLevel::whereHas('subjects', fn ($query) => $query->whereKey($subject));

        if (! $levels->exists()) {
            ExamLevel::factory()->create()->subjects()->attach($subject);
        }

        return $overrides + [
            'subject_id' => $subject,
            'level_ids' => $levels->pluck('id')->all(),
            'question_type' => 'single_choice',
            'question_text_en' => $text,
            'explanation_en' => "Why {$text}",
            'difficulty' => 'medium',
            'marks' => 2,
            'negative_marks' => 0.4,
            'options' => [['option_text_en' => 'Right one', 'is_correct' => true], ['option_text_en' => 'Wrong one', 'is_correct' => false]],
        ];
    }

    /**
     * A question taken through the real workflow to the given state.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function question(string $text, QuestionState $state = QuestionState::Draft, array $overrides = [], ?User $author = null): Question
    {
        $service = app(QuestionService::class);
        $author ??= User::factory()->create();
        $data = $this->data($text, $overrides);
        $question = $service->create($author, $data);

        if ($state !== QuestionState::Draft) {
            $service->submitForReview($question);
        }

        if ($state === QuestionState::Rejected) {
            $service->reject($question, User::factory()->create(), 'Not suitable.');
        }

        if (in_array($state, [QuestionState::Published, QuestionState::PublishedWithDraft], true)) {
            $service->publish($question, User::factory()->create());
        }

        if ($state === QuestionState::PublishedWithDraft) {
            $service->update($question->fresh(), $author, ['question_text_en' => "{$text} revised"] + $data);
        }

        return $question->fresh();
    }

    private function oneOfEach(): void
    {
        $this->question('Alpha draft');
        $this->question('Bravo review', QuestionState::InReview);
        $this->question('Charlie published', QuestionState::Published);
        $this->question('Delta changed', QuestionState::PublishedWithDraft);
    }

    /**
     * @return list<string> texts of the newest version of each listed question
     */
    private function listed(string $url): array
    {
        return $this->get($url)->assertOk()->viewData('questions')->getCollection()
            ->map(fn (Question $question): string => $question->latestVersion->preview())
            ->sort()->values()->all();
    }

    public function test_all_questions_lists_every_state_and_names_it(): void
    {
        $this->oneOfEach();

        $this->asAdmin()->get('/admin/questions')
            ->assertOk()
            ->assertSee(['Alpha draft', 'Bravo review', 'Charlie published', 'Delta changed revised'])
            ->assertSee(['In review', 'Published with newer draft']);
    }

    public function test_state_is_derived_from_the_versions(): void
    {
        foreach (QuestionState::cases() as $state) {
            $question = $this->question($state->value, $state);

            $this->assertSame($state, $question->state());
            $this->assertSame([$question->id], Question::inState($state)->pluck('id')->all());
        }
    }

    public function test_the_published_list_shows_the_live_wording_not_the_newer_draft(): void
    {
        $this->oneOfEach();

        $this->asAdmin()->get('/admin/questions/published')
            ->assertOk()
            ->assertSee(['Charlie published', 'Delta changed', 'Published with newer draft'])
            ->assertDontSee(['Delta changed revised', 'Alpha draft', 'Bravo review']);
    }

    public function test_pending_reviews_includes_newer_versions_of_published_questions(): void
    {
        $this->oneOfEach();
        app(QuestionService::class)->submitForReview(Question::inState(QuestionState::PublishedWithDraft)->sole());

        $this->assertSame(['Bravo review', 'Delta changed revised'], $this->asAdmin()->listed('/admin/questions/reviews'));
    }

    #[DataProvider('statusFilters')]
    public function test_the_status_filter_selects_one_state(string $status, string $text): void
    {
        $this->oneOfEach();

        $this->assertSame([$text], $this->asAdmin()->listed("/admin/questions?status={$status}"));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function statusFilters(): array
    {
        return [
            'draft' => ['draft', 'Alpha draft'],
            'in review' => ['review', 'Bravo review'],
            'published' => ['published', 'Charlie published'],
            'newer draft' => ['published_newer', 'Delta changed revised'],
        ];
    }

    public function test_search_matches_nepali_and_english_text_literally(): void
    {
        $this->question('नेपालको संविधान कहिले जारी भयो?');
        $this->question('What is 50% of ten?');
        $this->question('What is 500 of ten?');
        $this->asAdmin();

        $this->assertSame(['नेपालको संविधान कहिले जारी भयो?'], $this->listed('/admin/questions?q='.urlencode('संविधान')));
        $this->assertSame(['What is 50% of ten?'], $this->listed('/admin/questions?q='.urlencode('50%')));
    }

    public function test_search_and_difficulty_look_at_the_version_the_list_shows(): void
    {
        $question = $this->question('Original wording', QuestionState::Published, ['difficulty' => 'easy']);
        app(QuestionService::class)->update($question, $question->creator, $this->data('Replacement', ['subject_id' => $question->publishedVersion->subject_id, 'difficulty' => 'hard']));
        $this->asAdmin();

        $this->assertSame([], $this->listed('/admin/questions?q=Original'));
        $this->assertCount(1, $this->listed('/admin/questions?difficulty=hard'));
        $this->assertCount(1, $this->listed('/admin/questions/published?q=Original&difficulty=easy'));
        $this->assertSame([], $this->listed('/admin/questions/published?difficulty=hard'));
    }

    #[DataProvider('academicFilters')]
    public function test_each_academic_filter_narrows_the_list(string $filter): void
    {
        $ids = [];

        foreach (['Wanted', 'Other'] as $text) {
            $level = ExamLevel::factory()->create();
            $topic = Topic::factory()->create();
            $level->subjects()->attach($topic->chapter->subject_id);
            $this->question($text, overrides: ['subject_id' => $topic->chapter->subject_id, 'chapter_id' => $topic->chapter_id, 'topic_id' => $topic->id]);
            $ids[$text] = [
                'examination' => $level->examination_id, 'level' => $level->id, 'subject' => $topic->chapter->subject_id,
                'chapter' => $topic->chapter_id, 'topic' => $topic->id,
            ];
        }

        $this->assertSame(['Wanted'], $this->asAdmin()->listed("/admin/questions?{$filter}={$ids['Wanted'][$filter]}"));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function academicFilters(): array
    {
        return ['examination' => ['examination'], 'level' => ['level'], 'subject' => ['subject'], 'chapter' => ['chapter'], 'topic' => ['topic']];
    }

    public function test_choices_narrow_with_the_parent_and_a_mismatched_child_is_dropped(): void
    {
        [$first, $second] = ExamLevel::factory()->count(2)->create();
        [$mine, $theirs] = Subject::factory()->count(2)->create();
        $first->subjects()->attach($mine);
        $second->subjects()->attach($theirs);
        $foreignChapter = Chapter::factory()->for($theirs)->create();
        $this->question('Kept', overrides: ['subject_id' => $mine->id]);

        $response = $this->asAdmin()->get("/admin/questions?examination={$first->examination_id}&level={$second->id}&chapter={$foreignChapter->id}");

        $this->assertSame([$first->id], array_keys($response->viewData('options')['level']));
        $this->assertSame([$mine->id], array_keys($response->viewData('options')['subject']));
        $this->assertSame(['examination'], array_keys($response->viewData('filters')));
        $response->assertSee('Active filters')->assertSee('Kept');
    }

    public function test_the_author_filter_narrows_the_list(): void
    {
        $author = User::factory()->create();
        $this->question('Mine', author: $author);
        $this->question('Someone else');

        $this->assertSame(['Mine'], $this->asAdmin()->listed("/admin/questions?author={$author->id}"));
    }

    public function test_the_list_is_paginated_and_keeps_filters(): void
    {
        $subject = Subject::factory()->create();

        foreach (range(1, 10) as $number) {
            $this->question("Question {$number}", overrides: ['subject_id' => $subject->id]);
        }

        $this->asAdmin();
        $this->assertCount(8, $this->listed("/admin/questions?subject={$subject->id}"));
        $this->assertCount(2, $this->listed("/admin/questions?subject={$subject->id}&page=2"));
        $this->assertCount(10, $this->listed('/admin/questions?per_page=16'));
        $this->get("/admin/questions?subject={$subject->id}")->assertSee("subject={$subject->id}&amp;page=2", false);
    }

    public function test_the_query_count_does_not_grow_with_the_number_of_questions(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            $this->get('/admin/questions?view=list')->assertOk();

            return count(DB::getQueryLog());
        };
        $this->question('One', QuestionState::PublishedWithDraft);
        $this->asAdmin()->get('/admin/questions');
        DB::enableQueryLog();
        $few = $count();

        foreach (range(2, 6) as $number) {
            $this->question("More {$number}", QuestionState::PublishedWithDraft);
        }

        $this->assertSame($few, $count());
    }

    public function test_the_detail_page_marks_the_correct_answer_and_shows_the_history(): void
    {
        $question = $this->question('Which one?', QuestionState::PublishedWithDraft);

        $this->asAdmin()->get("/admin/questions/{$question->id}")
            ->assertOk()
            ->assertSeeInOrder(['Version 2', 'Which one? revised', 'Right one', 'Correct answer', 'Wrong one', 'Why Which one?'])
            ->assertSee('Students are given version 1.')
            ->assertSeeInOrder(['Version history', 'Version 1', 'Published, live', 'Version 2', 'Draft'])
            ->assertDontSee(['Submit for review', 'Delete', 'Publish question']);

        $this->get("/admin/questions/{$question->id}?version=1")
            ->assertOk()
            ->assertSee('Which one?')
            ->assertDontSee('Which one? revised');

        $this->get("/admin/questions/{$question->id}?version=9")->assertNotFound();
    }

    /**
     * @return array<string, array{RoleName, array<string, int>}>
     */
    public static function access(): array
    {
        $all = ['' => 200, '/published' => 200, '/reviews' => 200, '/{id}' => 200];
        $none = array_map(fn (): int => 403, $all);

        return [
            'super admin' => [RoleName::SuperAdmin, $all],
            'admin' => [RoleName::Admin, $all],
            'reviewer' => [RoleName::Reviewer, $all],
            'question manager' => [RoleName::QuestionManager, ['/reviews' => 403] + $all],
            'content manager' => [RoleName::ContentManager, ['/reviews' => 403] + $all],
            'student' => [RoleName::Student, $none],
        ];
    }

    #[DataProvider('access')]
    public function test_access_follows_the_existing_permissions(RoleName $role, array $expected): void
    {
        $question = $this->question('Secret explanation holder', QuestionState::InReview);
        $this->actingAs($this->userWith($role));

        foreach ($expected as $path => $status) {
            $response = $this->get('/admin/questions'.str_replace('{id}', (string) $question->id, $path))->assertStatus($status);

            if ($status === 403) {
                $response->assertDontSee(['Secret explanation holder', 'Right one']);
            }
        }
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $question = $this->question('Hidden');

        $this->get("/admin/questions/{$question->id}")->assertRedirect(route('login'));
        $this->get('/admin/questions')->assertRedirect(route('login'));
    }

    public function test_the_listing_never_shows_options(): void
    {
        $this->question('Listed question', QuestionState::Published);

        $this->asAdmin()->get('/admin/questions')->assertDontSee(['Right one', 'Why Listed question']);
    }
}
