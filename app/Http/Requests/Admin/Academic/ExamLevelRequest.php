<?php

namespace App\Http\Requests\Admin\Academic;

use App\Models\ExamLevel;
use Illuminate\Validation\Rule;

class ExamLevelRequest extends AcademicRequest
{
    protected function modelClass(): string
    {
        return ExamLevel::class;
    }

    protected function parentColumn(): ?string
    {
        return 'examination_id';
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'examination_id' => ['required', 'integer', Rule::exists('examinations', 'id')],
            'code' => $this->codeRules(),
            'display_order' => $this->orderRules(),
        ];
    }
}
