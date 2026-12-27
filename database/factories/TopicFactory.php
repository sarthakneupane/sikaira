<?php

namespace Database\Factories;

use App\Enums\ActiveStatus;
use App\Models\Chapter;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Topic>
 */
class TopicFactory extends Factory
{
    public function definition(): array
    {
        return [
            'chapter_id' => Chapter::factory(),
            'name' => $name = fake()->unique()->words(3, true),
            'slug' => str($name)->slug(),
            'status' => ActiveStatus::Active,
        ];
    }
}
