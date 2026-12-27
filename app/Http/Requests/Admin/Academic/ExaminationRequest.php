<?php

namespace App\Http\Requests\Admin\Academic;

use App\Models\Examination;

class ExaminationRequest extends AcademicRequest
{
    protected function modelClass(): string
    {
        return Examination::class;
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'code' => $this->codeRules(),
            'organization' => ['nullable', 'string', 'max:255'],
            'display_order' => $this->orderRules(),
        ];
    }
}
