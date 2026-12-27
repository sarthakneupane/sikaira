<?php

namespace Database\Factories;

use App\Enums\ActiveStatus;
use App\Models\Examination;
use App\Models\ExamLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamLevel>
 */
class ExamLevelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'examination_id' => Examination::factory(),
            'name' => $name = fake()->unique()->words(3, true),
            'slug' => str($name)->slug(),
            'status' => ActiveStatus::Active,
        ];
    }
}
