<?php

namespace Database\Factories;

use App\Enums\ActiveStatus;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $name = fake()->unique()->words(3, true),
            'slug' => str($name)->slug(),
            'status' => ActiveStatus::Active,
        ];
    }
}
