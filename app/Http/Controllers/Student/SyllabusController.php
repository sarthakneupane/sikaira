<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Services\Academic\StudentCatalogue;
use App\Services\Academic\StudentProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SyllabusController extends Controller
{
    public function __construct(private StudentCatalogue $catalogue, private StudentProgressService $progress) {}

    public function index(Request $request): View
    {
        $level = $this->catalogue->chosenLevel($request->user());

        return view('student.subjects.index', [
            'level' => $level,
            'subjects' => $level ? $this->catalogue->subjects($level) : collect(),
        ]);
    }

    public function subject(Request $request, int $subject): View
    {
        $subject = $this->catalogue->subject($subject);

        return view('student.subjects.show', [
            'subject' => $subject,
            'questionCounts' => $this->catalogue->questionCounts($subject->id),
            'studied' => $this->progress->studiedTopicIds($request->user()),
            'materialCount' => LearningMaterial::visible()->where('subject_id', $subject->id)->count(),
        ]);
    }

    /**
     * Also remembers the topic, so the student can carry on from it.
     */
    public function topic(Request $request, int $topic): View
    {
        $topic = $this->catalogue->topic($topic);
        $subject = $this->catalogue->subject($topic->chapter->subject_id);
        $topics = $subject->chapters->flatMap->topics->values();
        $position = $topics->search(fn ($other): bool => $other->is($topic));

        $request->user()->studentProfile()->updateOrCreate([], ['last_topic_id' => $topic->id]);

        return view('student.topics.show', [
            'topic' => $topic,
            'materials' => LearningMaterial::visible()->with('subject', 'chapter', 'topic')->where('topic_id', $topic->id)->orderBy('title')->get(),
            'studied' => in_array($topic->id, $this->progress->studiedTopicIds($request->user()), true),
            'questions' => $this->catalogue->questionCounts($subject->id)->get($topic->id, 0),
            'previous' => $topics->get($position - 1),
            'next' => $topics->get($position + 1),
        ]);
    }
}
