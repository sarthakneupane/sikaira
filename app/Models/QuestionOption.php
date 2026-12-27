<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Database\Factories\QuestionOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

// correct_key is derived from is_correct, so it must be hidden too.
#[Fillable(['option_text_ne', 'option_text_en', 'image_id', 'display_order', 'is_correct'])]
#[Hidden(['is_correct', 'correct_key'])]
class QuestionOption extends Model
{
    /** @use HasFactory<QuestionOptionFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        $guard = function (QuestionOption $option): void {
            $locked = QuestionVersion::whereKey([$option->question_version_id, $option->getOriginal('question_version_id')])
                ->whereIn('status', ContentStatus::closed())->exists();

            if ($locked) {
                throw new LogicException('Options of a published or rejected question version cannot be changed.');
            }
        };

        static::saving($guard);
        static::deleting($guard);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
        ];
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(QuestionMedia::class, 'image_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class, 'question_version_id');
    }
}
