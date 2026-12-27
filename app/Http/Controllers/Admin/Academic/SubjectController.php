<?php

namespace App\Http\Controllers\Admin\Academic;

use App\Http\Requests\Admin\Academic\SubjectRequest;
use App\Models\ExamLevel;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends AcademicController
{
    protected function model(): string
    {
        return Subject::class;
    }

    protected function uri(): string
    {
        return 'subjects';
    }

    protected function names(): array
    {
        return ['subject', 'Subjects'];
    }

    protected function parentFilter(): ?string
    {
        return 'level';
    }

    /**
     * Every level, labelled with its examination.
     */
    protected function parentOptions(): array
    {
        return ExamLevel::with('examination')->get()
            ->sortBy([['examination.display_order', 'asc'], ['examination_id', 'asc'], ['display_order', 'asc']])
            ->mapWithKeys(fn (ExamLevel $level): array => [$level->id => "{$level->examination->name} — {$level->name}"])
            ->all();
    }

    protected function query(?int $parent): Builder
    {
        $query = Subject::query()->select('subjects.*')->with('examLevels.examination')->withCount('chapters');

        if ($parent) {
            return $query->join('exam_level_subject', 'exam_level_subject.subject_id', '=', 'subjects.id')
                ->where('exam_level_subject.exam_level_id', $parent)
                ->orderBy('exam_level_subject.display_order')->orderBy('subjects.id');
        }

        return $query->orderBy('subjects.name');
    }

    protected function columns(): array
    {
        return [
            'Code' => fn (Subject $subject) => $subject->code,
            'Levels' => fn (Subject $subject) => $subject->examLevels->map(fn (ExamLevel $level): string => "{$level->examination->name} — {$level->name}")->join(', '),
            'Chapters' => fn (Subject $subject) => $subject->chapters_count,
        ];
    }

    protected function trail(int $parent): array
    {
        $level = ExamLevel::with('examination')->findOrFail($parent);

        return [
            ['Examinations', route('admin.examinations.index')],
            [$level->examination->name, route('admin.exam-levels.index', ['examination' => $level->examination_id])],
            [$level->name, null],
        ];
    }

    protected function childUrl(Model $record): ?string
    {
        return route('admin.chapters.index', ['subject' => $record->getKey()]);
    }

    protected function icon(): string
    {
        return 'book';
    }

    /**
     * @param  Subject  $record
     */
    protected function card(Model $record): array
    {
        return ['pill' => $record->examLevels->first()?->name ?? 'Not assigned', 'seed' => $record->examLevels->first()?->id ?? 0, 'meta' => $record->examLevels->count() > 1 ? 'Shared by '.$record->examLevels->count().' levels' : $record->code, 'count' => $record->chapters_count, 'unit' => 'chapter'];
    }

    protected function fields(?Model $record, ?int $parent): array
    {
        return [
            $this->textField('name', 'Name', $record),
            $this->textField('code', 'Code', $record, 'Optional.'),
            $this->textField('description', 'Description', $record, type: 'textarea'),
            [
                'type' => 'checkboxes', 'name' => 'levels', 'label' => 'Taught in', 'options' => $this->parentOptions(),
                'value' => $record ? $record->examLevels()->pluck('exam_levels.id')->all() : array_filter([$parent]),
                'hint' => 'One subject can be shared by several levels. Its chapters and topics are shared too.',
            ],
            $this->statusField($record),
        ];
    }

    /** Subjects are ordered per level, so only a level's list can be reordered. */
    protected function reorder(Request $request, Model $record, string $direction): void
    {
        $level = $request->validate(['level' => ['required', 'integer', Rule::exists('exam_level_subject', 'exam_level_id')->where('subject_id', $record->getKey())]])['level'];

        $this->academic->moveSubject(ExamLevel::findOrFail($level), $record, $direction);
    }

    public function store(SubjectRequest $request): RedirectResponse
    {
        return $this->persist($request);
    }

    public function update(SubjectRequest $request): RedirectResponse
    {
        return $this->persist($request);
    }
}
