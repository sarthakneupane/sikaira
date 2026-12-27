<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\RoleName;
use App\Http\Resources\AttemptReviewResource;
use App\Http\Resources\StudentQuestionResource;
use App\Models\Chapter;
use App\Models\ExamLevel;
use App\Models\MockExam;
use App\Models\MockExamQuestion;
use App\Models\Question;
use App\Models\QuestionMedia;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Services\Academic\AcademicService;
use App\Services\Examination\AttemptService;
use App\Services\Examination\QuestionService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuestionEditingTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    private ExamLevel $level;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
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
            'question_text_en' => 'What is the capital?',
            'difficulty' => 'medium',
            'marks' => 2,
            'negative_marks' => 0.4,
            'options' => [
                ['option_text_en' => 'Kathmandu', 'is_correct' => true],
                ['option_text_en' => 'Pokhara', 'is_correct' => false],
            ],
        ];
    }

    private function published(array $overrides = [], ?User $author = null): Question
    {
        $question = $this->service()->create($author ?? User::factory()->create(), $this->payload($overrides));
        $this->service()->submitForReview($question);
        $this->service()->publish($question, User::factory()->create());

        return $question->fresh();
    }

    private function upload(User $user, ?UploadedFile $file = null): QuestionMedia
    {
        $id = $this->actingAs($user)->postJson('/admin/question-media', ['image' => $file ?? UploadedFile::fake()->image('a.png', 40, 30)])
            ->assertCreated()->json('id');

        return QuestionMedia::findOrFail($id);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function languages(): array
    {
        return [
            'Nepali only' => [['question_text_ne' => 'राजधानी कुन हो?', 'question_text_en' => null]],
            'English only' => [['question_text_en' => 'Which is the capital?']],
            'both' => [['question_text_ne' => 'राजधानी कुन हो?', 'question_text_en' => 'Which is the capital?']],
        ];
    }

    #[DataProvider('languages')]
    public function test_a_question_can_be_written_in_either_or_both_languages(array $text): void
    {
        $this->actingAs($this->userWith(RoleName::QuestionManager))
            ->post('/admin/questions', $this->payload($text + ['intent' => 'review']))
            ->assertSessionHasNoErrors();

        $version = Question::sole()->openVersion;
        $this->assertSame(ContentStatus::Review, $version->status);
        $this->assertSame($text['question_text_ne'] ?? null, $version->question_text_ne);
        $this->assertSame($text['question_text_en'] ?? null, $version->question_text_en);
    }

    public function test_wording_in_neither_language_is_refused(): void
    {
        $this->actingAs($this->userWith(RoleName::QuestionManager))
            ->post('/admin/questions', $this->payload(['question_text_en' => ' ?! ']))
            ->assertSessionHasErrors('question_text_ne');

        $this->assertDatabaseCount('questions', 0);
    }

    public function test_an_incomplete_draft_is_kept_when_submission_fails(): void
    {
        $response = $this->actingAs($this->userWith(RoleName::QuestionManager))
            ->post('/admin/questions', $this->payload(['options' => [], 'intent' => 'review']));

        $question = Question::sole();
        $response->assertRedirect(route('admin.questions.edit', $question))->assertSessionHasErrors('options');
        $this->assertSame(ContentStatus::Draft, $question->openVersion->status);
    }

    public function test_placement_must_agree_with_the_academic_hierarchy(): void
    {
        $this->actingAs($this->userWith(RoleName::QuestionManager));
        $foreignChapter = Chapter::factory()->create();
        $chapter = Chapter::factory()->for($this->subject)->create();
        $foreignTopic = Topic::factory()->create();

        $this->post('/admin/questions', $this->payload(['level_ids' => []]))->assertSessionHasErrors('level_ids');
        $this->post('/admin/questions', $this->payload(['level_ids' => [ExamLevel::factory()->create()->id]]))->assertSessionHasErrors('level_ids');
        $this->post('/admin/questions', $this->payload(['chapter_id' => $foreignChapter->id]))->assertSessionHasErrors('chapter_id');
        $this->post('/admin/questions', $this->payload(['chapter_id' => $chapter->id, 'topic_id' => $foreignTopic->id]))->assertSessionHasErrors('topic_id');
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_a_shared_subject_question_can_serve_several_levels(): void
    {
        $second = ExamLevel::factory()->create();
        $second->subjects()->attach($this->subject);

        $question = $this->published(['level_ids' => [$this->level->id, $second->id]]);

        $this->assertEqualsCanonicalizing([$this->level->id, $second->id], $question->publishedVersion->levels->modelKeys());
    }

    public function test_a_new_draft_does_not_move_the_live_question(): void
    {
        $question = $this->published();
        $live = $question->publishedVersion;
        $level = ExamLevel::factory()->create();
        $other = Subject::factory()->create();
        $level->subjects()->attach($other);
        $chapter = Chapter::factory()->for($other)->create();

        $this->service()->update($question, $question->creator, $this->payload([
            'subject_id' => $other->id, 'level_ids' => [$level->id], 'chapter_id' => $chapter->id, 'question_text_en' => 'Changed',
        ]));

        $live->refresh();
        $this->assertSame([$this->subject->id, null, 'What is the capital?'], [$live->subject_id, $live->chapter_id, $live->question_text_en]);
        $this->assertSame([$this->level->id], $live->levels->modelKeys());
        $draft = $question->fresh()->openVersion;
        $this->assertSame([$other->id, $chapter->id], [$draft->subject_id, $draft->chapter_id]);
        $this->assertSame([$level->id], $draft->levels->modelKeys());

        // Listings follow the version they show.
        $admin = $this->userWith(RoleName::Admin);
        $this->actingAs($admin)->get("/admin/questions/published?subject={$this->subject->id}")->assertSee('What is the capital?');
        $this->actingAs($admin)->get("/admin/questions?subject={$other->id}")->assertSee('Changed');
        $this->actingAs($admin)->get("/admin/questions?subject={$this->subject->id}")->assertDontSee('What is the capital?');
    }

    public function test_the_levels_of_a_published_version_are_locked(): void
    {
        $version = $this->published()->publishedVersion;

        $this->expectException(LogicException::class);

        $version->levels()->detach($this->level->id);
    }

    public function test_a_level_still_used_by_a_question_cannot_be_unlinked_from_its_subject(): void
    {
        $this->published();

        $this->expectException(ValidationException::class);

        app(AcademicService::class)->save($this->subject, ['name' => $this->subject->name, 'levels' => []]);
    }

    public function test_an_attempt_keeps_the_placement_and_image_it_started_with(): void
    {
        $author = $this->userWith(RoleName::QuestionManager);
        $image = $this->upload($author);
        $question = $this->published(['question_image_id' => $image->id], $author);
        $exam = MockExam::factory()->create();
        MockExamQuestion::factory()->for($exam)->create(['question_id' => $question->id]);
        $attempts = app(AttemptService::class);
        $attempt = $attempts->start($this->userWith(RoleName::Student), $exam);

        $replacement = $this->upload($author);
        $this->service()->update($question, $author, $this->payload(['question_image_id' => $replacement->id]));
        $this->service()->submitForReview($question);
        $this->service()->publish($question, $author);

        $review = (new AttemptReviewResource($attempts->submit($attempt, [])))->resolve();
        $this->assertSame($image->id, $review['answers'][0]['question_image_id']);
        Storage::disk('local')->assertExists($image->path);
    }

    public function test_a_stale_save_is_refused_and_keeps_the_other_persons_work(): void
    {
        $first = $this->userWith(RoleName::QuestionManager);
        $second = $this->userWith(RoleName::QuestionManager);
        $question = $this->service()->create($first, $this->payload());
        $loaded = $question->revision;

        $this->actingAs($first)->put("/admin/questions/{$question->id}", $this->payload(['question_text_en' => 'First wins', 'revision' => $loaded]))
            ->assertSessionHasNoErrors();
        $edit = route('admin.questions.edit', $question);

        $this->actingAs($second)->from($edit)->followingRedirects()
            ->put("/admin/questions/{$question->id}", $this->payload(['question_text_en' => 'Second attempt', 'revision' => $loaded]))
            ->assertOk()
            ->assertSee('Not saved: '.$first->name.' changed this question')
            ->assertSee('Second attempt')
            ->assertSee('name="revision" value="'.$loaded.'"', false);

        $this->actingAs($second)->putJson("/admin/questions/{$question->id}", $this->payload(['revision' => $loaded]))->assertStatus(409);
        $this->assertSame('First wins', $question->fresh()->openVersion->question_text_en);
        $this->assertSame(1, $question->versions()->count());
    }

    public function test_two_people_starting_a_new_draft_cannot_overwrite_each_other(): void
    {
        $question = $this->published();
        $manager = $this->userWith(RoleName::QuestionManager);
        $payload = $this->payload(['revision' => $question->revision]);

        $this->actingAs($manager)->put("/admin/questions/{$question->id}", ['question_text_en' => 'Mine'] + $payload)->assertSessionHasNoErrors();
        $this->actingAs($manager)->putJson("/admin/questions/{$question->id}", ['question_text_en' => 'Theirs'] + $payload)->assertStatus(409);

        $this->assertSame('Mine', $question->fresh()->openVersion->question_text_en);
    }

    public function test_content_managers_edit_and_submit_only_their_own_questions(): void
    {
        $author = $this->userWith(RoleName::ContentManager);
        $mine = $this->service()->create($author, $this->payload());
        $theirs = $this->service()->create(User::factory()->create(), $this->payload());
        $this->actingAs($author);

        $this->get('/admin/questions/create')->assertOk();
        $this->get("/admin/questions/{$mine->id}/edit")->assertOk();
        $this->get("/admin/questions/{$theirs->id}/edit")->assertForbidden();
        $this->put("/admin/questions/{$theirs->id}", $this->payload(['revision' => 0]))->assertForbidden();
        $this->post("/admin/questions/{$theirs->id}/review")->assertForbidden();
        $this->post("/admin/questions/{$mine->id}/review")->assertSessionHasNoErrors();
        $this->post("/admin/questions/{$mine->id}/publish")->assertForbidden();
    }

    /**
     * @return array<string, array{RoleName}>
     */
    public static function readers(): array
    {
        return ['reviewer' => [RoleName::Reviewer], 'student' => [RoleName::Student]];
    }

    #[DataProvider('readers')]
    public function test_reviewers_and_students_cannot_write_questions_or_upload(RoleName $role): void
    {
        $question = $this->service()->create(User::factory()->create(), $this->payload());
        $this->actingAs($this->userWith($role));

        $this->get('/admin/questions/create')->assertForbidden();
        $this->get("/admin/questions/{$question->id}/edit")->assertForbidden();
        $this->post('/admin/questions', $this->payload())->assertForbidden();
        $this->put("/admin/questions/{$question->id}", $this->payload(['revision' => 0]))->assertForbidden();
        $this->postJson('/admin/question-media', ['image' => UploadedFile::fake()->image('a.png')])->assertForbidden();
    }

    public function test_self_approval_can_be_switched_off(): void
    {
        $admin = $this->userWith(RoleName::Admin);
        $question = $this->service()->create($admin, $this->payload());
        $this->service()->submitForReview($question);

        config(['sikaira.questions.allow_self_approval' => false]);
        $this->actingAs($admin)->post("/admin/questions/{$question->id}/publish", ['revision' => $question->fresh()->revision])->assertSessionHasErrors('status');
        $this->assertNull($question->fresh()->published_version_id);

        config(['sikaira.questions.allow_self_approval' => true]);
        $this->actingAs($admin)->post("/admin/questions/{$question->id}/publish", ['revision' => $question->fresh()->revision])->assertSessionHasNoErrors();
    }

    /**
     * @return array<string, array{callable(): UploadedFile}>
     */
    public static function badUploads(): array
    {
        return [
            'svg' => [fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')],
            'script named as an image' => [fn () => UploadedFile::fake()->createWithContent('a.png', '<?php echo 1;')],
            'too large' => [fn () => UploadedFile::fake()->image('a.png')->size(3000)],
            'too wide' => [fn () => UploadedFile::fake()->image('a.png', 3200, 10)],
        ];
    }

    #[DataProvider('badUploads')]
    public function test_unsafe_uploads_are_refused(callable $file): void
    {
        $this->actingAs($this->userWith(RoleName::QuestionManager))
            ->postJson('/admin/question-media', ['image' => $file()])
            ->assertStatus(422)->assertJsonValidationErrors('image');

        $this->assertDatabaseCount('question_media', 0);
    }

    public function test_uploads_are_redrawn_and_stored_privately(): void
    {
        $png = UploadedFile::fake()->image('a.png', 40, 30);
        $file = UploadedFile::fake()->createWithContent('a.png', $png->getContent().'<?php hidden payload');

        $media = $this->upload($this->userWith(RoleName::QuestionManager), $file);

        $this->assertStringNotContainsString('hidden payload', Storage::disk('local')->get($media->path));
        $this->assertSame([40, 30, 'image/png'], [$media->width, $media->height, $media->mime_type]);
    }

    public function test_only_staff_who_may_see_questions_can_fetch_an_image(): void
    {
        $media = $this->upload($this->userWith(RoleName::QuestionManager));
        $url = "/admin/question-media/{$media->id}";

        $this->actingAs($this->userWith(RoleName::Reviewer))->get($url)
            ->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->userWith(RoleName::Student))->get($url)->assertForbidden();
        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_an_image_uploaded_by_someone_else_cannot_be_borrowed(): void
    {
        $theirs = $this->upload($this->userWith(RoleName::QuestionManager));

        $this->actingAs($this->userWith(RoleName::QuestionManager))
            ->post('/admin/questions', $this->payload(['question_image_id' => $theirs->id]))
            ->assertSessionHasErrors('options');
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_pruning_removes_only_old_unused_uploads(): void
    {
        $author = $this->userWith(RoleName::QuestionManager);
        $unused = $this->upload($author);
        $onQuestion = $this->upload($author);
        $onOption = $this->upload($author);
        $options = $this->payload()['options'];
        $options[0]['image_id'] = $onOption->id;
        $this->published(['question_image_id' => $onQuestion->id, 'options' => $options], $author);
        $this->travel(2)->days();
        $recent = $this->upload($author);

        $this->artisan('questions:prune-media')->assertSuccessful();

        $this->assertEqualsCanonicalizing([$onQuestion->id, $onOption->id, $recent->id], QuestionMedia::pluck('id')->all());
        Storage::disk('local')->assertMissing($unused->path);
        Storage::disk('local')->assertExists($onOption->path);
    }

    public function test_tags_are_assigned_and_removed_including_nepali_ones(): void
    {
        $manager = $this->userWith(RoleName::QuestionManager);
        $this->actingAs($manager)->post('/admin/questions', $this->payload(['tags' => ['Geography', 'संविधान', 'geography']]));
        $question = Question::sole();

        $this->assertEqualsCanonicalizing(['Geography', 'संविधान'], $question->tags->pluck('name')->all());
        $this->assertDatabaseHas('question_tags', ['slug' => 'संविधान']);

        $this->actingAs($manager)->put("/admin/questions/{$question->id}", $this->payload(['tags' => null, 'revision' => 0]));
        $this->assertSame([], $question->fresh()->tags->all());
    }

    public function test_the_editor_and_its_preview_start_from_the_stored_draft(): void
    {
        $manager = $this->userWith(RoleName::QuestionManager);
        $chapter = Chapter::factory()->for($this->subject)->create();
        $image = $this->upload($manager);
        $question = $this->service()->create($manager, $this->payload([
            'question_text_ne' => 'राजधानी?', 'explanation_en' => '$$x^2$$', 'chapter_id' => $chapter->id, 'question_image_id' => $image->id, 'tags' => ['Maps'],
        ]));

        $state = $this->actingAs($manager)->get("/admin/questions/{$question->id}/edit")->assertOk()->viewData('state');

        $this->assertSame(['राजधानी?', 'What is the capital?', '$$x^2$$'], [$state['question_text_ne'], $state['question_text_en'], $state['explanation_en']]);
        $this->assertSame([[$this->level->id], (string) $this->subject->id, (string) $chapter->id], [$state['level_ids'], $state['subject_id'], $state['chapter_id']]);
        $this->assertSame(['Kathmandu', 'Pokhara'], array_column($state['options'], 'en'));
        $this->assertSame([true, false], array_column($state['options'], 'correct'));
        $this->assertSame($image->id, $state['image']['id']);
        $this->assertSame(['Maps'], $state['tags']);
    }

    public function test_question_text_is_never_rendered_as_markup(): void
    {
        $admin = $this->userWith(RoleName::Admin);
        $question = $this->service()->create($admin, $this->payload(['question_text_en' => '<img src=x onerror=alert(1)>']));
        $this->actingAs($admin);

        foreach (['/admin/questions', "/admin/questions/{$question->id}", "/admin/questions/{$question->id}/edit"] as $url) {
            $this->get($url)->assertOk()->assertDontSee('<img src=x onerror', false);
        }
    }

    public function test_the_student_shape_has_both_languages_and_no_answer(): void
    {
        $version = $this->published(['question_text_ne' => 'राजधानी?', 'explanation_en' => 'Because of history.'])->publishedVersion;

        $payload = (new StudentQuestionResource($version->load('options', 'question')))->resolve();

        $this->assertSame('राजधानी?', $payload['question_text_ne']);
        $this->assertStringNotContainsString('is_correct', json_encode($payload));
        $this->assertStringNotContainsString('Because of history.', json_encode($payload));
    }
}
