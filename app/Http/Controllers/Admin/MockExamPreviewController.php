<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MockExam;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The paper as it will be read: the pinned versions, in order. Answers only when asked for.
 */
class MockExamPreviewController extends Controller
{
    public function __invoke(Request $request, MockExam $mockExam): View
    {
        return view('admin.mock-exams.preview', [
            'exam' => $mockExam->load('examLevel.examination'),
            'entries' => $mockExam->examQuestions()
                ->with(['version.options.image', 'version.questionImage'])
                ->orderBy('display_order')->orderBy('id')->get(),
            'answers' => $request->boolean('answers'),
        ]);
    }
}
