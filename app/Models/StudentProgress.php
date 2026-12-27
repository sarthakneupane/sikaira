<?php

namespace App\Models;

use Database\Factories\StudentProgressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['topic_id', 'completion_percentage', 'completed_at'])]
class StudentProgress extends Model
{
    /** @use HasFactory<StudentProgressFactory> */
    use HasFactory;

    protected $table = 'student_progress';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completion_percentage' => 'decimal:2',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }
}
