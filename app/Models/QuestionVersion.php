<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\Difficulty;
use App\Models\Concerns\BelongsToSubjectTopic;
use Database\Factories\QuestionVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Locked from the moment it is published or rejected. These guards run on model events, so never
 * change versions or options with mass query updates.
 */
#[Fillable(['question_text_ne', 'question_text_en', 'explanation_ne', 'explanation_en', 'subject_id', 'chapter_id', 'topic_id', 'question_image_id', 'difficulty', 'marks', 'negative_marks'])]
class QuestionVersion extends Model
{
    /** @use HasFactory<QuestionVersionFactory> */
    use BelongsToSubjectTopic, HasFactory;

    protected static function booted(): void
    {
        $guard = function (QuestionVersion $version): void {
            if (in_array($version->getRawOriginal('status'), array_column(ContentStatus::closed(), 'value'), true)) {
                throw new LogicException('A published or rejected question version cannot be changed or deleted.');
            }
        };

        static::updating($guard);
        static::deleting($guard);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'difficulty' => Difficulty::class,
            'marks' => 'decimal:2',
            'negative_marks' => 'decimal:2',
            'published_at' => 'datetime',
        ];
    }

    /**
     * One line naming the question: Nepali if written, otherwise English.
     */
    public function preview(): string
    {
        return ($this->question_text_ne ?: $this->question_text_en) ?: 'No text yet';
    }

    /**
     * The live version and the one being worked on; replaced versions are history.
     *
     * @param  Builder<QuestionVersion>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNotIn('status', ContentStatus::closed())
            ->orWhereIn('id', Question::whereNotNull('published_version_id')->select('published_version_id')));
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function levels(): BelongsToMany
    {
        return $this->belongsToMany(ExamLevel::class, 'question_version_levels')->using(QuestionVersionLevel::class);
    }

    public function questionImage(): BelongsTo
    {
        return $this->belongsTo(QuestionMedia::class, 'question_image_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('display_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
