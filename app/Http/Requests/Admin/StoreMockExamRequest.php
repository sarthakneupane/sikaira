<?php

namespace App\Http\Requests\Admin;

use App\Models\MockExam;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Settings of a draft mock exam. Whether its questions match them is checked at publication.
 */
class StoreMockExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', MockExam::class);
    }

    protected function prepareForValidation(): void
    {
        // An unticked checkbox sends nothing.
        $this->merge(['negative_marking_enabled' => $this->boolean('negative_marking_enabled')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'exam_level_id' => ['required', 'integer', Rule::exists('exam_levels', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'instructions_ne' => ['nullable', 'string', 'max:10000'],
            'instructions_en' => ['nullable', 'string', 'max:10000'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'question_count' => ['required', 'integer', 'min:1', 'max:500'],
            'total_marks' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999'],
            'pass_marks' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'lte:total_marks'],
            'negative_marking_enabled' => ['required', 'boolean'],
            'negative_marking_percent' => ['nullable', 'required_if_accepted:negative_marking_enabled', 'numeric', 'decimal:0,2', 'gt:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'exam_level_id' => 'level',
            'duration_minutes' => 'duration',
            'question_count' => 'number of questions',
            'instructions_ne' => 'Nepali instructions',
            'instructions_en' => 'English instructions',
            'negative_marking_percent' => 'deduction',
        ];
    }
}
