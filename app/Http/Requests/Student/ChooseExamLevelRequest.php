<?php

namespace App\Http\Requests\Student;

use App\Models\ExamLevel;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ChooseExamLevelRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'exam_level_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                if (! ExamLevel::visible()->whereKey($value)->exists()) {
                    $fail('Choose an examination level from the list.');
                }
            }],
        ];
    }
}
