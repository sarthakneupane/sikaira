<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\AnswerPracticeRequest;
use App\Http\Resources\StudentQuestionResource;
use App\Models\PracticeAnswer;
use App\Services\Academic\StudentCatalogue;
use App\Services\Examination\PracticeQuestions;
use App\Services\Examination\PracticeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Untimed practice. The correct answer and explanation reach a page only after that
 * student has checked an answer.
 */
class PracticeController extends Controller
{
    public function __construct(private PracticeQuestions $questions) {}

    public function index(Request $request, StudentCatalogue $catalogue): View
    {
        // A first visit starts at the student's own level.
        $input = $request->query() === []
            ? ['level' => $catalogue->chosenLevel($request->user())?->id]
            : $request->query();

        ['filters' => $filters, 'choices' => $choices] = $this->questions->filters($input);

        return view('student.practice.index', [
            'filters' => $filters,
            'choices' => $choices,
            'questions' => $this->questions->filtered($filters)->with('publishedVersion')->orderBy('questions.id')->paginate(20),
        ]);
    }

    public function show(Request $request, int $question): View
    {
        $question = $this->questions->find($question);
        $version = $question->publishedVersion;
        $version->setRelation('question', $question);
        $filters = $this->questions->filters($request->query())['filters'];

        // Set only by the redirect after answering, and only good for the version still live.
        $result = PracticeAnswer::whereKey($request->session()->get('practice_answer'))
            ->where('user_id', $request->user()->id)
            ->where('question_version_id', $version->id)
            ->first();

        return view('student.practice.show', [
            'question' => (new StudentQuestionResource($version))->resolve(),
            'versionId' => $version->id,
            'subject' => $version->subject->name,
            'topic' => $version->topic?->name,
            'difficulty' => $version->difficulty->name,
            'filters' => $filters,
            'previous' => $this->questions->filtered($filters)->where('questions.id', '<', $question->id)->orderByDesc('questions.id')->value('questions.id'),
            'next' => $this->questions->filtered($filters)->where('questions.id', '>', $question->id)->orderBy('questions.id')->value('questions.id'),
            'result' => $result,
            'bookmarked' => $request->user()->bookmarks()->where('question_id', $question->id)->exists(),
            'correctOptionId' => $result ? $version->options->firstWhere('is_correct', true)?->id : null,
            'explanations' => $result ? array_filter(['ne' => $version->explanation_ne, 'en' => $version->explanation_en]) : [],
        ]);
    }

    public function answer(AnswerPracticeRequest $request, PracticeService $practice, int $question): RedirectResponse
    {
        $question = $this->questions->find($question);

        $answer = $practice->answer($request->user(), $question, $request->integer('version_id'), $request->integer('option_id'));

        return redirect()->route('student.practice.show', [$question->id, ...$request->query()])
            ->with('practice_answer', $answer->id);
    }
}
