<?php

namespace Database\Factories;

use App\Models\StudentProgress;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentProgress>
 */
class StudentProgressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'topic_id' => Topic::factory(),
            'completion_percentage' => 0,
        ];
    }
}
