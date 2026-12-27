<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Services\Examination\QuestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QuestionArchiveController extends Controller
{
    public function __construct(private QuestionService $questions) {}

    public function store(Request $request, Question $question): RedirectResponse
    {
        $this->questions->archive($question, $request->user(), $this->revision($request));

        return redirect()->route('admin.questions.show', $question)->with('status', 'Question archived.');
    }

    public function destroy(Request $request, Question $question): RedirectResponse
    {
        $this->questions->restore($question, $request->user(), $this->revision($request));

        return redirect()->route('admin.questions.show', $question)->with('status', 'Question restored.');
    }

    private function revision(Request $request): int
    {
        return (int) $request->validate(['revision' => ['required', 'integer', 'min:0']])['revision'];
    }
}
