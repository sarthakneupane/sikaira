<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\QuestionMedia;
use App\Services\Examination\PracticeQuestions;
use App\Services\Examination\QuestionImageStore;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * An image of a question that may be practised now: only from its live published version.
 */
class PracticeImageController extends Controller
{
    public function __invoke(PracticeQuestions $questions, QuestionImageStore $images, int $question, int $media): StreamedResponse
    {
        $version = $questions->find($question)->publishedVersion;

        abort_unless($version->options->pluck('image_id')->push($version->question_image_id)->containsStrict($media), 404);

        return $images->response(QuestionMedia::findOrFail($media));
    }
}
