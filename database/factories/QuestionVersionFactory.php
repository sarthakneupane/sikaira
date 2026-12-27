<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Enums\Difficulty;
use App\Models\Question;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestionVersion>
 */
class QuestionVersionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'question_id' => Question::factory(),
            'version_number' => 1,
            'question_text_en' => fake()->sentence().'?',
            'explanation_en' => fake()->sentence(),
            'subject_id' => Subject::factory(),
            'difficulty' => Difficulty::Medium,
            'marks' => 1,
            'negative_marks' => 0.20,
            'status' => ContentStatus::Draft,
            'created_by' => User::factory(),
        ];
    }
}
