<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Chapter;
use App\Models\Examination;
use App\Models\ExamLevel;
use App\Models\MockExam;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AcademicManagementTest extends TestCase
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

    private function asManager(): static
    {
        return $this->actingAs($this->userWith(RoleName::ContentManager));
    }

    /**
     * @return array<string, array{string, class-string<Model>, array<string, class-string<Model>>}>
     */
    public static function modules(): array
    {
        return [
            'examinations' => ['examinations', Examination::class, []],
            'levels' => ['exam-levels', ExamLevel::class, ['examination_id' => Examination::class]],
            'subjects' => ['subjects', Subject::class, []],
            'chapters' => ['chapters', Chapter::class, ['subject_id' => Subject::class]],
            'topics' => ['topics', Topic::class, ['chapter_id' => Chapter::class]],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function uris(): array
    {
        return array_map(fn (array $module): array => [$module[0]], self::modules());
    }

    /**
     * @param  array<string, class-string<Model>>  $parents
     * @return array<string, mixed>
     */
    private function payload(array $parents, string $name): array
    {
        return ['name' => $name, 'status' => 'active']
            + array_map(fn (string $parent): int => $parent::factory()->create()->getKey(), $parents);
    }

    #[DataProvider('modules')]
    public function test_a_content_manager_can_list_create_edit_and_delete(string $uri, string $model, array $parents): void
    {
        $this->asManager();

        $this->get("/admin/{$uri}/create")->assertOk();
        $this->post("/admin/{$uri}", $this->payload($parents, 'First name'))->assertSessionHasNoErrors()->assertRedirect();
        $record = $model::where('name', 'First name')->sole();

        $this->get("/admin/{$uri}")->assertOk()->assertSee('First name');
        $this->get("/admin/{$uri}/{$record->id}/edit")->assertOk()->assertSee('First name');

        $this->put("/admin/{$uri}/{$record->id}", [...$record->only(array_keys($parents)), 'name' => 'Second name', 'status' => 'inactive'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['Second name', 'inactive'], [$record->fresh()->name, $record->fresh()->status->value]);

        $this->delete("/admin/{$uri}/{$record->id}")->assertSessionHas('status');
        $this->assertModelMissing($record);
    }

    #[DataProvider('modules')]
    public function test_a_role_with_view_permission_only_cannot_change_anything(string $uri, string $model, array $parents): void
    {
        $record = $model::factory()->create();
        $this->actingAs($this->userWith(RoleName::Reviewer));

        $this->get("/admin/{$uri}")->assertOk()->assertDontSee("/admin/{$uri}/create");
        $this->get("/admin/{$uri}/create")->assertForbidden();
        $this->post("/admin/{$uri}", $this->payload($parents, 'Sneaky'))->assertForbidden();
        $this->get("/admin/{$uri}/{$record->id}/edit")->assertForbidden();
        $this->put("/admin/{$uri}/{$record->id}", ['name' => 'Sneaky', 'status' => 'active'])->assertForbidden();
        $this->patch("/admin/{$uri}/{$record->id}/move", ['direction' => 'up'])->assertForbidden();
        $this->delete("/admin/{$uri}/{$record->id}")->assertForbidden();

        $this->assertModelExists($record);
        $this->assertDatabaseMissing((new $model)->getTable(), ['name' => 'Sneaky']);
    }

    #[DataProvider('uris')]
    public function test_students_and_guests_are_kept_out(string $uri): void
    {
        $this->get("/admin/{$uri}")->assertRedirect(route('login'));
        $this->actingAs($this->userWith(RoleName::Student))->get("/admin/{$uri}")->assertForbidden();
    }

    #[DataProvider('uris')]
    public function test_name_and_status_are_required(string $uri): void
    {
        $this->asManager()->post("/admin/{$uri}", [])->assertSessionHasErrors(['name', 'status']);
    }

    public function test_duplicate_names_and_codes_are_rejected_within_their_parent(): void
    {
        $this->asManager();
        $level = ExamLevel::factory()->create(['name' => 'Officer', 'code' => 'OFF']);
        $same = ['examination_id' => $level->examination_id, 'name' => 'officer', 'code' => 'OFF', 'status' => 'active'];

        $this->post('/admin/exam-levels', $same)->assertSessionHasErrors(['name', 'code']);
        $this->post('/admin/exam-levels', [...$same, 'examination_id' => Examination::factory()->create()->id])
            ->assertSessionHasNoErrors();
    }

    public function test_nepali_names_that_differ_only_by_a_nasal_mark_are_distinct(): void
    {
        $this->asManager();

        $this->post('/admin/subjects', ['name' => 'हँस', 'status' => 'active'])->assertSessionHasNoErrors();
        $this->post('/admin/subjects', ['name' => 'हस', 'status' => 'active'])->assertSessionHasNoErrors();

        $this->assertSame(2, Subject::count());
        $this->assertSame(2, Subject::distinct()->count('slug'));
    }

    public function test_one_subject_can_be_shared_by_several_levels_with_its_own_order_in_each(): void
    {
        $this->asManager();
        [$first, $second] = ExamLevel::factory()->count(2)->create();
        $earlier = Subject::factory()->create();
        $first->subjects()->attach($earlier, ['display_order' => 1]);

        $this->post('/admin/subjects', ['name' => 'Constitution', 'status' => 'active', 'levels' => [$first->id, $second->id]])
            ->assertSessionHasNoErrors();
        $shared = Subject::where('name', 'Constitution')->sole();

        $this->assertSame([$earlier->id, $shared->id], $first->subjects()->pluck('subjects.id')->all());
        $this->assertSame([$shared->id], $second->subjects()->pluck('subjects.id')->all());

        $this->patch("/admin/subjects/{$shared->id}/move", ['direction' => 'up', 'level' => $first->id]);
        $this->assertSame([$shared->id, $earlier->id], $first->subjects()->pluck('subjects.id')->all());

        $this->put("/admin/subjects/{$shared->id}", ['name' => 'Constitution', 'status' => 'active', 'levels' => [$second->id]]);
        $this->assertSame([$second->id], $shared->examLevels()->pluck('exam_levels.id')->all());
    }

    public function test_records_are_added_at_the_end_and_can_be_moved(): void
    {
        $this->asManager();
        $subject = Subject::factory()->create();

        foreach (['One', 'Two', 'Three'] as $name) {
            $this->post('/admin/chapters', ['subject_id' => $subject->id, 'name' => $name, 'status' => 'active']);
        }
        $this->assertSame([1, 2, 3], $subject->chapters()->pluck('display_order')->all());

        $this->patch('/admin/chapters/'.Chapter::where('name', 'Three')->value('id').'/move', ['direction' => 'up']);

        $this->assertSame(['One', 'Three', 'Two'], $subject->chapters()->pluck('name')->all());
    }

    public function test_a_list_can_be_searched_and_filtered_by_parent_and_status(): void
    {
        $this->asManager();
        $subject = Subject::factory()->create(['name' => 'History']);
        Chapter::factory()->for($subject)->create(['name' => 'Ancient period']);
        Chapter::factory()->for($subject)->create(['name' => 'Modern period', 'status' => 'inactive']);
        Chapter::factory()->create(['name' => 'Ancient elsewhere']);

        $this->get("/admin/chapters?subject={$subject->id}&q=period&status=active")
            ->assertOk()
            ->assertSeeInOrder(['aria-label="Breadcrumb"', 'History', 'Ancient period'], false)
            ->assertDontSee('Modern period')
            ->assertDontSee('Ancient elsewhere');
    }

    /**
     * @return array<string, array{callable(): Model, string}>
     */
    public static function usedRecords(): array
    {
        return [
            'examination with a level' => [fn () => ExamLevel::factory()->create()->examination, 'examinations'],
            'level with a subject' => [function () {
                $level = ExamLevel::factory()->create();
                $level->subjects()->attach(Subject::factory()->create());

                return $level;
            }, 'exam-levels'],
            'level with a mock examination' => [fn () => MockExam::factory()->create()->examLevel, 'exam-levels'],
            'subject with a chapter' => [fn () => Chapter::factory()->create()->subject, 'subjects'],
            'subject with a deleted question' => [function () {
                $version = QuestionVersion::factory()->create();
                $version->question->delete();

                return $version->subject;
            }, 'subjects'],
            'chapter with a topic' => [fn () => Topic::factory()->create()->chapter, 'chapters'],
            'topic with a question' => [function () {
                $topic = Topic::factory()->create();
                QuestionVersion::factory()->create(['subject_id' => $topic->chapter->subject_id, 'topic_id' => $topic->id]);

                return $topic;
            }, 'topics'],
        ];
    }

    #[DataProvider('usedRecords')]
    public function test_a_record_in_use_cannot_be_deleted(callable $make, string $uri): void
    {
        $record = $make();

        $this->asManager()->delete("/admin/{$uri}/{$record->id}")->assertSessionHas('error');

        $this->assertModelExists($record);
    }

    public function test_a_chapter_with_questions_cannot_be_moved_to_another_subject(): void
    {
        $chapter = Chapter::factory()->create();
        QuestionVersion::factory()->create(['subject_id' => $chapter->subject_id, 'chapter_id' => $chapter->id]);

        $this->asManager()->put("/admin/chapters/{$chapter->id}", ['subject_id' => Subject::factory()->create()->id, 'name' => $chapter->name, 'status' => 'active'])
            ->assertSessionHasErrors('subject_id');

        $this->assertSame($chapter->subject_id, $chapter->fresh()->subject_id);
    }

    public function test_a_question_takes_its_chapter_from_its_topic_and_rejects_a_mismatch(): void
    {
        $topic = Topic::factory()->create();
        $subject = $topic->chapter->subject_id;

        $version = QuestionVersion::factory()->create(['subject_id' => $subject, 'topic_id' => $topic->id]);
        $this->assertSame($topic->chapter_id, $version->chapter_id);

        $this->expectExceptionMessage('The topic does not belong to the selected chapter.');
        QuestionVersion::factory()->create(['subject_id' => $subject, 'topic_id' => $topic->id, 'chapter_id' => Chapter::factory()->create(['subject_id' => $subject])->id]);
    }

    public function test_inactive_parents_hide_everything_below_them(): void
    {
        $level = ExamLevel::factory()->create();
        $topic = Topic::factory()->create();
        $level->subjects()->attach($topic->chapter->subject_id);
        $this->assertSame(1, Topic::visible()->count());

        $level->examination->update(['status' => 'inactive']);

        $this->assertSame(0, Topic::visible()->count());
    }

    public function test_the_overview_shows_the_hierarchy(): void
    {
        $level = ExamLevel::factory()->create();
        $chapter = Chapter::factory()->create();
        $level->subjects()->attach($chapter->subject_id);

        $this->asManager()->get('/admin/academic')
            ->assertOk()
            ->assertSeeInOrder([$level->examination->name, $level->name, $chapter->subject->name, $chapter->name]);
    }
}
