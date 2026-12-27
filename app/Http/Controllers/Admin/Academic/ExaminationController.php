<?php

namespace App\Http\Controllers\Admin\Academic;

use App\Http\Requests\Admin\Academic\ExaminationRequest;
use App\Models\Examination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

class ExaminationController extends AcademicController
{
    protected function model(): string
    {
        return Examination::class;
    }

    protected function uri(): string
    {
        return 'examinations';
    }

    protected function names(): array
    {
        return ['examination', 'Examinations'];
    }

    protected function query(?int $parent): Builder
    {
        return Examination::query()->withCount('levels')->orderBy('display_order')->orderBy('id');
    }

    protected function columns(): array
    {
        return [
            'Code' => fn (Examination $examination) => $examination->code,
            'Organisation' => fn (Examination $examination) => $examination->organization,
            'Levels' => fn (Examination $examination) => $examination->levels_count,
        ];
    }

    protected function childUrl(Model $record): ?string
    {
        return route('admin.exam-levels.index', ['examination' => $record->getKey()]);
    }

    protected function icon(): string
    {
        return 'graduation-cap';
    }

    /**
     * @param  Examination  $record
     */
    protected function card(Model $record): array
    {
        return ['pill' => $record->organization ?: 'Examination', 'seed' => $record->id, 'meta' => $record->code, 'count' => $record->levels_count, 'unit' => 'level'];
    }

    protected function fields(?Model $record, ?int $parent): array
    {
        return [
            $this->textField('name', 'Name', $record),
            $this->textField('code', 'Code', $record, 'Optional. Letters, numbers, dashes and underscores.'),
            $this->textField('organization', 'Organisation', $record),
            $this->textField('description', 'Description', $record, type: 'textarea'),
            $this->statusField($record),
            $this->textField('display_order', 'Sort order', $record, 'Leave empty to add at the end.', 'number'),
        ];
    }

    public function store(ExaminationRequest $request): RedirectResponse
    {
        return $this->persist($request);
    }

    public function update(ExaminationRequest $request): RedirectResponse
    {
        return $this->persist($request);
    }
}
