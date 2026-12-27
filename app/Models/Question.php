<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\QuestionState;
use App\Enums\QuestionType;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * The stable identity of a question. Wording, options, marks and academic placement live in versions.
 * Write through QuestionService.
 */
#[Fillable(['question_type'])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory, SoftDeletes;

    /**
     * So a newly created question knows its revision without being reloaded.
     *
     * @var array<string, int>
     */
    protected $attributes = ['revision' => 0];

    protected static function booted(): void
    {
        // Break the circular reference so an unused question can be hard deleted.
        static::forceDeleting(function (Question $question): void {
            $question->forceFill(['published_version_id' => null])->saveQuietly();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'question_type' => QuestionType::class,
            'archived_at' => 'datetime',
            'revision' => 'integer',
        ];
    }

    /**
     * Questions that may be put in front of a student.
     *
     * @param  Builder<Question>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->whereNotNull('published_version_id')->whereNull('archived_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(QuestionVersion::class);
    }

    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class, 'published_version_id');
    }

    /**
     * The newest version, whatever its status.
     */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(QuestionVersion::class)->ofMany('version_number', 'max');
    }

    /**
     * The unpublished version being worked on. The database allows at most one.
     */
    public function openVersion(): HasOne
    {
        return $this->hasOne(QuestionVersion::class)->whereNotIn('status', ContentStatus::closed());
    }

    public function state(): QuestionState
    {
        if ($this->published_version_id !== null) {
            return $this->openVersion ? QuestionState::PublishedWithDraft : QuestionState::Published;
        }

        if ($this->openVersion) {
            return $this->openVersion->status === ContentStatus::Review ? QuestionState::InReview : QuestionState::Draft;
        }

        return $this->latestVersion?->status === ContentStatus::Rejected ? QuestionState::Rejected : QuestionState::Draft;
    }

    /**
     * The query form of state().
     *
     * @param  Builder<Question>  $query
     */
    public function scopeInState(Builder $query, QuestionState $state): void
    {
        $open = fn (Builder $versions) => $versions->whereNotIn('status', ContentStatus::closed());
        $inReview = fn (Builder $versions) => $versions->where('status', ContentStatus::Review);
        $rejected = fn (Builder $versions) => $versions->where('status', ContentStatus::Rejected);

        match ($state) {
            // A rejected question stays so until someone starts a new draft.
            QuestionState::Draft => $query->whereNull('published_version_id')->whereDoesntHave('versions', $inReview)
                ->where(fn (Builder $query) => $query->whereHas('versions', $open)->orWhereDoesntHave('versions', $rejected)),
            QuestionState::Rejected => $query->whereNull('published_version_id')->whereDoesntHave('versions', $open)
                ->whereHas('versions', $rejected),
            QuestionState::InReview => $query->whereNull('published_version_id')->whereHas('versions', $inReview),
            QuestionState::Published => $query->whereNotNull('published_version_id')->whereDoesntHave('versions', $open),
            QuestionState::PublishedWithDraft => $query->whereNotNull('published_version_id')->whereHas('versions', $open),
        };
    }

    public function history(): HasMany
    {
        return $this->hasMany(QuestionHistory::class);
    }

    public function examEntries(): HasMany
    {
        return $this->hasMany(MockExamQuestion::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(QuestionTag::class, 'question_tag');
    }
}
