@extends('layouts.student')

@section('title', $subject->name)
@section('description', $subject->description ?? '')

@section('content')
    <x-breadcrumbs full class="mb-4" :items="[['Subjects', route('student.subjects.index')], [$subject->name, null]]" />

    <div class="space-y-4">
        @if ($materialCount)
            <x-button variant="outline" :href="route('student.learning-materials.index', ['subject' => $subject->id])" icon="file-text">{{ $materialCount }} learning {{ Str::plural('material', $materialCount) }}</x-button>
        @endif

        @forelse ($subject->chapters as $chapter)
            <x-card :title="$chapter->name" :description="$chapter->description">
                @if ($chapter->topics->isEmpty())
                    <p class="text-sm text-muted-foreground">No topics yet.</p>
                @else
                    <ul class="divide-y">
                        @foreach ($chapter->topics as $topic)
                            <li>
                                <a href="{{ route('student.topics.show', $topic) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-2.5 text-sm hover:bg-muted">
                                    <span class="flex items-center gap-2">
                                        @if (in_array($topic->id, $studied, true))
                                            <x-lucide-circle-check class="size-4 shrink-0 text-success" aria-hidden="true" />
                                            <span class="sr-only">Studied:</span>
                                        @endif
                                        {{ $topic->name }}
                                    </span>
                                    @if ($count = $questionCounts->get($topic->id))
                                        <x-badge color="indigo" class="shrink-0">{{ $count }} {{ Str::plural('question', $count) }}</x-badge>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        @empty
            <x-empty-state title="No chapters yet" description="The syllabus of this subject has not been added yet." icon="list-tree" />
        @endforelse
    </div>
@endsection
