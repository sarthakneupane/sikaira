<?php

namespace Tests\Feature;

use App\Http\Resources\StudentQuestionResource;
use App\Models\Bookmark;
use App\Models\ExamAttempt;
use App\Models\ExamLevel;
use App\Models\LearningMaterial;
use App\Models\MockExam;
use App\Models\MockExamQuestion;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\QuestionTag;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\Topic;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class DomainModelTest extends TestCase
{
    use RefreshDatabase;

    private function assertRejectedByDatabase(Closure $write): void
    {
        try {
            $write();
            $this->fail('The database accepted an invalid write.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_academic_hierarchy_relationships(): void
    {
        $topic = Topic::factory()->create();
        $subject = $topic->chapter->subject;

        $this->assertTrue($subject->chapters->first()->topics->first()->is($topic));
        $level = ExamLevel::factory()->create();
        $level->subjects()->attach($subject);

        $this->assertTrue($level->subjects->first()->is($subject));
        $this->assertTrue($subject->examLevels->first()->is($level));
        $this->assertTrue($level->examination->levels->first()->is($level));
    }

    public function test_question_options_and_tags(): void
    {
        $question = Question::factory()->published()->create();
        $tag = QuestionTag::factory()->create();
        $question->tags()->attach($tag);

        $version = $question->publishedVersion;
        $this->assertCount(4, $version->options);
        $this->assertTrue($version->options->first()->version->question->is($question));
        $this->assertTrue($tag->questions->first()->is($question));
        $this->assertRejectedByDatabase(fn () => $question->tags()->attach($tag));
    }

    public function test_answers_are_hidden_from_student_output(): void
    {
        $version = Question::factory()->published()->create()->publishedVersion;

        $payload = json_encode((new StudentQuestionResource($version->load('options', 'question')))->resolve());

        $this->assertStringNotContainsString('is_correct', $payload);
        $this->assertStringNotContainsString($version->explanation_en, $payload);
        $this->assertSame(['id'], array_values(array_intersect(['id', 'is_correct', 'correct_key'], array_keys(QuestionOption::firstOrFail()->toArray()))));
    }

    public function test_topic_must_belong_to_the_subject(): void
    {
        $this->expectException(InvalidArgumentException::class);

        QuestionVersion::factory()->create(['subject_id' => Subject::factory(), 'topic_id' => Topic::factory()]);
    }

    public function test_mock_exam_relationships_and_duplicate_questions(): void
    {
        $link = MockExamQuestion::factory()->create();
        $exam = $link->mockExam;

        $this->assertTrue($exam->questions->first()->is($link->question));
        $this->assertTrue($exam->examLevel->mockExams->first()->is($exam));
        $this->assertRejectedByDatabase(fn () => MockExamQuestion::factory()->create([
            'mock_exam_id' => $exam->id, 'question_id' => $link->question_id,
        ]));
    }

    public function test_only_one_open_attempt_per_student_and_exam(): void
    {
        $attempt = ExamAttempt::factory()->create();
        $same = ['user_id' => $attempt->user_id, 'mock_exam_id' => $attempt->mock_exam_id];

        $this->assertRejectedByDatabase(fn () => ExamAttempt::factory()->create($same));
    }

    public function test_a_bookmark_has_exactly_one_target_and_no_duplicates(): void
    {
        $bookmark = Bookmark::factory()->create();
        $material = LearningMaterial::factory()->create();

        $this->assertRejectedByDatabase(fn () => Bookmark::factory()->create(['learning_material_id' => $material->id]));
        $this->assertRejectedByDatabase(fn () => Bookmark::factory()->create(['question_id' => null]));
        $this->assertRejectedByDatabase(fn () => Bookmark::factory()->create([
            'user_id' => $bookmark->user_id, 'question_id' => $bookmark->question_id,
        ]));
    }

    public function test_used_records_cannot_be_hard_deleted(): void
    {
        $link = MockExamQuestion::factory()->create();

        $this->assertRejectedByDatabase(fn () => $link->question->forceDelete());
        $this->assertRejectedByDatabase(fn () => MockExam::findOrFail($link->mock_exam_id)->examLevel->delete());
    }
}
