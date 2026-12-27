<?php

namespace Database\Factories;

use App\Models\QuestionOption;
use App\Models\QuestionVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestionOption>
 */
class QuestionOptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'question_version_id' => QuestionVersion::factory(),
            'option_text_en' => fake()->words(3, true),
            'is_correct' => false,
        ];
    }
}
