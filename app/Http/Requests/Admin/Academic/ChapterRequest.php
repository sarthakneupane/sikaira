<?php

namespace App\Http\Requests\Admin\Academic;

use App\Models\Chapter;
use Illuminate\Validation\Rule;

class ChapterRequest extends AcademicRequest
{
    protected function modelClass(): string
    {
        return Chapter::class;
    }

    protected function parentColumn(): ?string
    {
        return 'subject_id';
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')],
            'display_order' => $this->orderRules(),
        ];
    }
}
