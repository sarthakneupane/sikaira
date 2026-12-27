<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\ExamLevel;
use App\Models\MockExam;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MockExam>
 */
class MockExamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'exam_level_id' => ExamLevel::factory(),
            'title' => $title = fake()->unique()->sentence(3),
            'slug' => str($title)->slug(),
            'duration_minutes' => 45,
            'total_marks' => 100,
            'negative_marking_enabled' => true,
            'status' => ContentStatus::Published,
            'created_by' => User::factory(),
        ];
    }
}
