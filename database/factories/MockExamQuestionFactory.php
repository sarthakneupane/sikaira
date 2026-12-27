<?php

namespace Database\Factories;

use App\Models\MockExam;
use App\Models\MockExamQuestion;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MockExamQuestion>
 */
class MockExamQuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'mock_exam_id' => MockExam::factory(),
            'question_id' => Question::factory()->published(),
            'marks' => 1,
            'negative_marks' => 0.20,
        ];
    }
}
