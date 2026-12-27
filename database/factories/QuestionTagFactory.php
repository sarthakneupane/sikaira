<?php

namespace Database\Factories;

use App\Models\QuestionTag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestionTag>
 */
class QuestionTagFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $name = fake()->unique()->word(),
            'slug' => str($name)->slug(),
        ];
    }
}
