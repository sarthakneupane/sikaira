<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\QuestionVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'question_type' => QuestionType::SingleChoice,
            'created_by' => User::factory(),
        ];
    }

    /**
     * With a published version of four options, the first of which is correct.
     *
     * @param  array<string, int>  $placement
     */
    public function published(array $placement = []): static
    {
        return $this->afterCreating(function (Question $question) use ($placement): void {
            $version = QuestionVersion::factory()->for($question)->create(['created_by' => $question->created_by] + $placement);

            foreach (range(1, 4) as $order) {
                QuestionOption::factory()->for($version, 'version')->create(['display_order' => $order, 'is_correct' => $order === 1]);
            }

            $version->forceFill(['status' => ContentStatus::Published, 'published_at' => now()])->save();
            $question->forceFill(['published_version_id' => $version->id])->save();
        });
    }
}
