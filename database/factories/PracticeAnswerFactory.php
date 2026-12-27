<?php

namespace Database\Factories;

use App\Models\PracticeAnswer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PracticeAnswer>
 */
class PracticeAnswerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'question_id' => Question::factory()->published(),
            'question_version_id' => fn (array $attributes) => Question::findOrFail($attributes['question_id'])->published_version_id,
            'selected_option_id' => fn (array $attributes) => Question::findOrFail($attributes['question_id'])->publishedVersion->options->firstOrFail()->id,
            'is_correct' => true,
        ];
    }
}
