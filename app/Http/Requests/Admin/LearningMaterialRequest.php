<?php

namespace App\Http\Requests\Admin;

use App\Models\Chapter;
use App\Models\LearningMaterial;
use App\Models\Subject;
use App\Models\Topic;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rules\File;

/**
 * "placement" is one choice of subject, chapter or topic, written "subject:1", "chapter:2" or "topic:3".
 */
class LearningMaterialRequest extends FormRequest
{
    /**
     * The largest upload that will work: our limit, or PHP's if that is lower.
     */
    public static function maxKilobytes(): int
    {
        return (int) min(config('sikaira.materials.max_kilobytes'), UploadedFile::getMaxFilesize() / 1024);
    }

    public function authorize(): bool
    {
        $material = $this->route('material');

        return $material ? $this->user()->can('update', $material) : $this->user()->can('create', LearningMaterial::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'placement' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if ($this->placement((string) $value) === null) {
                    $fail('Choose a subject, chapter or topic from the list.');
                }
            }],
            'description' => ['nullable', 'string', 'max:2000'],
            'content' => ['nullable', 'string', 'max:100000'],
            'file' => ['nullable', File::types(['pdf'])->extensions(['pdf'])->max(self::maxKilobytes())],
            'remove_file' => ['nullable', 'boolean'],
        ];
    }

    /**
     * The columns to write.
     *
     * @return array<string, mixed>
     */
    public function attributesToSave(): array
    {
        return [
            ...$this->safe()->only(['title', 'description', 'content']),
            ...$this->placement((string) $this->validated('placement')),
        ];
    }

    /**
     * @return array{subject_id: int, chapter_id: int|null, topic_id: int|null}|null
     */
    private function placement(string $value): ?array
    {
        [$kind, $id] = array_pad(explode(':', $value, 2), 2, '');

        $record = match ($kind) {
            'subject' => Subject::find((int) $id),
            'chapter' => Chapter::find((int) $id),
            'topic' => Topic::with('chapter')->find((int) $id),
            default => null,
        };

        return match (true) {
            $record instanceof Subject => ['subject_id' => $record->id, 'chapter_id' => null, 'topic_id' => null],
            $record instanceof Chapter => ['subject_id' => $record->subject_id, 'chapter_id' => $record->id, 'topic_id' => null],
            $record instanceof Topic => ['subject_id' => $record->chapter->subject_id, 'chapter_id' => $record->chapter_id, 'topic_id' => $record->id],
            default => null,
        };
    }
}
