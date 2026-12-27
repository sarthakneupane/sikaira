<?php

namespace App\Http\Controllers\Admin\Academic;

use App\Http\Requests\Admin\Academic\ChapterRequest;
use App\Models\Chapter;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

class ChapterController extends AcademicController
{
    protected function model(): string
    {
        return Chapter::class;
    }

    protected function uri(): string
    {
        return 'chapters';
    }

    protected function names(): array
    {
        return ['chapter', 'Chapters'];
    }

    protected function searchesCode(): bool
    {
        return false;
    }

    protected function parentFilter(): ?string
    {
        return 'subject';
    }

    protected function parentOptions(): array
    {
        return Subject::orderBy('name')->pluck('name', 'id')->all();
    }

    protected function query(?int $parent): Builder
    {
        return Chapter::query()->with('subject')->withCount('topics')
            ->when($parent, fn (Builder $query) => $query->where('subject_id', $parent))
            ->orderBy(Subject::select('name')->whereColumn('subjects.id', 'chapters.subject_id'))
            ->orderBy('display_order')->orderBy('id');
    }

    protected function columns(): array
    {
        return [
            'Subject' => fn (Chapter $chapter) => $chapter->subject->name,
            'Topics' => fn (Chapter $chapter) => $chapter->topics_count,
        ];
    }

    protected function trail(int $parent): array
    {
        return [['Subjects', route('admin.subjects.index')], [Subject::findOrFail($parent)->name, null]];
    }

    protected function childUrl(Model $record): ?string
    {
        return route('admin.topics.index', ['chapter' => $record->getKey()]);
    }

    protected function listParameters(Model $record): array
    {
        return ['subject' => $record->subject_id];
    }

    protected function icon(): string
    {
        return 'bookmark';
    }

    /**
     * @param  Chapter  $record
     */
    protected function card(Model $record): array
    {
        return ['pill' => $record->subject->name, 'seed' => $record->subject_id, 'meta' => null, 'count' => $record->topics_count, 'unit' => 'topic'];
    }

    protected function fields(?Model $record, ?int $parent): array
    {
        return [
            $this->selectField('subject_id', 'Subject', $this->parentOptions(), $record->subject_id ?? $parent, 'Choose a subject'),
            $this->textField('name', 'Name', $record),
            $this->textField('description', 'Description', $record, type: 'textarea'),
            $this->statusField($record),
            $this->textField('display_order', 'Sort order', $record, 'Leave empty to add at the end.', 'number'),
        ];
    }

    public function store(ChapterRequest $request): RedirectResponse
    {
        return $this->persist($request);
    }

    public function update(ChapterRequest $request): RedirectResponse
    {
        return $this->persist($request);
    }
}
