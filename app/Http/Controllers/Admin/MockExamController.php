<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMockExamRequest;
use App\Http\Requests\Admin\UpdateMockExamRequest;
use App\Models\MockExam;
use App\Services\Examination\MockExamService;
use App\Services\Examination\MockExamValidator;
use App\Services\Examination\QuestionCatalogue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class MockExamController extends Controller
{
    private const PAGE_SIZES = [8, 16, 24];

    public function __construct(private MockExamService $exams, private QuestionCatalogue $catalogue) {}

    public function index(Request $request): View
    {
        return $this->listing($request, archived: false);
    }

    public function archived(Request $request): View
    {
        return $this->listing($request, archived: true);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(StoreMockExamRequest $request): RedirectResponse
    {
        $exam = $this->exams->create($request->user(), $request->validated());

        return redirect()->route('admin.mock-exams.show', $exam)->with('status', 'Mock exam created as a draft.');
    }

    public function show(MockExam $mockExam, MockExamValidator $validator): View
    {
        $mockExam->load(['examLevel.examination', 'creator']);

        return view('admin.mock-exams.show', [
            'exam' => $mockExam,
            'attempts' => $mockExam->attempts()->count(),
            'problems' => $mockExam->status === ContentStatus::Draft ? $validator->problems($mockExam) : [],
            'entries' => $mockExam->examQuestions()->with(['version.subject', 'question' => fn ($question) => $question->withTrashed()])->orderBy('display_order')->orderBy('id')->get(),
        ]);
    }

    public function edit(MockExam $mockExam): View|RedirectResponse
    {
        if (! $mockExam->isEditable()) {
            return redirect()->route('admin.mock-exams.show', $mockExam)->with('error', 'Only a draft that nobody has attempted can be edited.');
        }

        return $this->form($mockExam);
    }

    public function update(UpdateMockExamRequest $request, MockExam $mockExam): RedirectResponse
    {
        $this->exams->update($mockExam, Arr::except($request->validated(), 'revision'), $request->integer('revision'));

        return redirect()->route('admin.mock-exams.show', $mockExam)->with('status', 'Mock exam saved.');
    }

    private function listing(Request $request, bool $archived): View
    {
        $levels = $this->catalogue->choices('level', [])->all();
        $statuses = [ContentStatus::Draft->value => 'Draft', ContentStatus::Published->value => 'Published'];
        $text = fn (string $key): string => is_string($request->query($key)) ? trim($request->query($key)) : '';

        $filters = array_filter([
            'q' => mb_substr($text('q'), 0, 200),
            'level' => array_key_exists((int) $text('level'), $levels) ? (int) $text('level') : null,
            'status' => ! $archived && array_key_exists($text('status'), $statuses) ? $text('status') : null,
        ]);

        $perPage = in_array($request->integer('per_page'), self::PAGE_SIZES, true) ? $request->integer('per_page') : self::PAGE_SIZES[0];

        $exams = MockExam::query()
            ->with('examLevel.examination')
            ->withCount('examQuestions')
            ->where('status', $archived ? '=' : '!=', ContentStatus::Archived)
            ->when(isset($filters['q']), fn (Builder $query) => $query->where('title', 'like', '%'.addcslashes($filters['q'], '%_\\').'%'))
            ->when(isset($filters['level']), fn (Builder $query) => $query->where('exam_level_id', $filters['level']))
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']))
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->paginate($perPage);

        return view('admin.mock-exams.index', [
            'exams' => $exams,
            'archived' => $archived,
            'filters' => $filters,
            'levels' => $levels,
            'statuses' => $statuses,
            'pageSizes' => self::PAGE_SIZES,
        ]);
    }

    private function form(?MockExam $exam): View
    {
        return view('admin.mock-exams.form', [
            'exam' => $exam,
            'levels' => $this->catalogue->choices('level', [])->all(),
        ]);
    }
}
