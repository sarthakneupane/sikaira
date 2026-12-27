<?php

namespace App\Http\Resources;

use App\Enums\AttemptStatus;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptAnswer;
use App\Models\QuestionOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

/**
 * Answer review for a submitted attempt, built from the versions the student actually saw.
 * The caller must authorize "view" on the attempt first.
 *
 * @mixin ExamAttempt
 */
class AttemptReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($this->status !== AttemptStatus::Submitted) {
            throw new LogicException('Answers are only revealed after submission.');
        }

        $answers = $this->answers()->with('version.options')->orderBy('display_order')->get();

        return [
            'obtained_marks' => $this->obtained_marks,
            'pass_marks' => $this->pass_marks,
            'answers' => $answers->map(fn (ExamAttemptAnswer $answer): array => [
                'question_id' => $answer->question_id,
                'question_text_ne' => $answer->version->question_text_ne,
                'question_text_en' => $answer->version->question_text_en,
                'explanation_ne' => $answer->version->explanation_ne,
                'explanation_en' => $answer->version->explanation_en,
                'question_image_id' => $answer->version->question_image_id,
                'question_image_url' => $this->imageUrl($answer->version->question_image_id),
                'selected_option_id' => $answer->selected_option_id,
                'is_correct' => $answer->is_correct,
                'marks' => $answer->marks,
                'negative_marks' => $answer->negative_marks,
                'obtained_marks' => $answer->obtained_marks,
                'options' => $answer->version->options->map(fn (QuestionOption $option): array => [
                    'id' => $option->id,
                    'option_text_ne' => $option->option_text_ne,
                    'option_text_en' => $option->option_text_en,
                    'image_id' => $option->image_id,
                    'image_url' => $this->imageUrl($option->image_id),
                    'is_correct' => $option->is_correct,
                ])->all(),
            ])->all(),
        ];
    }

    /**
     * Served through the attempt, which checks the owner. The storage path is never exposed.
     */
    private function imageUrl(?int $media): ?string
    {
        return $media ? route('student.attempts.image', [$this->resource, $media]) : null;
    }
}
