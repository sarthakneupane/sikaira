<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A review outcome. "revision" proves the reviewer saw the current question.
 */
class ReviewQuestionRequest extends FormRequest
{
    /** The routes check the permission for each outcome. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'revision' => ['required', 'integer', 'min:0'],
            'comment' => [
                Rule::requiredIf(fn (): bool => $this->routeIs('admin.questions.send-back', 'admin.questions.reject')),
                'nullable', 'string', 'max:2000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['comment.required' => 'Say why, so the author knows what to do.'];
    }
}
