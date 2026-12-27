@extends('layouts.admin')

@section('title', $archived ? 'Archived Mock Exams' : 'Mock Examinations')
@section('description', $archived ? 'Out of use. Attempts and questions are kept.' : 'Timed papers built from published questions.')

@can('create', App\Models\MockExam::class)
    @section('actions')
        <x-button :href="route('admin.mock-exams.create')" icon="plus">Create mock exam</x-button>
    @endsection
@endcan

@php($route = $archived ? 'admin.mock-exams.archived' : 'admin.mock-exams.index')

@section('content')
    <form method="GET" action="{{ route($route) }}" class="mb-4 flex flex-wrap items-center gap-2.5" x-data x-on:change="if ($event.target.tagName === 'SELECT') $el.submit()">
        <div class="relative min-w-0 flex-1 sm:w-80 sm:flex-none">
            <label for="q" class="sr-only">Search titles</label>
            <x-lucide-search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search titles" class="field py-1.5! pl-9!">
        </div>
        <div class="w-full sm:w-72">
            <x-select name="level" label="Level" :options="$levels" :selected="$filters['level'] ?? null" placeholder="Any level" label-hidden class="py-1.5!" />
        </div>
        @unless ($archived)
            <div class="w-full sm:w-44">
                <x-select name="status" label="Status" :options="$statuses" :selected="$filters['status'] ?? null" placeholder="Any status" label-hidden class="py-1.5!" />
            </div>
        @endunless
        <x-button variant="outline" size="sm">Search</x-button>
        @if ($filters)
            <x-button variant="link" size="sm" :href="route($route)">Clear all</x-button>
        @endif
    </form>

    @if ($exams->isEmpty())
        <x-empty-state icon="timer" :title="$filters ? 'Nothing matches these filters' : ($archived ? 'Nothing is archived' : 'No mock exams yet')"
            :description="$filters ? 'Change or clear the filters.' : ($archived ? 'Archived mock exams appear here.' : 'Create the first mock exam to get started.')" />
    @else
        {{-- Positioned, so the hidden column heading stays inside the scrolling table. --}}
        <x-table class="relative">
            <x-slot:head>
                <tr>
                    <th>Title</th><th>Examination / level</th><th>Questions</th><th>Marks</th>
                    <th>Duration</th><th>Status</th><th>Updated</th><th><span class="sr-only">Actions</span></th>
                </tr>
            </x-slot:head>
            @foreach ($exams as $exam)
                <tr>
                    <td class="min-w-64 font-medium">{{ $exam->title }}</td>
                    <td class="min-w-48 text-muted-foreground">{{ $exam->examLevel->examination->name }}<br>{{ $exam->examLevel->name }}</td>
                    <td class="whitespace-nowrap">{{ $exam->exam_questions_count }} of {{ $exam->question_count ?? '—' }}</td>
                    <td>{{ (float) $exam->total_marks }}</td>
                    <td class="whitespace-nowrap">{{ $exam->duration_minutes }} min</td>
                    <td><x-badge :color="match ($exam->status->value) { 'published' => 'green', 'archived' => 'red', default => 'slate' }">{{ ucfirst($exam->status->value) }}</x-badge></td>
                    <td class="whitespace-nowrap text-muted-foreground">{{ $exam->updated_at->diffForHumans() }}</td>
                    <td><x-button variant="ghost" size="sm" :href="route('admin.mock-exams.show', $exam)" aria-label="View {{ $exam->title }}">View</x-button></td>
                </tr>
            @endforeach
        </x-table>
    @endif

    <x-pagination :paginator="$exams" :per-page-options="$pageSizes" class="mt-auto pt-6" />
@endsection
