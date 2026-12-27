<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\RoleName;
use App\Models\Chapter;
use App\Models\ExamLevel;
use App\Models\LearningMaterial;
use App\Models\MockExam;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    private User $student;

    private ExamLevel $level;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->student = User::factory()->create()->assignRole(RoleName::Student->value);
        $this->level = ExamLevel::factory()->create();
        $subject = Subject::factory()->create();
        $subject->examLevels()->attach($this->level);
        $this->topic = Topic::factory()->for(Chapter::factory()->for($subject))->create(['name' => 'Federalism']);
    }

    public function test_a_new_student_sees_no_invented_activity(): void
    {
        $this->actingAs($this->student)->get('/student')->assertOk()
            ->assertSee('Choose your examination')
            ->assertDontSee('Continue studying')->assertDontSee('Recent answers')->assertDontSee('Mock examinations</h2>', false);
    }

    public function test_it_offers_the_last_topic_and_what_belongs_to_the_chosen_level(): void
    {
        $this->student->studentProfile()->create(['preferred_exam_level_id' => $this->level->id, 'last_topic_id' => $this->topic->id]);
        MockExam::factory()->for($this->level, 'examLevel')->create(['title' => 'Our paper']);
        MockExam::factory()->for($this->level, 'examLevel')->create(['title' => 'Draft paper', 'status' => ContentStatus::Draft]);
        MockExam::factory()->create(['title' => 'Other level paper']);
        $this->material('Our note', $this->topic->chapter->subject);
        $elsewhere = Subject::factory()->create();
        $elsewhere->examLevels()->attach(ExamLevel::factory()->create());
        $this->material('Other level note', $elsewhere);

        $this->actingAs($this->student)->get('/student')
            ->assertSee('Continue studying')->assertSee('Federalism')
            ->assertSee('Our paper')->assertSee('Our note')
            ->assertDontSee('Draft paper')->assertDontSee('Other level paper')->assertDontSee('Other level note');
    }

    public function test_a_hidden_last_topic_is_not_offered(): void
    {
        $this->student->studentProfile()->create(['last_topic_id' => $this->topic->id]);
        $this->topic->forceFill(['status' => 'inactive'])->save();

        $this->actingAs($this->student)->get('/student')->assertDontSee('Continue studying')->assertDontSee('Federalism');
    }

    private function material(string $title, Subject $subject): void
    {
        LearningMaterial::factory()->for($subject)->create(['title' => $title])
            ->forceFill(['status' => ContentStatus::Published, 'published_at' => now()])->save();
    }
}
