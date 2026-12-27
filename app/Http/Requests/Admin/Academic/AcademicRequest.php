<?php

namespace App\Http\Requests\Admin\Academic;

use App\Enums\ActiveStatus;
use App\Services\Academic\AcademicService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;

abstract class AcademicRequest extends FormRequest
{
    private ?Model $record = null;

    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    /** Column holding the parent, when names are unique only within it. */
    protected function parentColumn(): ?string
    {
        return null;
    }

    public function authorize(): bool
    {
        return $this->record()
            ? $this->user()->can('update', $this->record())
            : $this->user()->can('create', $this->modelClass());
    }

    public function record(): ?Model
    {
        $id = $this->route('id');

        return $id === null ? null : $this->record ??= $this->modelClass()::findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', $this->unique()],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(ActiveStatus::class)],
        ];
    }

    protected function unique(): Unique
    {
        $rule = Rule::unique((new ($this->modelClass()))->getTable())->ignore($this->record());
        $parent = $this->parentColumn();

        return $parent ? $rule->where($parent, $this->integer($parent)) : $rule;
    }

    /**
     * @return array<int, mixed>
     */
    protected function codeRules(): array
    {
        return ['nullable', 'string', 'max:30', 'alpha_dash', $this->unique()];
    }

    /**
     * @return array<int, mixed>
     */
    protected function orderRules(): array
    {
        return ['nullable', 'integer', 'min:0', 'max:100000'];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $parent = $this->parentColumn();

                if ($validator->errors()->isEmpty() && $parent && $this->record()
                    && $this->integer($parent) !== $this->record()->getAttribute($parent)
                    && app(AcademicService::class)->isPinned($this->record())) {
                    $validator->errors()->add($parent, 'This cannot be moved because content already refers to it.');
                }
            },
        ];
    }
}
