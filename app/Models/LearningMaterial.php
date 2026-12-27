<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use App\Enums\ContentStatus;
use App\Models\Concerns\BelongsToSubjectTopic;
use Database\Factories\LearningMaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['topic_id', 'subject_id', 'chapter_id', 'title', 'slug', 'description', 'content', 'file_path', 'file_name', 'file_type', 'file_size'])]
class LearningMaterial extends Model
{
    /** @use HasFactory<LearningMaterialFactory> */
    use BelongsToSubjectTopic, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /**
     * Published, and nothing above it is inactive. Archived materials are soft deleted.
     *
     * @param  Builder<LearningMaterial>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', ContentStatus::Published)
            ->whereHas('subject', fn (Builder $subject) => $subject->visible())
            ->where(fn (Builder $query) => $query->whereNull('chapter_id')
                ->orWhereHas('chapter', fn (Builder $chapter) => $chapter->where('status', ActiveStatus::Active)))
            ->where(fn (Builder $query) => $query->whereNull('topic_id')
                ->orWhereHas('topic', fn (Builder $topic) => $topic->where('status', ActiveStatus::Active)));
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
