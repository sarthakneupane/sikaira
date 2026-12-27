<?php

namespace App\Http\Requests\Admin;

use App\Enums\Difficulty;
use App\Enums\QuestionType;
use App\Models\Chapter;
use App\Models\Question;
use App\Models\Topic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Rules for a draft. A draft may be incomplete; QuestionService enforces what every draft needs
 * (wording, a subject, a level) and completeness before review and publication.
 */
class StoreQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Question::class);
    }

    protected function prepareForValidation(): void
    {
        // A form with every option removed sends no "options" key at all.
        if (! $this->has('options')) {
            $this->merge(['options' => []]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')],
            'level_ids' => ['required', 'array', 'min:1'],
            'level_ids.*' => ['integer', Rule::exists('exam_levels', 'id')],
            'chapter_id' => ['nullable', 'integer', Rule::exists('chapters', 'id')],
            'topic_id' => ['nullable', 'integer', Rule::exists('topics', 'id')],
            'question_type' => ['required', Rule::enum(QuestionType::class)],
            'question_text_ne' => ['nullable', 'string', 'max:10000'],
            'question_text_en' => ['nullable', 'string', 'max:10000'],
            'explanation_ne' => ['nullable', 'string', 'max:10000'],
            'explanation_en' => ['nullable', 'string', 'max:10000'],
            'question_image_id' => ['nullable', 'integer', Rule::exists('question_media', 'id')],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'marks' => ['required', 'numeric', 'gt:0', 'max:999'],
            'negative_marks' => ['required', 'numeric', 'min:0', 'lte:marks'],
            'options' => ['present', 'array', 'max:10'],
            'options.*.option_text_ne' => ['nullable', 'string', 'max:2000'],
            'options.*.option_text_en' => ['nullable', 'string', 'max:2000'],
            'options.*.image_id' => ['nullable', 'integer', Rule::exists('question_media', 'id')],
            'options.*.is_correct' => ['required', 'boolean'],
            'tags' => ['sometimes', 'nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:50'],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (blank($this->input('question_text_ne')) && blank($this->input('question_text_en'))) {
                    $validator->errors()->add('question_text_ne', 'Write the question in Nepali, English or both.');
                }

                if (collect($this->input('options'))->filter(fn (array $option): bool => (bool) $option['is_correct'])->count() > 1) {
                    $validator->errors()->add('options', 'Only one option can be correct.');
                }

                if ($this->filled('chapter_id') && ! Chapter::whereKey($this->integer('chapter_id'))
                    ->where('subject_id', $this->integer('subject_id'))->exists()) {
                    $validator->errors()->add('chapter_id', 'The chapter does not belong to the selected subject.');
                }

                if ($this->filled('topic_id') && ! Topic::whereKey($this->integer('topic_id'))
                    ->whereRelation('chapter', 'subject_id', $this->integer('subject_id'))
                    ->when($this->filled('chapter_id'), fn ($query) => $query->where('chapter_id', $this->integer('chapter_id')))->exists()) {
                    $validator->errors()->add('topic_id', 'The topic does not belong to the selected subject and chapter.');
                }
            },
        ];
    }
}
