<?php

namespace Database\Factories;

use App\Enums\ActiveStatus;
use App\Models\Chapter;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Chapter>
 */
class ChapterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subject_id' => Subject::factory(),
            'name' => $name = fake()->unique()->words(3, true),
            'slug' => str($name)->slug(),
            'status' => ActiveStatus::Active,
        ];
    }
}
