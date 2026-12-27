<?php

namespace Database\Factories;

use App\Enums\AttemptStatus;
use App\Models\ExamAttempt;
use App\Models\MockExam;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamAttempt>
 */
class ExamAttemptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'mock_exam_id' => MockExam::factory(),
            'started_at' => now(),
            'status' => AttemptStatus::InProgress,
            'duration_minutes' => 45,
        ];
    }
}
