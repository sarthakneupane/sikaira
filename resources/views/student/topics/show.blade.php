@extends('layouts.student')

@section('title', $topic->name)

@section('content')
    <x-breadcrumbs full class="mb-4" :items="[
        ['Subjects', route('student.subjects.index')],
        [$topic->chapter->subject->name, route('student.subjects.show', $topic->chapter->subject)],
        [$topic->chapter->name, null],
        [$topic->name, null],
    ]" />

    <div class="space-y-4">
        <x-card>
            @if ($topic->description)
                <p class="mb-3 whitespace-pre-line">{{ $topic->description }}</p>
            @endif
            <p class="text-sm text-muted-foreground">
                @if ($questions)
                    {{ $questions }} practice {{ Str::plural('question', $questions) }} on this topic.
                @else
                    There are no practice questions on this topic yet.
                @endif
            </p>
            @if ($questions)
                <x-button class="mt-3" :href="route('student.practice.index', ['subject' => $topic->chapter->subject_id, 'chapter' => $topic->chapter_id, 'topic' => $topic->id])" icon="circle-help">Practise this topic</x-button>
            @endif
        </x-card>

        @if ($materials->isNotEmpty())
            <x-card title="Learning materials">
                @include('student.materials.list')
            </x-card>
        @endif

        <form method="POST" action="{{ route($studied ? 'student.topics.unstudied' : 'student.topics.studied', $topic) }}" class="flex flex-wrap items-center gap-3">
            @csrf
            @if ($studied)
                @method('DELETE')
                <x-badge color="green">Studied</x-badge>
                <x-button variant="ghost" size="sm">Undo</x-button>
            @else
                <x-button variant="outline" icon="circle-check">Mark as studied</x-button>
            @endif
        </form>

        <nav aria-label="Topics" class="flex flex-wrap justify-between gap-3">
            @if ($previous)
                <x-button variant="outline" :href="route('student.topics.show', $previous)" icon="arrow-left" class="max-w-full">
                    <span class="sr-only">Previous topic:</span> <span class="truncate">{{ $previous->name }}</span>
                </x-button>
            @endif
            @if ($next)
                <x-button variant="outline" :href="route('student.topics.show', $next)" icon="arrow-right" class="ml-auto max-w-full">
                    <span class="sr-only">Next topic:</span> <span class="truncate">{{ $next->name }}</span>
                </x-button>
            @endif
        </nav>
    </div>
@endsection
