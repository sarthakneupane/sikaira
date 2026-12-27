<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\LearningMaterial;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningMaterial>
 */
class LearningMaterialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subject_id' => Subject::factory(),
            'title' => $title = fake()->unique()->sentence(3),
            'slug' => str($title)->slug(),
            'content' => fake()->paragraph(),
            'status' => ContentStatus::Draft,
            'created_by' => User::factory(),
        ];
    }
}
