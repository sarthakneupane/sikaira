<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use Database\Factories\ExamLevelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['examination_id', 'name', 'code', 'slug', 'description', 'status', 'display_order'])]
class ExamLevel extends Model
{
    /** @use HasFactory<ExamLevelFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ActiveStatus::class,
        ];
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class)->withPivot('display_order')->withTimestamps()
            ->orderByPivot('display_order')->orderBy('subjects.id');
    }

    /**
     * Active, under an active examination.
     *
     * @param  Builder<ExamLevel>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', ActiveStatus::Active)->whereHas('examination', fn ($parent) => $parent->visible());
    }

    public function questionVersions(): BelongsToMany
    {
        return $this->belongsToMany(QuestionVersion::class, 'question_version_levels');
    }

    public function mockExams(): HasMany
    {
        return $this->hasMany(MockExam::class);
    }
}
