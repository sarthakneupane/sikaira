<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Difficulty;
use App\Http\Controllers\Controller;
use App\Models\MockExam;
use App\Services\Examination\MockExamService;
use App\Services\Examination\QuestionCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The questions of one draft mock exam. Routes require the right to update the exam.
 */
class MockExamQuestionController extends Controller
{
    private const PAGE_SIZES = [25, 50, 100];

    public function __construct(private MockExamService $exams) {}

    public function create(Request $request, MockExam $mockExam, QuestionCatalogue $catalogue): View|RedirectResponse
    {
        if (! $mockExam->isEditable()) {
            return redirect()->route('admin.mock-exams.show', $mockExam)->with('error', 'Only a draft that nobody has attempted can be edited.');
        }

        $filters = $catalogue->filters(
            ['level' => (string) $mockExam->exam_level_id] + Arr::only($request->query(), ['q', 'subject', 'chapter', 'topic', 'difficulty']),
            QuestionCatalogue::PUBLISHED,
        );
        $perPage = in_array($request->integer('per_page'), self::PAGE_SIZES, true) ? $request->integer('per_page') : self::PAGE_SIZES[0];

        return view('admin.mock-exams.add-questions', [
            'exam' => $mockExam->load('examLevel.examination'),
            'questions' => $catalogue->paginate(QuestionCatalogue::PUBLISHED, $filters, $perPage, $this->exams->eligibleQuestions($mockExam)),
            'filters' => Arr::except($filters, 'level'),
            'options' => [
                'subject' => $catalogue->choices('subject', $filters)->all(),
                'chapter' => $catalogue->choices('chapter', $filters)->all(),
                'topic' => $catalogue->choices('topic', $filters)->all(),
                'difficulty' => collect(Difficulty::cases())->mapWithKeys(fn (Difficulty $difficulty): array => [$difficulty->value => $difficulty->name])->all(),
            ],
            'held' => $mockExam->examQuestions()->count(),
            'pageSizes' => self::PAGE_SIZES,
        ]);
    }

    public function store(Request $request, MockExam $mockExam): RedirectResponse
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'question_ids' => ['required', 'array', 'max:100'],
            'question_ids.*' => ['integer', 'distinct'],
        ], ['question_ids.required' => 'Tick at least one question.']);

        $added = $this->exams->addQuestions($mockExam, array_map(intval(...), array_values($data['question_ids'])), (int) $data['revision']);

        return redirect()->route('admin.mock-exams.show', $mockExam)
            ->with('status', $added === 1 ? '1 question added.' : "{$added} questions added.");
    }

    public function update(Request $request, MockExam $mockExam): RedirectResponse
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            // The page sends only what was changed, so a long paper stays within PHP's field limit.
            'positions' => ['sometimes', 'array'],
            'positions.*' => ['required', 'integer', 'min:1', 'max:10000'],
            'marks' => ['sometimes', 'array'],
            'marks.*' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:1000'],
        ], attributes: ['positions.*' => 'position', 'marks.*' => 'marks']);

        $this->exams->arrangeQuestions($mockExam, $data['positions'] ?? [], $data['marks'] ?? [], (int) $data['revision']);

        return $this->back($mockExam, 'Order and marks saved.');
    }

    public function move(Request $request, MockExam $mockExam, int $entry): RedirectResponse
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        $this->exams->moveQuestion($mockExam, $entry, $data['direction'], (int) $data['revision']);

        return $this->back($mockExam, 'Question moved.');
    }

    public function upgrade(Request $request, MockExam $mockExam, int $entry): RedirectResponse
    {
        $this->exams->updateQuestionVersion($mockExam, $entry, $this->revision($request));

        return $this->back($mockExam, 'Question updated to its latest published version.');
    }

    public function destroy(Request $request, MockExam $mockExam, int $entry): RedirectResponse
    {
        $this->exams->removeQuestion($mockExam, $entry, $this->revision($request));

        return $this->back($mockExam, 'Question removed.');
    }

    private function back(MockExam $exam, string $status): RedirectResponse
    {
        return redirect()->route('admin.mock-exams.show', $exam)->with('status', $status);
    }

    private function revision(Request $request): int
    {
        return (int) $request->validate(['revision' => ['required', 'integer', 'min:0']])['revision'];
    }
}
