<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MockExam;
use App\Services\Examination\MockExamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MockExamDuplicateController extends Controller
{
    public function __invoke(Request $request, MockExam $mockExam, MockExamService $exams): RedirectResponse
    {
        ['exam' => $copy, 'skipped' => $skipped] = $exams->duplicate($mockExam, $request->user());

        $status = 'Copy created as a draft.';

        if ($skipped > 0) {
            $status .= $skipped === 1
                ? ' 1 archived question was left out.'
                : " {$skipped} archived questions were left out.";
        }

        return redirect()->route('admin.mock-exams.show', $copy)->with('status', $status);
    }
}
