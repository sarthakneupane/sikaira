<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Database\Factories\MockExamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Write through MockExamService. Only a draft nobody has attempted may be changed.
 */
#[Fillable([
    'exam_level_id', 'title', 'slug', 'description', 'instructions_ne', 'instructions_en', 'duration_minutes',
    'question_count', 'total_marks', 'pass_marks', 'negative_marking_enabled', 'negative_marking_percent',
])]
class MockExam extends Model
{
    /** @use HasFactory<MockExamFactory> */
    use HasFactory, SoftDeletes;

    /**
     * So a newly created exam knows its revision without being reloaded.
     *
     * @var array<string, int>
     */
    protected $attributes = ['revision' => 0];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'total_marks' => 'decimal:2',
            'pass_marks' => 'decimal:2',
            'negative_marking_enabled' => 'boolean',
            'negative_marking_percent' => 'decimal:2',
            'question_count' => 'integer',
            'revision' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Published, for a level students can see. Archived exams are soft deleted, so never included.
     *
     * @param  Builder<MockExam>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', ContentStatus::Published)->whereHas('examLevel', fn (Builder $level) => $level->visible());
    }

    /**
     * Whether its settings and questions may still change.
     */
    public function isEditable(): bool
    {
        return $this->status === ContentStatus::Draft && ! $this->attempts()->exists();
    }

    public function examLevel(): BelongsTo
    {
        return $this->belongsTo(ExamLevel::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function examQuestions(): HasMany
    {
        return $this->hasMany(MockExamQuestion::class);
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'mock_exam_questions');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }
}
