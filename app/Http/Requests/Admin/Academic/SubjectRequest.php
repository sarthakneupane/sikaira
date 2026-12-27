<?php

namespace App\Http\Requests\Admin\Academic;

use App\Models\Subject;
use Illuminate\Validation\Rule;

class SubjectRequest extends AcademicRequest
{
    protected function modelClass(): string
    {
        return Subject::class;
    }

    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['levels' => []]);
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'code' => $this->codeRules(),
            'levels' => ['present', 'array'],
            'levels.*' => ['integer', 'distinct', Rule::exists('exam_levels', 'id')],
        ];
    }
}
