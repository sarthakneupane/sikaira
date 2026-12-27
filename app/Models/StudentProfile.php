<?php

namespace App\Models;

use Database\Factories\StudentProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['phone', 'profile_image', 'date_of_birth', 'preferred_exam_level_id', 'last_topic_id'])]
class StudentProfile extends Model
{
    /** @use HasFactory<StudentProfileFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    public function preferredExamLevel(): BelongsTo
    {
        return $this->belongsTo(ExamLevel::class, 'preferred_exam_level_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
