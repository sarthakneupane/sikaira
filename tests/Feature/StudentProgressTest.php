<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\RoleName;
use App\Models\Bookmark;
use App\Models\Chapter;
use App\Models\ExamLevel;
use App\Models\PracticeAnswer;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Services\Academic\StudentProgressService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentProgressTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    private User $student;

    private ExamLevel $level;

    private Subject $subject;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->student = $this->newStudent();
        $this->level = ExamLevel::factory()->create();
        $this->subject = Subject::factory()->create(['name' => 'Public Affairs']);
        $this->subject->examLevels()->attach($this->level);
        $this->topic = Topic::factory()->for(Chapter::factory()->for($this->subject))->create(['name' => 'Federalism']);
    }

    public function test_a_student_saves_and_removes_a_question(): void
    {
        $question = $this->question('Which one is saved?');

        $this->actingAs($this->student)->post("/student/bookmarks/questions/{$question->id}");
        $this->actingAs($this->student)->post("/student/bookmarks/questions/{$question->id}");

        $this->assertSame(1, $this->student->bookmarks()->count());
        $this->actingAs($this->student)->get('/student/bookmarks')->assertSee('Which one is saved?');

        $this->actingAs($this->student)->delete("/student/bookmarks/questions/{$question->id}");

        $this->assertSame(0, Bookmark::count());
    }

    public function test_a_withdrawn_question_keeps_no_wording_but_can_be_removed(): void
    {
        $question = $this->question('Withdrawn wording?');
        $this->student->bookmarks()->create(['question_id' => $question->id]);
        PracticeAnswer::factory()->for($this->student)->create(['question_id' => $question->id]);
        $question->forceFill(['archived_at' => now()])->save();

        foreach (['/student/bookmarks', '/student/progress'] as $url) {
            $this->actingAs($this->student)->get($url)->assertSee('no longer available')->assertDontSee('Withdrawn wording?');
        }

        $this->actingAs($this->student)->post("/student/bookmarks/questions/{$question->id}")->assertNotFound();
        $this->actingAs($this->student)->delete("/student/bookmarks/questions/{$question->id}");

        $this->assertSame(0, Bookmark::count());
    }

    public function test_bookmarks_and_progress_belong_to_one_student(): void
    {
        $question = $this->question('Someone else saved this?');
        $other = $this->newStudent();
        $other->bookmarks()->create(['question_id' => $question->id]);
        PracticeAnswer::factory()->for($other)->create(['question_id' => $question->id]);
        app(StudentProgressService::class)->markStudied($other, $this->topic);

        $this->actingAs($this->student)->get('/student/bookmarks')->assertDontSee('Someone else saved this?');
        $this->actingAs($this->student)->get('/student/progress')
            ->assertDontSee('Someone else saved this?')->assertDontSee('Federalism')->assertSee('No study recorded yet');
        $this->actingAs($this->student)->delete("/student/bookmarks/questions/{$question->id}");
        $this->actingAs($this->student)->delete("/student/topics/{$this->topic->id}/studied");

        $this->assertSame(1, $other->bookmarks()->count());
        $this->assertSame(1, $other->progress()->count());
    }

    public function test_saving_after_checking_keeps_the_answer_on_screen(): void
    {
        $question = $this->question('Stays revealed?');
        $answer = PracticeAnswer::factory()->for($this->student)->create(['question_id' => $question->id]);
        $foreign = PracticeAnswer::factory()->for($this->newStudent())->create(['question_id' => $question->id]);
        $page = "/student/practice/questions/{$question->id}";

        $this->actingAs($this->student)->from($page)->followingRedirects()
            ->post("/student/bookmarks/questions/{$question->id}", ['answer' => $answer->id])
            ->assertSee('Correct answer');
        $this->actingAs($this->student)->from($page)->followingRedirects()
            ->delete("/student/bookmarks/questions/{$question->id}", ['answer' => $foreign->id])
            ->assertDontSee('Correct answer');
    }

    public function test_a_topic_is_marked_studied_and_unmarked(): void
    {
        $this->actingAs($this->student)->post("/student/topics/{$this->topic->id}/studied")
            ->assertRedirect(route('student.topics.show', $this->topic));
        $this->actingAs($this->student)->post("/student/topics/{$this->topic->id}/studied");

        $this->assertSame(1, $this->student->progress()->whereNotNull('completed_at')->count());
        $this->actingAs($this->student)->get("/student/subjects/{$this->subject->id}")->assertSee('Studied:');
        $this->actingAs($this->student)->get('/student/progress')->assertSee('Federalism');

        $this->actingAs($this->student)->delete("/student/topics/{$this->topic->id}/studied");

        $this->assertSame(0, $this->student->progress()->count());
    }

    public function test_a_hidden_topic_cannot_be_marked(): void
    {
        $this->subject->forceFill(['status' => 'inactive'])->save();

        $this->actingAs($this->student)->post("/student/topics/{$this->topic->id}/studied")->assertNotFound();

        $this->assertSame(0, $this->student->progress()->count());
    }

    public function test_each_question_counts_once_by_its_latest_answer(): void
    {
        [$first, $second] = [$this->question('One?'), $this->question('Two?')];

        foreach ([[$first, false], [$first, true], [$second, false]] as [$question, $correct]) {
            PracticeAnswer::factory()->for($this->student)->create(['question_id' => $question->id, 'is_correct' => $correct]);
        }

        $summary = app(StudentProgressService::class)->practiceSummary($this->student);

        $this->assertSame([2, 1, 2], [$summary['answered'], $summary['correct'], $summary['today']]);
        $this->assertSame([['name' => 'Public Affairs', 'answered' => 2, 'correct' => 1]], $summary['subjects']->all());
    }

    public function test_today_starts_at_midnight_in_nepal(): void
    {
        $this->travelTo('2027-03-10 20:00:00'); // 01:45 on 11 March in Kathmandu.
        $question = $this->question('When?');

        PracticeAnswer::factory()->for($this->student)->create(['question_id' => $question->id, 'created_at' => '2027-03-10 17:00:00']);

        $this->assertSame(0, app(StudentProgressService::class)->practiceSummary($this->student)['today']);
    }

    private function newStudent(): User
    {
        return User::factory()->create()->assignRole(RoleName::Student->value);
    }

    private function question(string $text): Question
    {
        $question = Question::factory()->create();
        $version = QuestionVersion::factory()->for($question)->create(['question_text_en' => $text, 'subject_id' => $this->subject->id]);
        QuestionOption::factory()->for($version, 'version')->create(['display_order' => 1, 'is_correct' => true]);
        $version->levels()->attach($this->level);
        $version->forceFill(['status' => ContentStatus::Published, 'published_at' => now()])->save();
        $question->forceFill(['published_version_id' => $version->id])->save();

        return $question;
    }
}
