@extends('layouts.student')

@section('title', 'Bookmarks')
@section('description', 'Questions and materials you saved to come back to.')

@section('content')
    @if ($bookmarks->isEmpty())
        <x-empty-state title="Nothing saved yet" description="Use “Save” on a practice question or a material to keep it here." icon="bookmark">
            <x-button :href="route('student.practice.index')">Go to practice</x-button>
        </x-empty-state>
    @else
        <ul class="divide-y rounded-xl border bg-card">
            @foreach ($bookmarks as $bookmark)
                @php
                    $question = $bookmark->question_id !== null;
                    $target = $question ? $bookmark->question_id : $bookmark->learning_material_id;
                    $available = ($question ? $questions : $materials)->has($target);
                @endphp
                <li class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                    <span class="min-w-0 break-words">
                        <span class="block text-xs text-muted-foreground">{{ $question ? 'Question' : 'Material' }}</span>
                        @if (! $available)
                            <span class="text-muted-foreground">This {{ $question ? 'question' : 'material' }} is no longer available.</span>
                        @elseif ($question)
                            <a href="{{ route('student.practice.show', [$target, 'level' => '']) }}" data-math class="hover:text-link">{{ $bookmark->question->publishedVersion->preview() }}</a>
                        @else
                            <a href="{{ route('student.learning-materials.show', $target) }}" class="hover:text-link">{{ $bookmark->learningMaterial->title }}</a>
                        @endif
                    </span>
                    <form method="POST" action="{{ route($question ? 'student.bookmarks.destroy' : 'student.bookmarks.materials.destroy', $target) }}">
                        @csrf
                        @method('DELETE')
                        <x-button variant="ghost" size="sm" aria-label="Remove bookmark {{ $loop->iteration }}">Remove</x-button>
                    </form>
                </li>
            @endforeach
        </ul>
        <x-pagination :paginator="$bookmarks" />
    @endif
@endsection
