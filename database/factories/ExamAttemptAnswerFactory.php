<?php

namespace Database\Factories;

use App\Models\ExamAttempt;
use App\Models\ExamAttemptAnswer;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamAttemptAnswer>
 */
class ExamAttemptAnswerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'exam_attempt_id' => ExamAttempt::factory(),
            'question_id' => Question::factory()->published(),
            'question_version_id' => fn (array $attributes) => Question::findOrFail($attributes['question_id'])->published_version_id,
            'marks' => 1,
        ];
    }
}
