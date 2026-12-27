<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MockExam;
use App\Services\Examination\MockExamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MockExamArchiveController extends Controller
{
    public function __construct(private MockExamService $exams) {}

    public function store(Request $request, MockExam $mockExam): RedirectResponse
    {
        $this->exams->archive($mockExam, $this->revision($request));

        return redirect()->route('admin.mock-exams.show', $mockExam)->with('status', 'Mock exam archived.');
    }

    public function destroy(Request $request, MockExam $mockExam): RedirectResponse
    {
        $this->exams->restore($mockExam, $this->revision($request));

        return redirect()->route('admin.mock-exams.show', $mockExam)->with('status', 'Mock exam restored as a draft.');
    }

    private function revision(Request $request): int
    {
        return (int) $request->validate(['revision' => ['required', 'integer', 'min:0']])['revision'];
    }
}
