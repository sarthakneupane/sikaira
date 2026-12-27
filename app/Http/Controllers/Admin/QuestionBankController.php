<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Difficulty;
use App\Enums\QuestionState;
use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionVersion;
use App\Services\Examination\QuestionCatalogue;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuestionBankController extends Controller
{
    private const PAGE_SIZES = [8, 16, 24];

    public function __construct(private QuestionCatalogue $catalogue) {}

    public function index(Request $request): View
    {
        return $this->listing($request, QuestionCatalogue::ALL);
    }

    public function published(Request $request): View
    {
        return $this->listing($request, QuestionCatalogue::PUBLISHED);
    }

    public function reviews(Request $request): View
    {
        return $this->listing($request, QuestionCatalogue::REVIEWS);
    }

    public function archived(Request $request): View
    {
        return $this->listing($request, QuestionCatalogue::ARCHIVED);
    }

    public function show(Request $request, Question $question): View
    {
        $question->load(['creator', 'tags', 'openVersion', 'latestVersion', 'history.user', 'history.version', 'examEntries.version',
            'examEntries.mockExam' => fn ($query) => $query->withTrashed()]);
        $versions = $question->versions()
            ->with(['options.image', 'questionImage', 'subject', 'chapter', 'topic', 'levels.examination', 'creator', 'reviewer'])->orderBy('version_number')->get();
        $number = $request->integer('version');

        $shown = $number
            ? $versions->firstWhere('version_number', $number)
            : $versions->last();

        abort_if($number && ! $shown, 404);

        return view('admin.questions.show', [
            'question' => $question,
            'versions' => $versions,
            'shown' => $shown,
            'live' => $versions->first(fn (QuestionVersion $version): bool => $version->id === $question->published_version_id),
        ]);
    }

    private function listing(Request $request, string $scope): View
    {
        $filters = $this->catalogue->filters($request->query(), $scope);
        $perPage = in_array($request->integer('per_page'), self::PAGE_SIZES, true) ? $request->integer('per_page') : self::PAGE_SIZES[0];

        if (in_array($request->query('view'), ['grid', 'list'], true)) {
            $request->session()->put('question_view', $request->query('view'));
        }

        $options = [];

        foreach ([...QuestionCatalogue::ACADEMIC, 'author'] as $key) {
            $options[$key] = $this->catalogue->choices($key, $filters)->all();
        }

        $options['difficulty'] = collect(Difficulty::cases())->mapWithKeys(fn (Difficulty $case): array => [$case->value => $case->name])->all();
        $options['status'] = collect($this->catalogue->states($scope))->mapWithKeys(fn (QuestionState $state): array => [$state->value => $state->label()])->all();

        return view('admin.questions.index', [
            'scope' => $scope,
            'title' => match ($scope) {
                QuestionCatalogue::PUBLISHED => 'Published Questions',
                QuestionCatalogue::REVIEWS => 'Pending Reviews',
                QuestionCatalogue::ARCHIVED => 'Archived Questions',
                default => 'All Questions',
            },
            'questions' => $this->catalogue->paginate($scope, $filters, $perPage),
            'filters' => $filters,
            'options' => $options,
            'view' => $request->session()->get('question_view', 'grid'),
            'pageSizes' => self::PAGE_SIZES,
        ]);
    }
}
