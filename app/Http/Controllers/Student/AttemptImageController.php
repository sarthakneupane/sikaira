<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\QuestionMedia;
use App\Services\Examination\QuestionImageStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * An image as part of the student's own attempt: only from the exact question versions in it.
 */
class AttemptImageController extends Controller
{
    public function __invoke(Request $request, ExamAttempt $attempt, QuestionMedia $media, QuestionImageStore $images): StreamedResponse
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        $used = $attempt->answers()->whereHas('version', fn (Builder $version) => $version
            ->where(fn (Builder $query) => $query->where('question_image_id', $media->id)
                ->orWhereHas('options', fn (Builder $option) => $option->where('image_id', $media->id))))
            ->exists();

        abort_unless($used, 404);

        return $images->response($media);
    }
}
