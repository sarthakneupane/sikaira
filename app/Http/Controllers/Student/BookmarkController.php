<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Services\Examination\PracticeQuestions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Saved questions and materials. Every query goes through the signed-in student's own bookmarks.
 */
class BookmarkController extends Controller
{
    public function __construct(private PracticeQuestions $questions) {}

    public function index(Request $request): View
    {
        $bookmarks = $request->user()->bookmarks()
            ->with('question.publishedVersion', 'learningMaterial')->latest('id')->paginate(20);

        return view('student.bookmarks.index', [
            'bookmarks' => $bookmarks,
            'questions' => $this->questions->query()->whereKey($bookmarks->pluck('question_id')->filter())->pluck('id')->flip(),
            'materials' => LearningMaterial::visible()->whereKey($bookmarks->pluck('learning_material_id')->filter())->pluck('id')->flip(),
        ]);
    }

    public function store(Request $request, int $question): RedirectResponse
    {
        $request->user()->bookmarks()->firstOrCreate(['question_id' => $this->questions->find($question)->id]);

        return $this->backTo($request, 'Saved to your bookmarks.');
    }

    /**
     * Works for a question that has since been withdrawn, so it can still be cleared.
     */
    public function destroy(Request $request, int $question): RedirectResponse
    {
        $request->user()->bookmarks()->where('question_id', $question)->delete();

        return $this->backTo($request, 'Removed from your bookmarks.');
    }

    public function storeMaterial(Request $request, int $material): RedirectResponse
    {
        $request->user()->bookmarks()->firstOrCreate(['learning_material_id' => LearningMaterial::visible()->findOrFail($material)->id]);

        return back()->with('status', 'Saved to your bookmarks.');
    }

    public function destroyMaterial(Request $request, int $material): RedirectResponse
    {
        $request->user()->bookmarks()->where('learning_material_id', $material)->delete();

        return back()->with('status', 'Removed from your bookmarks.');
    }

    /**
     * Keeps a checked answer on screen. The practice page accepts it only if it is this student's.
     */
    private function backTo(Request $request, string $status): RedirectResponse
    {
        return back()->with('status', $status)->with('practice_answer', $request->integer('answer') ?: null);
    }
}
