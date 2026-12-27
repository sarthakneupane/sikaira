<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Models\Topic;
use App\Services\Academic\StudentCatalogue;
use App\Services\Academic\StudentProgressService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Where to carry on from. Every number shown comes from something the student did.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, StudentCatalogue $catalogue, StudentProgressService $progress): View
    {
        $user = $request->user();
        $level = $catalogue->chosenLevel($user);

        return view('student.dashboard', [
            'name' => $user->name,
            'level' => $level,
            // A topic that has since been hidden is not offered.
            'lastTopic' => Topic::visible()->with('chapter.subject')->find($user->studentProfile?->last_topic_id),
            'summary' => $progress->practiceSummary($user),
            'studiedTopics' => $progress->studiedTopics($user)->count(),
            'bookmarks' => $user->bookmarks()->count(),
            'recent' => $progress->recentAnswers($user, 3),
            'mockExams' => $level ? $catalogue->mockExams($level->id)->where('exam_level_id', $level->id)->take(2) : collect(),
            'materials' => $level
                ? LearningMaterial::visible()->with('subject', 'chapter', 'topic')
                    ->whereHas('subject.examLevels', fn (Builder $query) => $query->whereKey($level->id))
                    ->latest('published_at')->latest('id')->limit(3)->get()
                : collect(),
        ]);
    }
}
