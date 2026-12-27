<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Academic\StudentCatalogue;
use App\Services\Academic\StudentProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgressController extends Controller
{
    public function __construct(private StudentProgressService $progress, private StudentCatalogue $catalogue) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('student.progress.index', [
            'summary' => $this->progress->practiceSummary($user),
            'recent' => $this->progress->recentAnswers($user),
            'topics' => $this->progress->studiedTopics($user),
        ]);
    }

    public function store(Request $request, int $topic): RedirectResponse
    {
        $this->progress->markStudied($request->user(), $this->catalogue->topic($topic));

        return redirect()->route('student.topics.show', $topic)->with('status', 'Marked as studied.');
    }

    public function destroy(Request $request, int $topic): RedirectResponse
    {
        $this->progress->unmarkStudied($request->user(), $this->catalogue->topic($topic));

        return redirect()->route('student.topics.show', $topic)->with('status', 'No longer marked as studied.');
    }
}
