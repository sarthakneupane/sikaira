<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'slug', 'description', 'status'])]
class Subject extends Model
{
    /** @use HasFactory<SubjectFactory> */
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

    public function examLevels(): BelongsToMany
    {
        return $this->belongsToMany(ExamLevel::class)->withPivot('display_order')->withTimestamps();
    }

    /**
     * Active and taught in at least one visible level.
     *
     * @param  Builder<Subject>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', ActiveStatus::Active)->whereHas('examLevels', fn ($level) => $level->visible());
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('display_order')->orderBy('id');
    }

    public function learningMaterials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class);
    }

    /**
     * Question versions filed here, including replaced ones.
     */
    public function questionVersions(): HasMany
    {
        return $this->hasMany(QuestionVersion::class);
    }
}
