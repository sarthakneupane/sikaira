<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * An uploaded question or option image on the private disk. Immutable once written.
 */
#[Fillable(['path', 'mime_type', 'size', 'width', 'height', 'uploaded_by'])]
#[Hidden(['path'])]
class QuestionMedia extends Model
{
    public function url(): string
    {
        return route('admin.question-media.show', $this);
    }
}
