<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Academic\StudentCatalogue;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * What a mock examination asks of the student. Sitting one comes later, and no question is shown here.
 */
class MockExamController extends Controller
{
    public function __construct(private StudentCatalogue $catalogue) {}

    public function index(Request $request): View
    {
        $level = $this->catalogue->chosenLevel($request->user());

        return view('student.mock-exams.index', [
            'mockExams' => $this->catalogue->mockExams($level?->id),
            'chosen' => $level?->id,
        ]);
    }

    public function show(int $mockExam): View
    {
        return view('student.mock-exams.show', ['exam' => $this->catalogue->mockExam($mockExam)]);
    }
}
