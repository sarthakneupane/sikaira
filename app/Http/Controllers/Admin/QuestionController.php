<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreQuestionRequest;
use App\Http\Requests\Admin\UpdateQuestionRequest;
use App\Models\Question;
use App\Services\Examination\QuestionEditorData;
use App\Services\Examination\QuestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function __construct(private QuestionService $questions) {}

    public function create(Request $request, QuestionEditorData $editor): View
    {
        return view('admin.questions.edit', $editor->for(null, $request->old()));
    }

    public function edit(Request $request, Question $question, QuestionEditorData $editor): View
    {
        return view('admin.questions.edit', $editor->for($question, $request->old()));
    }

    public function store(StoreQuestionRequest $request): RedirectResponse
    {
        abort_if($this->wantsReview($request) && ! $request->user()->can('questions.submit'), 403);

        $question = $this->questions->create($request->user(), $request->validated());

        return $this->afterSave($request, $question, 0);
    }

    public function update(UpdateQuestionRequest $request, Question $question): RedirectResponse
    {
        if ($this->wantsReview($request)) {
            Gate::authorize('submit', $question);
        }

        $this->questions->update($question, $request->user(), $request->validated());

        return $this->afterSave($request, $question, $request->integer('revision') + 1);
    }

    public function submit(Request $request, Question $question): RedirectResponse
    {
        $this->questions->submitForReview($question, $request->filled('revision') ? $request->integer('revision') : null, $request->user());

        return redirect()->route('admin.questions.show', $question)->with('status', 'Question submitted for review.');
    }

    private function wantsReview(Request $request): bool
    {
        return $request->input('intent') === 'review';
    }

    /**
     * The draft is already saved, so failing the review checks must not lose it.
     */
    private function afterSave(Request $request, Question $question, int $revision): RedirectResponse
    {
        $editor = redirect()->route('admin.questions.edit', $question);

        if (! $this->wantsReview($request)) {
            return $editor->with('status', 'Draft saved.');
        }

        try {
            $this->questions->submitForReview($question, $revision, $request->user());
        } catch (ValidationException $exception) {
            return $editor->with('status', 'Draft saved, but not submitted.')->withErrors($exception->errors());
        }

        return redirect()->route('admin.questions.show', $question)->with('status', 'Question submitted for review.');
    }
}
