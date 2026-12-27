<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Database\Factories\MockExamQuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * A question as one mock exam uses it: an exact published version, which publishing a newer
 * one does not change.
 */
#[Fillable(['mock_exam_id', 'question_id', 'question_version_id', 'display_order', 'marks', 'negative_marks'])]
class MockExamQuestion extends Model
{
    /** @use HasFactory<MockExamQuestionFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (MockExamQuestion $entry): void {
            $added = ! $entry->exists || $entry->isDirty('question_id');

            if (! $added && ! $entry->isDirty('question_version_id')) {
                return;
            }

            $question = Question::withTrashed()->findOrFail($entry->question_id);

            if ($added && ($question->archived_at !== null || $question->trashed())) {
                throw ValidationException::withMessages(['question_id' => 'An archived question cannot be added to a mock exam.']);
            }

            // The live version unless one was chosen.
            if ($added && ! $entry->isDirty('question_version_id')) {
                $entry->question_version_id = $question->published_version_id;
            }

            $entry->question_version_id ??= $question->published_version_id;

            $published = $question->versions()->whereKey($entry->question_version_id)
                ->where('status', ContentStatus::Published)->exists();

            if (! $published) {
                throw ValidationException::withMessages(['question_id' => 'Only a published version of the question can be used.']);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2',
            'negative_marks' => 'decimal:2',
        ];
    }

    public function mockExam(): BelongsTo
    {
        return $this->belongsTo(MockExam::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class, 'question_version_id');
    }
}
