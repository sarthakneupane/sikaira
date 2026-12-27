<?php

namespace App\Http\Requests\Admin;

class UpdateMockExamRequest extends StoreMockExamRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('mockExam'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return parent::rules() + ['revision' => ['required', 'integer', 'min:0']];
    }
}
