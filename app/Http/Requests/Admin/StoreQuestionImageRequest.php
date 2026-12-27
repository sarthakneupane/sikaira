<?php

namespace App\Http\Requests\Admin;

use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreQuestionImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Question::class) || $this->user()->can('questions.edit');
    }

    /**
     * No SVG: it can carry script.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'image' => [
                'required',
                File::types(['jpg', 'jpeg', 'png', 'webp'])->max(2048),
                Rule::dimensions()->maxWidth(3000)->maxHeight(3000),
            ],
        ];
    }
}
