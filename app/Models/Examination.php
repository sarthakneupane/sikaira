<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use Database\Factories\ExaminationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'slug', 'description', 'organization', 'status', 'display_order'])]
class Examination extends Model
{
    /** @use HasFactory<ExaminationFactory> */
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

    public function levels(): HasMany
    {
        return $this->hasMany(ExamLevel::class)->orderBy('display_order')->orderBy('id');
    }

    /**
     * @param  Builder<Examination>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', ActiveStatus::Active);
    }
}
