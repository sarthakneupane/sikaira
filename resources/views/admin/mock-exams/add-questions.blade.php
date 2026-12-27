@extends('layouts.admin')

@section('title', 'Add questions')
@section('description', $exam->title.' — holds '.$held.' of '.($exam->question_count ?? '—').'. Only published questions set for '.$exam->examLevel->name.' that it does not already hold are listed.')

@section('actions')
    <x-button variant="outline" :href="route('admin.mock-exams.show', $exam)" icon="arrow-left">Back to the exam</x-button>
@endsection

@php($route = route('admin.mock-exams.questions.create', $exam))

@section('content')
    @if (session('conflict'))
        <x-alert type="error" class="mb-4">{{ session('conflict') }} The list is current now; choose again.</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">{{ $errors->first() }}</x-alert>
    @endif

    <form method="GET" action="{{ $route }}" class="mb-4 space-y-2.5" x-data x-on:change="if ($event.target.tagName === 'SELECT') $el.submit()">
        <div class="flex items-center gap-2.5">
            <div class="relative min-w-0 flex-1 sm:w-80 sm:flex-none">
                <label for="q" class="sr-only">Search question text</label>
                <x-lucide-search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search question text" class="field py-1.5! pl-9!">
            </div>
            <x-button variant="outline" size="sm">Search</x-button>
            @if ($filters)
                <x-button variant="link" size="sm" :href="$route">Clear all</x-button>
            @endif
        </div>
        <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['subject' => 'Subject', 'chapter' => 'Chapter', 'topic' => 'Topic', 'difficulty' => 'Difficulty'] as $key => $label)
                @php($selected = $filters[$key] ?? null)
                <x-select :name="$key" :label="$label" :options="$options[$key]" :selected="$selected instanceof BackedEnum ? $selected->value : $selected"
                    :placeholder="'Any '.strtolower($label)" label-hidden class="py-1.5!" />
            @endforeach
        </div>
    </form>

    @if ($questions->isEmpty())
        <x-empty-state icon="circle-help" :title="$filters ? 'Nothing matches these filters' : 'No more questions for this level'"
            :description="$filters ? 'Change or clear the filters.' : 'Publish more questions for this level to add them here.'" />
    @else
        <form method="POST" action="{{ route('admin.mock-exams.questions.store', $exam) }}" x-data="{ count: 0 }"
            x-on:change="count = $el.querySelectorAll('[name=\'question_ids[]\']:checked').length">
            @csrf
            <input type="hidden" name="revision" value="{{ $exam->revision }}">

            <x-table>
                <x-slot:head>
                    <tr>
                        <th class="w-10">
                            <input type="checkbox" class="size-4 rounded accent-primary" aria-label="Select all on this page"
                                x-on:change="$root.querySelectorAll('[name=\'question_ids[]\']').forEach(box => box.checked = $el.checked)">
                        </th>
                        <th>Question</th><th>Subject</th><th>Chapter</th><th>Difficulty</th><th>Marks</th>
                    </tr>
                </x-slot:head>
                @foreach ($questions as $question)
                    @php($version = $question->publishedVersion)
                    <tr>
                        <td><input type="checkbox" id="question-{{ $question->id }}" name="question_ids[]" value="{{ $question->id }}" class="size-4 rounded accent-primary"></td>
                        <td class="min-w-64"><label for="question-{{ $question->id }}" class="line-clamp-2 font-medium">{{ $version->preview() }}</label></td>
                        <td class="min-w-40">{{ $version->subject->name }}</td>
                        <td class="min-w-48 text-muted-foreground">{{ $version->chapter?->name ?? '—' }}</td>
                        <td>{{ $version->difficulty->name }}</td>
                        <td>{{ (float) $version->marks }}</td>
                    </tr>
                @endforeach
            </x-table>

            <div class="sticky bottom-0 mt-4 flex flex-wrap items-center gap-3 border-t bg-surface py-3">
                <x-button icon="plus">Add selected</x-button>
                <span class="text-sm text-muted-foreground" aria-live="polite"><span x-text="count">0</span> selected. Ticks are kept for this page only.</span>
            </div>
        </form>
    @endif

    <x-pagination :paginator="$questions" :per-page-options="$pageSizes" class="mt-auto pt-6" />
@endsection
