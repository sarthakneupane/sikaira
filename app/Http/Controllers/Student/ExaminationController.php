<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ChooseExamLevelRequest;
use App\Services\Academic\StudentCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Browsing examinations, and choosing the level the student is preparing for.
 */
class ExaminationController extends Controller
{
    public function __construct(private StudentCatalogue $catalogue) {}

    public function index(): View
    {
        return view('student.examinations.index', ['examinations' => $this->catalogue->examinations()]);
    }

    public function show(int $examination): View
    {
        $examination = $this->catalogue->examination($examination);

        return view('student.examinations.show', [
            'examination' => $examination,
            'mockExams' => $this->catalogue->mockExamsOf($examination),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('student.examination', [
            'examinations' => $this->catalogue->examinations(),
            'chosen' => $request->user()->studentProfile?->preferred_exam_level_id,
        ]);
    }

    public function update(ChooseExamLevelRequest $request): RedirectResponse
    {
        $request->user()->studentProfile()->updateOrCreate([], [
            'preferred_exam_level_id' => $request->integer('exam_level_id'),
        ]);

        return redirect()->route('student.examination')->with('status', 'Examination saved.');
    }
}
