<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Difficulty;
use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\MockExam;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use App\Services\Examination\MockExamService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * Fills a draft with random questions. The rules are used once and not stored.
 */
class MockExamAutoFillController extends Controller
{
    private const MAX_RULES = 20;

    private const MAX_QUESTIONS = 500;

    public function __construct(private MockExamService $exams) {}

    public function create(MockExam $mockExam): View|RedirectResponse
    {
        if (! $mockExam->isEditable()) {
            return redirect()->route('admin.mock-exams.show', $mockExam)->with('error', 'Only a draft that nobody has attempted can be edited.');
        }

        $subjects = Subject::query()
            ->whereHas('examLevels', fn (Builder $levels) => $levels->whereKey($mockExam->exam_level_id))
            ->with('chapters.topics')->orderBy('name')->get();
        $available = $this->exams->eligibleQuestions($mockExam)
            ->with('publishedVersion:id,subject_id,difficulty')->get(['id', 'published_version_id']);
        $held = $mockExam->examQuestions()->count();

        return view('admin.mock-exams.auto-fill', [
            'exam' => $mockExam->load('examLevel.examination'),
            'held' => $held,
            'remaining' => max(0, (int) $mockExam->question_count - $held),
            'maxRules' => self::MAX_RULES,
            'difficulties' => Difficulty::cases(),
            'hierarchy' => $subjects->map(fn (Subject $subject): array => [
                'id' => $subject->id,
                'name' => $subject->name,
                'chapters' => $subject->chapters->map(fn (Chapter $chapter): array => [
                    'id' => $chapter->id,
                    'name' => $chapter->name,
                    'topics' => $chapter->topics->map(fn (Topic $topic): array => ['id' => $topic->id, 'name' => $topic->name])->all(),
                ])->all(),
            ])->all(),
            // How many could still be added, so the rules can be written to fit.
            'availability' => $subjects->map(function (Subject $subject) use ($available): array {
                $own = $available->filter(fn (Question $question): bool => $question->publishedVersion->subject_id === $subject->id);

                return [
                    'subject' => $subject->name,
                    'total' => $own->count(),
                    'counts' => array_map(
                        fn (Difficulty $difficulty): int => $own->filter(fn (Question $question): bool => $question->publishedVersion->difficulty === $difficulty)->count(),
                        Difficulty::cases(),
                    ),
                ];
            })->all(),
        ]);
    }

    public function store(Request $request, MockExam $mockExam): RedirectResponse
    {
        $data = validator($request->all(), [
            'revision' => ['required', 'integer', 'min:0'],
            'rules' => ['required', 'array', 'list', 'max:'.self::MAX_RULES],
            'rules.*.subject_id' => ['nullable', 'integer'],
            'rules.*.chapter_id' => ['nullable', 'integer'],
            'rules.*.topic_id' => ['nullable', 'integer'],
            'rules.*.difficulty' => ['nullable', Rule::enum(Difficulty::class)],
            'rules.*.count' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUESTIONS],
        ], attributes: ['rules.*.count' => 'number of questions'])
            ->after(function (Validator $validator) use ($request): void {
                if ($validator->errors()->isEmpty() && array_sum(array_column($request->input('rules'), 'count')) > self::MAX_QUESTIONS) {
                    $validator->errors()->add('rules', 'Ask for at most '.self::MAX_QUESTIONS.' questions at a time.');
                }
            })->validate();

        // Validated data is rebuilt field by field, so a rule that names a subject can come
        // back ahead of an earlier one that does not.
        ksort($data['rules']);

        $added = $this->exams->addRandomQuestions($mockExam, $data['rules'], (int) $data['revision']);

        return redirect()->route('admin.mock-exams.show', $mockExam)
            ->with('status', $added === 1 ? '1 random question added.' : "{$added} random questions added.");
    }
}
