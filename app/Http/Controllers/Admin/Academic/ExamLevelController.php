<?php

namespace App\Http\Controllers\Admin\Academic;

use App\Http\Requests\Admin\Academic\ExamLevelRequest;
use App\Models\Examination;
use App\Models\ExamLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

class ExamLevelController extends AcademicController
{
    protected function model(): string
    {
        return ExamLevel::class;
    }

    protected function uri(): string
    {
        return 'exam-levels';
    }

    protected function names(): array
    {
        return ['level', 'Levels'];
    }

    protected function parentFilter(): ?string
    {
        return 'examination';
    }

    protected function parentOptions(): array
    {
        return Examination::orderBy('display_order')->orderBy('id')->pluck('name', 'id')->all();
    }

    protected function query(?int $parent): Builder
    {
        return ExamLevel::query()->with('examination')->withCount('subjects')
            ->when($parent, fn (Builder $query) => $query->where('examination_id', $parent))
            ->orderBy(Examination::select('display_order')->whereColumn('examinations.id', 'exam_levels.examination_id'))
            ->orderBy('examination_id')->orderBy('display_order')->orderBy('id');
    }

    protected function columns(): array
    {
        return [
            'Code' => fn (ExamLevel $level) => $level->code,
            'Examination' => fn (ExamLevel $level) => $level->examination->name,
            'Subjects' => fn (ExamLevel $level) => $level->subjects_count,
        ];
    }

    protected function trail(int $parent): array
    {
        return [['Examinations', route('admin.examinations.index')], [Examination::findOrFail($parent)->name, null]];
    }

    protected function childUrl(Model $record): ?string
    {
        return route('admin.subjects.index', ['level' => $record->getKey()]);
    }

    protected function listParameters(Model $record): array
    {
        return ['examination' => $record->examination_id];
    }

    protected function icon(): string
    {
        return 'layers';
    }

    /**
     * @param  ExamLevel  $record
     */
    protected function card(Model $record): array
    {
        return ['pill' => $record->examination->name, 'seed' => $record->examination_id, 'meta' => $record->code, 'count' => $record->subjects_count, 'unit' => 'subject'];
    }

    protected function fields(?Model $record, ?int $parent): array
    {
        return [
            $this->selectField('examination_id', 'Examination', $this->parentOptions(), $record->examination_id ?? $parent, 'Choose an examination'),
            $this->textField('name', 'Name', $record, 'If the examination has no levels, call it "General".'),
            $this->textField('code', 'Code', $record, 'Optional. Unique within the examination.'),
            $this->textField('description', 'Description', $record, type: 'textarea'),
            $this->statusField($record),
            $this->textField('display_order', 'Sort order', $record, 'Leave empty to add at the end.', 'number'),
        ];
    }

    public function store(ExamLevelRequest $request): RedirectResponse
    {
        return $this->persist($request);
    }

    public function update(ExamLevelRequest $request): RedirectResponse
    {
        return $this->persist($request);
    }
}
