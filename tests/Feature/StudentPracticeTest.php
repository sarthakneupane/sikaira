<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\RoleName;
use App\Models\ExamAttempt;
use App\Models\ExamLevel;
use App\Models\PracticeAnswer;
use App\Models\Question;
use App\Models\QuestionMedia;
use App\Models\QuestionOption;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudentPracticeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    private User $student;

    private ExamLevel $level;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->student = User::factory()->create()->assignRole(RoleName::Student->value);
        $this->level = ExamLevel::factory()->create();
        $this->subject = Subject::factory()->create();
        $this->subject->examLevels()->attach($this->level);
    }

    public function test_the_answer_and_explanation_are_not_in_the_page_before_checking(): void
    {
        $question = $this->question();

        $this->actingAs($this->student)->get("/student/practice/questions/{$question->id}")
            ->assertOk()->assertSee('Right option')->assertSee('Wrong option')
            ->assertDontSee('Because of the reason')->assertDontSee('Correct answer');

        $this->actingAs($this->student)->get('/student/practice')->assertDontSee('Because of the reason');
    }

    public function test_checking_an_answer_records_it_and_reveals_the_explanation_once(): void
    {
        $question = $this->question();
        $wrong = $question->publishedVersion->options[1];

        $this->actingAs($this->student)->followingRedirects()
            ->post("/student/practice/questions/{$question->id}", ['version_id' => $question->published_version_id, 'option_id' => $wrong->id])
            ->assertSee('Not quite')->assertSee('Correct answer')->assertSee('Because of the reason');

        $this->assertDatabaseHas('practice_answers', [
            'user_id' => $this->student->id, 'question_version_id' => $question->published_version_id,
            'selected_option_id' => $wrong->id, 'is_correct' => false,
        ]);
        $this->assertSame(0, ExamAttempt::count());

        $this->actingAs($this->student)->get("/student/practice/questions/{$question->id}")->assertDontSee('Because of the reason');
    }

    public function test_an_answer_to_a_replaced_version_or_a_foreign_option_is_refused(): void
    {
        $question = $this->question();
        $other = $this->question();
        $url = "/student/practice/questions/{$question->id}";

        $this->actingAs($this->student)->post($url, [
            'version_id' => $other->published_version_id, 'option_id' => $question->publishedVersion->options[0]->id,
        ])->assertSessionHasErrors('option_id');
        $this->actingAs($this->student)->post($url, [
            'version_id' => $question->published_version_id, 'option_id' => $other->publishedVersion->options[0]->id,
        ])->assertSessionHasErrors('option_id');
        $this->actingAs($this->student)->post($url, ['version_id' => $question->published_version_id])
            ->assertSessionHasErrors('option_id');

        $this->assertSame(0, PracticeAnswer::count());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unavailable(): array
    {
        return ['draft' => ['draft'], 'archived' => ['archived'], 'inactive subject' => ['inactive subject']];
    }

    #[DataProvider('unavailable')]
    public function test_a_question_that_may_not_be_practised_is_not_found(string $case): void
    {
        $image = $this->image();
        $question = $this->question(['question_image_id' => $image->id]);
        $option = $question->publishedVersion->options[0];

        match ($case) {
            'draft' => $question->forceFill(['published_version_id' => null])->save(),
            'archived' => $question->forceFill(['archived_at' => now()])->save(),
            'inactive subject' => $this->subject->forceFill(['status' => 'inactive'])->save(),
        };

        $this->actingAs($this->student)->get("/student/practice/questions/{$question->id}")->assertNotFound();
        $this->actingAs($this->student)->get("/student/practice/questions/{$question->id}/images/{$image->id}")->assertNotFound();
        $this->actingAs($this->student)
            ->post("/student/practice/questions/{$question->id}", ['version_id' => $option->question_version_id, 'option_id' => $option->id])
            ->assertNotFound();
        $this->assertSame(0, PracticeAnswer::count());
    }

    public function test_only_images_of_the_live_version_are_served(): void
    {
        [$shown, $option, $unrelated] = [$this->image(), $this->image(), $this->image()];
        $question = $this->question(['question_image_id' => $shown->id], $option);
        $this->question(['question_image_id' => $unrelated->id]);
        $url = "/student/practice/questions/{$question->id}/images";

        $this->actingAs($this->student)->get("{$url}/{$shown->id}")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->student)->get("{$url}/{$option->id}")->assertOk();
        $this->actingAs($this->student)->get("{$url}/{$unrelated->id}")->assertNotFound();
        $this->actingAs($this->student)->get("/student/practice/questions/{$question->id}")
            ->assertSee("{$url}/{$shown->id}")->assertDontSee($shown->path);
    }

    public function test_filters_narrow_the_list_and_ignore_hidden_values(): void
    {
        $easy = $this->question(['difficulty' => 'easy', 'question_text_en' => 'An easy one?']);
        $this->question(['difficulty' => 'hard', 'question_text_en' => 'A hard one?']);
        $hidden = Subject::factory()->create(['name' => 'Unlinked subject']);

        $this->actingAs($this->student)->get('/student/practice?difficulty=easy')
            ->assertSee('An easy one?')->assertDontSee('A hard one?');
        $this->actingAs($this->student)->get("/student/practice?subject={$hidden->id}")
            ->assertSee('An easy one?')->assertDontSee('Unlinked subject');
        $this->actingAs($this->student)->get("/student/practice/questions/{$easy->id}?difficulty=easy")
            ->assertDontSee('>Next<', false);
    }

    public function test_question_text_is_escaped(): void
    {
        $question = $this->question(['question_text_en' => '<script>alert(1)</script>']);

        $this->actingAs($this->student)->get("/student/practice/questions/{$question->id}")
            ->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
    }

    /**
     * A published question whose first option is correct.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function question(array $attributes = [], ?QuestionMedia $optionImage = null): Question
    {
        $question = Question::factory()->create();
        $version = QuestionVersion::factory()->for($question)->create(
            $attributes + ['subject_id' => $this->subject->id, 'explanation_en' => 'Because of the reason'],
        );
        QuestionOption::factory()->for($version, 'version')->create(['option_text_en' => 'Right option', 'display_order' => 1, 'is_correct' => true]);
        QuestionOption::factory()->for($version, 'version')->create(['option_text_en' => 'Wrong option', 'display_order' => 2, 'image_id' => $optionImage?->id]);
        $version->levels()->attach($this->level);
        $version->forceFill(['status' => ContentStatus::Published, 'published_at' => now()])->save();
        $question->forceFill(['published_version_id' => $version->id])->save();

        return $question->load('publishedVersion.options');
    }

    private function image(): QuestionMedia
    {
        $path = 'question-media/'.fake()->uuid().'.png';
        Storage::disk('local')->put($path, 'pixels');

        return QuestionMedia::create(['path' => $path, 'mime_type' => 'image/png', 'size' => 6, 'width' => 1, 'height' => 1, 'uploaded_by' => $this->student->id]);
    }
}
