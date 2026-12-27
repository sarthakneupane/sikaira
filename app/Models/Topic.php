<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use Database\Factories\TopicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['chapter_id', 'name', 'slug', 'description', 'display_order', 'status'])]
class Topic extends Model
{
    /** @use HasFactory<TopicFactory> */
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
     * @param  Builder<Topic>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', ActiveStatus::Active)->whereHas('chapter', fn ($parent) => $parent->visible());
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(StudentProgress::class);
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
