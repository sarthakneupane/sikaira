@extends('layouts.admin')

@section('title', $exam->title)
@section('description', $exam->examLevel->examination->name.' — '.$exam->examLevel->name)

@php
    $status = $exam->status;
    $isArchived = $status === App\Enums\ContentStatus::Archived;
    $marks = (float) $entries->sum('marks');
    $isDraft = $status === App\Enums\ContentStatus::Draft;
    $isPublished = $status === App\Enums\ContentStatus::Published;
    $editable = $isDraft && $attempts === 0 && auth()->user()->can('update', $exam);
@endphp

@section('actions')
    <x-button variant="outline" :href="route($isArchived ? 'admin.mock-exams.archived' : 'admin.mock-exams.index')" icon="arrow-left">All mock exams</x-button>
    @can('delete', $exam)
        <x-button type="button" variant="outline" icon="archive" x-data x-on:click="$dispatch('open-modal', 'archive-exam')">{{ $isArchived ? 'Restore' : 'Archive' }}</x-button>
    @endcan
    <x-button variant="outline" :href="route('admin.mock-exams.preview', $exam)" icon="eye">Preview</x-button>
    @can('create', App\Models\MockExam::class)
        <form method="POST" action="{{ route('admin.mock-exams.duplicate', $exam) }}">
            @csrf
            <x-button variant="outline" icon="copy">Duplicate</x-button>
        </form>
    @endcan
    @can('publish', $exam)
        @if ($isPublished && $attempts === 0)
            <x-button type="button" variant="outline" x-data x-on:click="$dispatch('open-modal', 'unpublish-exam')">Unpublish</x-button>
        @endif
    @endcan
    @if ($editable)
        <x-button variant="outline" :href="route('admin.mock-exams.edit', $exam)" icon="square-pen">Edit settings</x-button>
        <x-button variant="outline" :href="route('admin.mock-exams.auto-fill.create', $exam)" icon="shuffle">Random fill</x-button>
        <x-button :href="route('admin.mock-exams.questions.create', $exam)" icon="plus">Add questions</x-button>
    @endif
@endsection

