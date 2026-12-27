<?php

namespace Database\Factories;

use App\Enums\ActiveStatus;
use App\Models\Examination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Examination>
 */
class ExaminationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $name = fake()->unique()->words(2, true),
            'slug' => str($name)->slug(),
            'status' => ActiveStatus::Active,
        ];
    }
}
