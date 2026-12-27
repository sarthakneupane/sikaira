<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class AnswerPracticeRequest extends FormRequest
{
    /**
     * Whether the values fit the question is checked by PracticeService.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'version_id' => ['required', 'integer'],
            'option_id' => ['required', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['option_id.required' => 'Choose an answer first.'];
    }
}
