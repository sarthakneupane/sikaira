<?php

namespace App\Http\Controllers\Admin\Academic;

use App\Http\Requests\Admin\Academic\TopicRequest;
use App\Models\Chapter;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

class TopicController extends AcademicController
{
    protected function model(): string
    {
        return Topic::class;
    }

    protected function uri(): string
    {
        return 'topics';
    }

    protected function names(): array
    {
        return ['topic', 'Topics'];
    }

    protected function searchesCode(): bool
    {
        return false;
    }

    protected function parentFilter(): ?string
    {
        return 'chapter';
    }

    /**
     * Every chapter, labelled with its subject.
     */
    protected function parentOptions(): array
    {
        return Chapter::with('subject')->get()
            ->sortBy([['subject.name', 'asc'], ['display_order', 'asc']])
            ->mapWithKeys(fn (Chapter $chapter): array => [$chapter->id => "{$chapter->subject->name} — {$chapter->name}"])
            ->all();
    }

    protected function query(?int $parent): Builder
    {
        return Topic::query()->with('chapter.subject')
            ->when($parent, fn (Builder $query) => $query->where('chapter_id', $parent))
            ->orderBy('chapter_id')->orderBy('display_order')->orderBy('id');
    }

    protected function columns(): array
    {
        return [
            'Chapter' => fn (Topic $topic) => $topic->chapter->name,
            'Subject' => fn (Topic $topic) => $topic->chapter->subject->name,
        ];
    }

    protected function trail(int $parent): array
    {
        $chapter = Chapter::with('subject')->findOrFail($parent);

        return [
            ['Subjects', route('admin.subjects.index')],
            [$chapter->subject->name, route('admin.chapters.index', ['subject' => $chapter->subject_id])],
            [$chapter->name, null],
        ];
    }

    protected function listParameters(Model $record): array
    {
        return ['chapter' => $record->chapter_id];
    }

    protected function icon(): string
    {
        return 'list-tree';
    }

    /**
     * @param  Topic  $record
     */
    protected function card(Model $record): array
    {
        return ['pill' => $record->chapter->name, 'seed' => $record->chapter_id, 'meta' => $record->chapter->subject->name, 'count' => null, 'unit' => null];
    }

    protected function fields(?Model $record, ?int $parent): array
    {
        return [
            $this->selectField('chapter_id', 'Chapter', $this->parentOptions(), $record->chapter_id ?? $parent, 'Choose a chapter'),
            $this->textField('name', 'Name', $record),
            $this->textField('description', 'Description', $record, type: 'textarea'),
            $this->statusField($record),
            $this->textField('display_order', 'Sort order', $record, 'Leave empty to add at the end.', 'number'),
        ];
    }

    public function store(TopicRequest $request): RedirectResponse
    {
        return $this->persist($request);
    }

    public function update(TopicRequest $request): RedirectResponse
    {
        return $this->persist($request);
    }
}
