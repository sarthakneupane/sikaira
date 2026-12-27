<?php

namespace App\Http\Requests\Admin;

class UpdateQuestionRequest extends StoreQuestionRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('question'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return parent::rules() + ['revision' => ['required', 'integer', 'min:0']];
    }
}