@section('content')
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <x-badge :color="match ($status->value) { 'published' => 'green', 'archived' => 'red', default => 'slate' }">{{ ucfirst($status->value) }}</x-badge>
    </div>

    @if (session('conflict'))
        <x-alert type="error" class="mb-4">{{ session('conflict') }} This page is current now; make your change again.</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $message)
                <p>{{ $message }}</p>
            @endforeach
        </x-alert>
    @endif
    @if ($isPublished)
        <x-alert type="info" class="mb-4">This exam is published, so its settings and questions are locked.</x-alert>
    @endif
    @if ($attempts > 0)
        <x-alert type="info" class="mb-4">
            {{ $attempts === 1 ? '1 attempt has' : $attempts.' attempts have' }} been made, so its settings and questions can no longer change.
        </x-alert>
    @endif

    @if ($isDraft)
        <x-card title="Publication" class="mb-4">
            @if ($problems === [])
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-muted-foreground">No problems found. Publishing makes the exam available to students and locks it.</p>
                    @can('publish', $exam)
                        <x-button type="button" icon="send" x-data x-on:click="$dispatch('open-modal', 'publish-exam')">Publish</x-button>
                    @endcan
                </div>
            @else
                <p class="mb-2 text-sm font-medium">It cannot be published until these are fixed:</p>
                <ul class="list-disc space-y-1 pl-5 text-sm text-danger">
                    @foreach ($problems as $problem)
                        <li>{{ $problem }}</li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    @endif

    <div class="grid items-start gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <x-card title="Questions" :description="$entries->count().' of '.($exam->question_count ?? '—').' questions, '.$marks.' of '.(float) $exam->total_marks.' marks.'">
                @if ($entries->isEmpty())
                    <p class="text-sm text-muted-foreground">No questions have been added.</p>
                @else
                    <ol class="divide-y">
                        @foreach ($entries as $entry)
                            @php
                                $archivedQuestion = $entry->question->archived_at !== null || $entry->question->trashed();
                                $newer = ! $archivedQuestion && $entry->question->published_version_id !== null && $entry->question->published_version_id !== $entry->question_version_id;
                                $kept = session('conflict') === null;
                            @endphp
                            <li class="flex flex-wrap items-start gap-3 py-3 text-sm first:pt-0 last:pb-0">
                                @if ($editable)
                                    <input form="arrange" type="number" name="positions[{{ $entry->id }}]" min="1" max="10000" required
                                        value="{{ $kept ? old('positions.'.$entry->id, $loop->iteration) : $loop->iteration }}"
                                        aria-label="Position of question {{ $loop->iteration }}" class="field w-16! shrink-0 px-2! py-1!">
                                @else
                                    <span class="w-6 shrink-0 text-muted-foreground">{{ $loop->iteration }}.</span>
                                @endif
                                <div class="min-w-40 flex-1">
                                    <p class="line-clamp-2 font-medium">{{ $entry->version->preview() }}</p>
                                    <p class="text-muted-foreground">{{ $entry->version->subject->name }} · version {{ $entry->version->version_number }} · {{ $entry->version->difficulty->name }}</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-2">
                                        @if ($archivedQuestion)
                                            <x-badge color="red">Archived question</x-badge>
                                        @endif
                                        @if ($newer)
                                            <x-badge color="amber">Newer version available</x-badge>
                                        @endif
                                    </div>
                                </div>
                                @if ($editable)
                                    <div class="flex w-31 shrink-0 flex-col gap-1">
                                        <input form="arrange" type="number" name="marks[{{ $entry->id }}]" step="0.01" min="0.01" max="1000" required
                                            value="{{ $kept ? old('marks.'.$entry->id, (float) $entry->marks) : (float) $entry->marks }}"
                                            aria-label="Marks for question {{ $loop->iteration }}" class="field px-2! py-1!">
                                        <p class="text-xs text-muted-foreground">marks, −{{ (float) $entry->negative_marks }}</p>
                                        <div class="flex items-center gap-1">
                                        @foreach (['up' => ['arrow-up', $loop->first], 'down' => ['arrow-down', $loop->last]] as $direction => [$icon, $atEnd])
                                            <form method="POST" action="{{ route('admin.mock-exams.questions.move', [$exam, $entry->id]) }}">
                                                @csrf
                                                <input type="hidden" name="revision" value="{{ $exam->revision }}">
                                                <input type="hidden" name="direction" value="{{ $direction }}">
                                                <x-button variant="ghost" size="icon" :icon="$icon" :disabled="$atEnd" aria-label="Move question {{ $loop->parent->iteration }} {{ $direction }}" />
                                            </form>
                                        @endforeach
                                        <form method="POST" action="{{ route('admin.mock-exams.questions.destroy', [$exam, $entry->id]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="revision" value="{{ $exam->revision }}">
                                            <x-button variant="ghost" size="icon" icon="trash-2" aria-label="Remove question {{ $loop->iteration }}" />
                                        </form>
                                        </div>
                                    </div>
                                    @if ($newer)
                                        <form method="POST" action="{{ route('admin.mock-exams.questions.version', [$exam, $entry->id]) }}" class="w-full pl-19">
                                            @csrf
                                            <input type="hidden" name="revision" value="{{ $exam->revision }}">
                                            <x-button variant="outline" size="sm" icon="refresh-cw">Use the latest version</x-button>
                                        </form>
                                    @endif
                                @else
                                    <span class="shrink-0 text-right text-muted-foreground">{{ (float) $entry->marks }} marks<br>−{{ (float) $entry->negative_marks }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                    @if ($editable)
                        {{-- Unchanged fields are left out: two per question would pass PHP's max_input_vars on a long paper. --}}
                        <form id="arrange" method="POST" action="{{ route('admin.mock-exams.questions.update', $exam) }}" class="mt-4 flex flex-wrap items-center gap-3 border-t pt-4"
                            x-data x-on:submit="Array.from($el.elements).filter(field => field.type === 'number' && field.value === field.defaultValue).forEach(field => field.disabled = true)"
                            x-on:pageshow.window="Array.from($el.elements).forEach(field => field.disabled = false)">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="revision" value="{{ $exam->revision }}">
                            <x-button>Save order and marks</x-button>
                            <span class="text-sm text-muted-foreground">Save typed changes before using the arrows or removing a question.</span>
                        </form>
                    @endif
                @endif
            </x-card>

            <x-card title="Instructions">
                @forelse (array_filter([$exam->instructions_ne, $exam->instructions_en]) as $text)
                    <p class="whitespace-pre-line text-sm not-first:mt-3">{{ $text }}</p>
                @empty
                    <p class="text-sm text-muted-foreground">None written.</p>
                @endforelse
            </x-card>
        </div>

        <x-card title="Settings">
            <dl class="space-y-2 text-sm">
                @foreach ([
                    'Duration' => $exam->duration_minutes.' minutes',
                    'Total marks' => (float) $exam->total_marks,
                    'Pass marks' => $exam->pass_marks === null ? 'None' : (float) $exam->pass_marks,
                    'Negative marking' => ! $exam->negative_marking_enabled ? 'Off' : ($exam->negative_marking_percent === null ? 'Set per question' : (float) $exam->negative_marking_percent.'%'),
                    'Created by' => $exam->creator->name,
                    'Created' => $exam->created_at->format('j M Y, H:i'),
                    'Published' => $exam->published_at?->format('j M Y, H:i') ?? '—',
                ] as $term => $detail)
                    <div class="flex justify-between gap-3"><dt class="text-muted-foreground">{{ $term }}</dt><dd class="text-right">{{ $detail }}</dd></div>
                @endforeach
            </dl>
            @if ($exam->description)
                <p class="mt-4 border-t pt-4 text-sm whitespace-pre-line">{{ $exam->description }}</p>
            @endif
        </x-card>
    </div>

    @can('publish', $exam)
        @if ($isDraft && $problems === [])
            <x-confirm-dialog name="publish-exam" method="POST" variant="primary" title="Publish this mock exam?"
                :action="route('admin.mock-exams.publish', $exam)" confirm-label="Publish" :fields="['revision' => $exam->revision]">
                Students can start it, and its settings and questions are locked.
            </x-confirm-dialog>
        @elseif ($isPublished && $attempts === 0)
            <x-confirm-dialog name="unpublish-exam" method="POST" title="Unpublish this mock exam?"
                :action="route('admin.mock-exams.unpublish', $exam)" confirm-label="Unpublish" :fields="['revision' => $exam->revision]">
                It returns to draft and students can no longer start it.
            </x-confirm-dialog>
        @endif
    @endcan

    @can('delete', $exam)
        <x-confirm-dialog name="archive-exam" method="POST" :variant="$isArchived ? 'primary' : 'danger'"
            :title="$isArchived ? 'Restore this mock exam?' : 'Archive this mock exam?'"
            :action="route($isArchived ? 'admin.mock-exams.restore' : 'admin.mock-exams.archive', $exam)"
            :confirm-label="$isArchived ? 'Restore as draft' : 'Archive mock exam'" :fields="['revision' => $exam->revision]">
            {{ $isArchived
                ? 'It returns as a draft. Students cannot take it until it is published again.'
                : 'Students can no longer start it. Its questions and past attempts are kept, and it can be restored as a draft.' }}
        </x-confirm-dialog>
    @endcan
@endsection
