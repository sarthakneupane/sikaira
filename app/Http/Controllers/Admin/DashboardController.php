<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActiveStatus;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Examination;
use App\Models\ExamLevel;
use App\Models\Question;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $sources = [
            ['Examinations', 'graduation-cap', 'examinations.view', fn (): int => Examination::count()],
            ['Active examinations', 'circle-check', 'examinations.view', fn (): int => Examination::where('status', ActiveStatus::Active)->count()],
            ['Levels', 'layers', 'exam_levels.view', fn (): int => ExamLevel::count()],
            ['Subjects', 'book', 'subjects.view', fn (): int => Subject::count()],
            ['Chapters', 'bookmark', 'chapters.view', fn (): int => Chapter::count()],
            ['Topics', 'list-tree', 'topics.view', fn (): int => Topic::count()],
            ['Questions', 'circle-help', 'questions.view', fn (): int => Question::count()],
            ['Pending reviews', 'clock', 'questions.view', fn (): int => QuestionVersion::where('status', ContentStatus::Review)
                ->whereHas('question')->count()],
        ];

        $stats = [];

        foreach ($sources as [$label, $icon, $permission, $count]) {
            if ($request->user()->can($permission)) {
                $stats[] = [$label, $count(), $icon];
            }
        }

        return view('admin.dashboard', ['stats' => $stats]);
    }
}
