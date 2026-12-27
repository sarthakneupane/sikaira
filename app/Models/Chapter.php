<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use Database\Factories\ChapterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['subject_id', 'name', 'slug', 'description', 'display_order', 'status'])]
class Chapter extends Model
{
    /** @use HasFactory<ChapterFactory> */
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

    /**
     * @param  Builder<Chapter>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', ActiveStatus::Active)->whereHas('subject', fn ($parent) => $parent->visible());
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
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

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class)->orderBy('display_order')->orderBy('id');
    }
}
