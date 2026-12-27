@extends('layouts.student')

@section('title', 'Practice')
@section('description', 'Answer at your own pace. Nothing here is timed.')

@section('content')
    <x-card class="mb-4">
        {{-- Changing a list reloads it, because the lists after it depend on it. --}}
        <form method="GET" action="{{ route('student.practice.index') }}" class="grid gap-3 sm:grid-cols-3" x-data x-on:change="$el.submit()">
            @foreach (['examination' => 'Examination', 'level' => 'Level', 'subject' => 'Subject', 'chapter' => 'Chapter', 'topic' => 'Topic', 'difficulty' => 'Difficulty'] as $name => $label)
                <x-select :name="$name" :label="$label" :options="$choices[$name]" :selected="$filters[$name] ?? null" placeholder="All" />
            @endforeach
            <noscript><x-button>Apply</x-button></noscript>
        </form>
    </x-card>

    @if ($questions->isEmpty())
        <x-empty-state title="No questions here yet" description="Try fewer filters." icon="circle-help">
            <x-button variant="outline" :href="route('student.practice.index', ['level' => ''])">Show all questions</x-button>
        </x-empty-state>
    @else
        <p class="mb-2 text-sm text-muted-foreground">{{ $questions->total() }} {{ Str::plural('question', $questions->total()) }}</p>
        <ul class="divide-y rounded-xl border bg-card">
            @foreach ($questions as $question)
                <li>
                    <a href="{{ route('student.practice.show', [$question->id, ...($filters ?: ['level' => ''])]) }}" class="flex items-start justify-between gap-3 px-4 py-3 text-sm hover:bg-muted">
                        <span data-math class="min-w-0 break-words">{{ $question->publishedVersion->preview() }}</span>
                        <x-badge class="shrink-0">{{ $question->publishedVersion->difficulty->name }}</x-badge>
                    </a>
                </li>
            @endforeach
        </ul>
        <x-pagination :paginator="$questions" />
    @endif
@endsection
