<?php

namespace App\Models;

use App\Enums\QuestionAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One thing that happened to a question. Written by QuestionService, never changed afterwards.
 */
#[Fillable(['question_id', 'question_version_id', 'action', 'user_id', 'comment'])]
class QuestionHistory extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        $refuse = function (): never {
            throw new LogicException('Question history cannot be changed or deleted.');
        };

        static::updating($refuse);
        static::deleting($refuse);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['action' => QuestionAction::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class, 'question_version_id');
    }
}
