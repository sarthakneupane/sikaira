<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewQuestionRequest;
use App\Models\Question;
use App\Services\Examination\QuestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class QuestionReviewController extends Controller
{
    public function __construct(private QuestionService $questions) {}

    public function show(Question $question): View
    {
        $relations = ['options.image', 'questionImage', 'subject', 'chapter', 'topic', 'levels.examination', 'creator'];
        $question->load(['creator', 'openVersion', 'history.user', 'history.version']);

        return view('admin.questions.review', [
            'question' => $question,
            'submitted' => $question->versions()->with($relations)->where('status', ContentStatus::Review)->first(),
            'live' => $question->publishedVersion()->with($relations)->first(),
            'examCount' => $question->examEntries()->count(),
        ]);
    }

    public function approve(ReviewQuestionRequest $request, Question $question): RedirectResponse
    {
        $this->questions->publish($question, $request->user(), $request->integer('revision'), $request->input('comment'));

        return $this->done('Question approved and published.');
    }

    public function sendBack(ReviewQuestionRequest $request, Question $question): RedirectResponse
    {
        $this->questions->sendBack($question, $request->user(), (string) $request->input('comment'), $request->integer('revision'));

        return $this->done('Sent back to the author.');
    }

    public function reject(ReviewQuestionRequest $request, Question $question): RedirectResponse
    {
        $this->questions->reject($question, $request->user(), (string) $request->input('comment'), $request->integer('revision'));

        return $this->done('Version rejected.');
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('admin.questions.reviews')->with('status', $message);
    }
}
