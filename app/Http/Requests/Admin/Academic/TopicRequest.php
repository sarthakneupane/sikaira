<?php

namespace App\Http\Requests\Admin\Academic;

use App\Models\Topic;
use Illuminate\Validation\Rule;

class TopicRequest extends AcademicRequest
{
    protected function modelClass(): string
    {
        return Topic::class;
    }

    protected function parentColumn(): ?string
    {
        return 'chapter_id';
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'chapter_id' => ['required', 'integer', Rule::exists('chapters', 'id')],
            'display_order' => $this->orderRules(),
        ];
    }
}
