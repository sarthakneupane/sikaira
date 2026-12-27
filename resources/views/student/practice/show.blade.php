@extends('layouts.student')

@section('title', 'Question')
@section('description', collect([$subject, $topic])->filter()->implode(' · '))

@section('content')
    @php
        $image = fn (int $media): string => route('student.practice.image', [$question['id'], $media]);
    @endphp

    <x-breadcrumbs full class="mb-4" :items="[['Practice', route('student.practice.index', $filters ?: ['level' => ''])], ['Question', null]]" />

    <div class="max-w-3xl space-y-4">
        @if ($result)
            <x-alert :type="$result->is_correct ? 'success' : 'error'" :title="$result->is_correct ? 'Correct' : 'Not quite'">
                {{ $result->is_correct ? 'Well done.' : 'The correct answer is marked below.' }}
            </x-alert>
        @endif

        <x-card>
            <div class="mb-3 flex items-center justify-between gap-3">
                <x-badge>{{ $difficulty }}</x-badge>
                @can('bookmarks.manage')
                    <form method="POST" action="{{ route($bookmarked ? 'student.bookmarks.destroy' : 'student.bookmarks.store', $question['id']) }}">
                        @csrf
                        @if ($bookmarked)
                            @method('DELETE')
                        @endif
                        {{-- Keeps a checked answer on screen after saving. --}}
                        <input type="hidden" name="answer" value="{{ $result?->id }}">
                        <x-button variant="ghost" size="sm" :icon="$bookmarked ? 'bookmark-check' : 'bookmark'" aria-pressed="{{ $bookmarked ? 'true' : 'false' }}">{{ $bookmarked ? 'Saved' : 'Save' }}</x-button>
                    </form>
                @endcan
            </div>

            <div class="space-y-2 text-lg break-words">
                @if ($question['question_text_ne'])
                    <p lang="ne" data-math class="whitespace-pre-line">{{ $question['question_text_ne'] }}</p>
                @endif
                @if ($question['question_text_en'])
                    <p lang="en" data-math class="whitespace-pre-line">{{ $question['question_text_en'] }}</p>
                @endif
            </div>

            @if ($question['question_image_id'])
                <img src="{{ $image($question['question_image_id']) }}" alt="Image for this question" class="mt-4 max-h-80 max-w-full rounded-lg border">
            @endif

            <form method="POST" action="{{ route('student.practice.answer', [$question['id'], ...($filters ?: ['level' => ''])]) }}" class="mt-5">
                @csrf
                <input type="hidden" name="version_id" value="{{ $versionId }}">

                <fieldset class="space-y-2" @disabled($result)>
                    <legend class="sr-only">Choose an answer</legend>
                    @foreach ($question['options'] as $option)
                        @php
                            $chosen = $result?->selected_option_id === $option['id'];
                            $correct = $correctOptionId === $option['id'];
                        @endphp
                        <label @class([
                            'flex items-start gap-3 rounded-lg border p-3',
                            'cursor-pointer has-checked:border-primary has-checked:bg-accent' => ! $result,
                            'border-success bg-success-soft' => $correct,
                            'border-danger bg-danger-soft' => $chosen && ! $correct,
                        ])>
                            <input type="radio" name="option_id" value="{{ $option['id'] }}" @checked($chosen) required class="mt-1 size-4 shrink-0 accent-primary">
                            <span class="min-w-0 flex-1 break-words">
                                @if ($option['option_text_ne'])
                                    <span lang="ne" data-math class="block">{{ $option['option_text_ne'] }}</span>
                                @endif
                                @if ($option['option_text_en'])
                                    <span lang="en" data-math class="block">{{ $option['option_text_en'] }}</span>
                                @endif
                                @if ($option['image_id'])
                                    <img src="{{ $image($option['image_id']) }}" alt="Image for this answer" class="mt-2 max-h-48 max-w-full rounded-lg border">
                                @endif
                                @if ($correct || $chosen)
                                    <span class="mt-1 block text-xs font-semibold">{{ $correct ? 'Correct answer' : 'Your answer' }}{{ $correct && $chosen ? ' · your answer' : '' }}</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </fieldset>
                <x-input-error name="option_id" />

                @if ($result)
                    <x-button variant="outline" class="mt-4" :href="route('student.practice.show', [$question['id'], ...($filters ?: ['level' => ''])])" icon="rotate-ccw">Try again</x-button>
                @else
                    <x-button class="mt-4">Check answer</x-button>
                @endif
            </form>
        </x-card>

        @if ($explanations)
            <x-card title="Explanation">
                <div class="space-y-3 break-words">
                    @foreach ($explanations as $language => $text)
                        <p lang="{{ $language }}" data-math class="whitespace-pre-line">{{ $text }}</p>
                    @endforeach
                </div>
            </x-card>
        @endif

        <nav aria-label="Questions" class="flex justify-between gap-3">
            @if ($previous)
                <x-button variant="outline" :href="route('student.practice.show', [$previous, ...($filters ?: ['level' => ''])])" icon="arrow-left">Previous</x-button>
            @endif
            @if ($next)
                <x-button :variant="$result ? 'primary' : 'outline'" class="ml-auto" :href="route('student.practice.show', [$next, ...($filters ?: ['level' => ''])])" icon="arrow-right">Next</x-button>
            @endif
        </nav>
    </div>
@endsection
