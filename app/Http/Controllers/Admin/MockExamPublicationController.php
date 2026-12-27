<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MockExam;
use App\Services\Examination\MockExamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MockExamPublicationController extends Controller
{
    public function __construct(private MockExamService $exams) {}

    public function store(Request $request, MockExam $mockExam): RedirectResponse
    {
        $this->exams->publish($mockExam, $request->user(), $this->revision($request));

        return redirect()->route('admin.mock-exams.show', $mockExam)->with('status', 'Mock exam published.');
    }

    public function destroy(Request $request, MockExam $mockExam): RedirectResponse
    {
        $this->exams->unpublish($mockExam, $this->revision($request));

        return redirect()->route('admin.mock-exams.show', $mockExam)->with('status', 'Mock exam unpublished. It is a draft again.');
    }

    private function revision(Request $request): int
    {
        return (int) $request->validate(['revision' => ['required', 'integer', 'min:0']])['revision'];
    }
}
