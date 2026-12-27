<?php

namespace Tests\Feature;

use App\Enums\ActiveStatus;
use App\Enums\ContentStatus;
use App\Enums\RoleName;
use App\Models\Chapter;
use App\Models\Examination;
use App\Models\ExamLevel;
use App\Models\Question;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Services\Examination\PracticeQuestions;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudentAreaTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function student(): User
    {
        return User::factory()->create()->assignRole(RoleName::Student->value);
    }

    public function test_a_student_can_choose_a_visible_level_and_sees_it_on_the_dashboard(): void
    {
        $student = $this->student();
        $level = ExamLevel::factory()->create(['name' => 'Preliminary Stage']);

        $this->actingAs($student)->get('/student/examination')->assertOk()->assertSee('Preliminary Stage');
        $this->actingAs($student)->put('/student/examination', ['exam_level_id' => $level->id])
            ->assertRedirect(route('student.examination'));

        $this->assertSame($level->id, $student->studentProfile()->value('preferred_exam_level_id'));
        // A real request loads the user afresh; drop the profile cached by the requests above.
        $this->actingAs($student->fresh())->get('/student')->assertSee('Preliminary Stage');
    }

    public function test_a_hidden_level_cannot_be_chosen_and_is_forgotten_on_screen(): void
    {
        $student = $this->student();
        $hidden = ExamLevel::factory()->for(Examination::factory()->create(['status' => ActiveStatus::Inactive]))
            ->create(['name' => 'Hidden Stage']);

        $this->actingAs($student)->get('/student/examination')->assertDontSee('Hidden Stage');
        $this->actingAs($student)->put('/student/examination', ['exam_level_id' => $hidden->id])
            ->assertSessionHasErrors('exam_level_id');

        $student->studentProfile()->create(['preferred_exam_level_id' => $hidden->id]);

        $this->actingAs($student)->get('/student')->assertSee('Choose your examination')->assertDontSee('Hidden Stage');
    }

    public function test_a_student_can_change_their_password(): void
    {
        $student = $this->student();

        $this->actingAs($student)->put('/student/profile/password', [
            'current_password' => 'password',
            'password' => 'a-new-long-password',
            'password_confirmation' => 'a-new-long-password',
        ])->assertSessionHasNoErrors()->assertRedirect(route('student.profile.edit'));

        $this->assertTrue(Hash::check('a-new-long-password', $student->fresh()->password));
        $this->assertAuthenticatedAs($student);
        $this->get('/student')->assertOk();
    }

    public function test_the_password_is_not_changed_without_the_current_one(): void
    {
        $student = $this->student();

        $this->actingAs($student)->put('/student/profile/password', [
            'current_password' => 'wrong',
            'password' => 'a-new-long-password',
            'password_confirmation' => 'a-new-long-password',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $student->fresh()->password));
    }

    public function test_a_session_from_before_a_password_change_is_signed_out(): void
    {
        $student = $this->student();
        $this->actingAs($student)->get('/student')->assertOk();

        // Changed elsewhere, while this session still holds the old hash.
        $student->forceFill(['password' => 'changed-on-another-device'])->save();

        $this->get('/student')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_question_in_an_active_hierarchy_can_be_practised(): void
    {
        $question = $this->practiceQuestion();

        $this->assertSame([$question->id], app(PracticeQuestions::class)->query()->pluck('id')->all());
    }

    /**
     * @return array<string, array{class-string}>
     */
    public static function parents(): array
    {
        return [
            'examination' => [Examination::class],
            'level' => [ExamLevel::class],
            'subject' => [Subject::class],
            'chapter' => [Chapter::class],
            'topic' => [Topic::class],
        ];
    }

    #[DataProvider('parents')]
    public function test_an_inactive_parent_hides_the_question_from_practice(string $model): void
    {
        $this->practiceQuestion();

        $model::query()->update(['status' => ActiveStatus::Inactive]);

        $this->assertSame(0, app(PracticeQuestions::class)->query()->count());
    }

    public function test_an_unpublished_or_archived_question_cannot_be_practised(): void
    {
        Question::factory()->create();
        $this->practiceQuestion()->forceFill(['archived_at' => now()])->save();

        $this->assertSame(0, app(PracticeQuestions::class)->query()->count());
    }

    private function practiceQuestion(): Question
    {
        $level = ExamLevel::factory()->create();
        $subject = Subject::factory()->create();
        $subject->examLevels()->attach($level);
        $chapter = Chapter::factory()->for($subject)->create();
        $topic = Topic::factory()->for($chapter)->create();

        // Levels lock on publishing, so they are attached first.
        $question = Question::factory()->create();
        $version = QuestionVersion::factory()->for($question)->create([
            'subject_id' => $subject->id, 'chapter_id' => $chapter->id, 'topic_id' => $topic->id,
        ]);
        $version->levels()->attach($level);
        $version->forceFill(['status' => ContentStatus::Published, 'published_at' => now()])->save();
        $question->forceFill(['published_version_id' => $version->id])->save();

        return $question;
    }
}
