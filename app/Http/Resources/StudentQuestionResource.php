<?php

namespace App\Http\Resources;

use App\Models\QuestionOption;
use App\Models\QuestionVersion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The only shape in which a question may reach a student before submission:
 * no correct flags and no explanation.
 *
 * @mixin QuestionVersion
 */
class StudentQuestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->question_id,
            'question_text_ne' => $this->question_text_ne,
            'question_text_en' => $this->question_text_en,
            'question_image_id' => $this->question_image_id,
            'question_type' => $this->question->question_type->value,
            'options' => $this->options
                ->map(fn (QuestionOption $option): array => [
                    'id' => $option->id,
                    'option_text_ne' => $option->option_text_ne,
                    'option_text_en' => $option->option_text_en,
                    'image_id' => $option->image_id,
                ])
                ->all(),
        ];
    }
}
