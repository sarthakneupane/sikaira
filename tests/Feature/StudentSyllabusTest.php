<?php

namespace Tests\Feature;

use App\Enums\ActiveStatus;
use App\Enums\ContentStatus;
use App\Enums\RoleName;
use App\Models\Chapter;
use App\Models\Examination;
use App\Models\ExamLevel;
use App\Models\MockExam;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudentSyllabusTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    private User $student;

    private Examination $examination;

    private ExamLevel $level;

    private Subject $subject;

    private Chapter $chapter;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->student = User::factory()->create()->assignRole(RoleName::Student->value);
        $this->examination = Examination::factory()->create(['name' => 'Officer Exam']);
        $this->level = ExamLevel::factory()->for($this->examination)->create(['name' => 'First Stage']);
        $this->subject = Subject::factory()->create(['name' => 'Public Affairs']);
        $this->subject->examLevels()->attach($this->level);
        $this->chapter = Chapter::factory()->for($this->subject)->create(['name' => 'Governance']);
        $this->topic = Topic::factory()->for($this->chapter)->create(['name' => 'Federalism', 'display_order' => 1]);
    }

    public function test_a_student_browses_from_examination_down_to_topic(): void
    {
        $this->actingAs($this->student);

        $this->get('/student/examinations')->assertOk()->assertSee('Officer Exam');
        $this->get("/student/examinations/{$this->examination->id}")->assertOk()
            ->assertSeeInOrder(['First Stage', 'Public Affairs', '1 chapter', '1 topic']);
        $this->get("/student/subjects/{$this->subject->id}")->assertOk()->assertSeeInOrder(['Governance', 'Federalism']);
        $this->get("/student/topics/{$this->topic->id}")->assertOk()->assertSee('no practice questions');

        $this->assertSame($this->topic->id, $this->student->studentProfile()->value('last_topic_id'));
    }

    public function test_a_topic_links_to_its_neighbours(): void
    {
        $next = Topic::factory()->for($this->chapter)->create(['display_order' => 2]);

        $this->actingAs($this->student)->get("/student/topics/{$this->topic->id}")
            ->assertSee(route('student.topics.show', $next))->assertDontSee('Previous topic');
        $this->actingAs($this->student)->get("/student/topics/{$next->id}")
            ->assertSee(route('student.topics.show', $this->topic))->assertDontSee('Next topic');
    }

    public function test_subjects_follow_the_chosen_level(): void
    {
        $this->actingAs($this->student)->get('/student/subjects')
            ->assertSee('Choose your examination')->assertDontSee('Public Affairs');

        $this->student->studentProfile()->create(['preferred_exam_level_id' => $this->level->id]);

        $this->actingAs($this->student->fresh())->get('/student/subjects')->assertSee('Public Affairs');
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function inactiveRecords(): array
    {
        return [
            'examination' => ['examination', ['examinations', 'subjects', 'topics']],
            'level' => ['level', ['subjects', 'topics']],
            'subject' => ['subject', ['subjects', 'topics']],
            'chapter' => ['chapter', ['topics']],
            'topic' => ['topic', ['topics']],
        ];
    }

    /**
     * @param  list<string>  $hidden
     */
    #[DataProvider('inactiveRecords')]
    public function test_an_inactive_record_hides_everything_below_it(string $record, array $hidden): void
    {
        $this->{$record}->forceFill(['status' => ActiveStatus::Inactive])->save();
        $ids = ['examinations' => $this->examination->id, 'subjects' => $this->subject->id, 'topics' => $this->topic->id];

        foreach ($hidden as $page) {
            $this->actingAs($this->student)->get("/student/{$page}/{$ids[$page]}")->assertNotFound();
        }
    }

    public function test_only_published_mock_examinations_are_offered(): void
    {
        $published = $this->mockExam('Open paper', ContentStatus::Published);
        $hidden = [
            $this->mockExam('Draft paper', ContentStatus::Draft),
            tap($this->mockExam('Archived paper', ContentStatus::Published))->delete(),
        ];

        foreach (['/student/mock-exams', "/student/examinations/{$this->examination->id}"] as $url) {
            $this->actingAs($this->student)->get($url)
                ->assertSee('Open paper')->assertDontSee('Draft paper')->assertDontSee('Archived paper');
        }

        $this->actingAs($this->student)->get("/student/mock-exams/{$published->id}")->assertOk();

        foreach ($hidden as $exam) {
            $this->actingAs($this->student)->get("/student/mock-exams/{$exam->id}")->assertNotFound();
        }
    }

    public function test_a_mock_examination_of_a_hidden_level_is_not_found(): void
    {
        $exam = $this->mockExam('Open paper', ContentStatus::Published);
        $this->level->forceFill(['status' => ActiveStatus::Inactive])->save();

        $this->actingAs($this->student)->get("/student/mock-exams/{$exam->id}")->assertNotFound();
    }

    public function test_the_rules_of_a_mock_examination_are_shown(): void
    {
        $exam = $this->mockExam('Open paper', ContentStatus::Published);
        $exam->forceFill(['negative_marking_percent' => 20, 'pass_marks' => 40, 'instructions_en' => '<b>Use black ink</b>'])->save();

        $this->actingAs($this->student)->get("/student/mock-exams/{$exam->id}")
            ->assertSee('45 minutes')->assertSee('20% of the marks')->assertSee('<b>Use black ink</b>');
    }

    private function mockExam(string $title, ContentStatus $status): MockExam
    {
        return MockExam::factory()->for($this->level, 'examLevel')->create(['title' => $title, 'status' => $status]);
    }
}
