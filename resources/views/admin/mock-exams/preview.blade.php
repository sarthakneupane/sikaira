@extends('layouts.admin')

@section('title', 'Preview: '.$exam->title)
@section('description', $exam->examLevel->examination->name.' — '.$exam->examLevel->name)

@section('actions')
    <x-button variant="outline" :href="route('admin.mock-exams.show', $exam)" icon="arrow-left">Back to the exam</x-button>
    <x-button variant="outline" :href="route('admin.mock-exams.preview', ['mockExam' => $exam, 'answers' => $answers ? null : 1])" :icon="$answers ? 'eye-off' : 'check'">{{ $answers ? 'Hide answers' : 'Show answers' }}</x-button>
@endsection

@php($languages = ['ne', 'en'])

@section('content')
    <div class="max-w-3xl space-y-4">
        <x-card title="Instructions">
            <p class="text-sm font-medium">
                {{ $exam->duration_minutes }} minutes · {{ $entries->count() }} questions · {{ (float) $entries->sum('marks') }} marks
                @if ($exam->pass_marks !== null) · pass {{ (float) $exam->pass_marks }} @endif
                · {{ $exam->negative_marking_enabled ? 'marks are deducted for wrong answers' : 'no negative marking' }}
            </p>
            @foreach (array_filter([$exam->instructions_ne, $exam->instructions_en]) as $text)
                <p class="mt-3 text-sm whitespace-pre-line">{{ $text }}</p>
            @endforeach
        </x-card>

        @forelse ($entries as $entry)
            @php($version = $entry->version)
            <x-card>
                <div class="mb-2 flex justify-between gap-3 text-sm text-muted-foreground">
                    <h2 class="font-semibold text-foreground">Question {{ $loop->iteration }}</h2>
                    <span>{{ (float) $entry->marks }} marks</span>
                </div>
                @foreach ($languages as $code)
                    @if ($version->{"question_text_{$code}"})
                        <p class="mb-2 whitespace-pre-line" lang="{{ $code }}" data-math>{{ $version->{"question_text_{$code}"} }}</p>
                    @endif
                @endforeach
                @if ($version->questionImage)
                    <img src="{{ $version->questionImage->url() }}" alt="Image for question {{ $loop->iteration }}" class="max-h-80 rounded-lg border">
                @endif
                <ol class="mt-3 space-y-2">
                    @foreach ($version->options as $option)
                        <li @class(['flex items-start gap-3 rounded-lg border px-3 py-2 text-sm', 'border-success! bg-success-soft' => $answers && $option->is_correct])>
                            <span class="font-semibold">{{ chr(64 + $loop->iteration) }}.</span>
                            <span class="flex-1 space-y-1">
                                @foreach ($languages as $code)
                                    @if ($option->{"option_text_{$code}"})
                                        <span class="block whitespace-pre-line" lang="{{ $code }}" data-math>{{ $option->{"option_text_{$code}"} }}</span>
                                    @endif
                                @endforeach
                                @if ($option->image)
                                    <img src="{{ $option->image->url() }}" alt="Image for option {{ chr(64 + $loop->iteration) }}" class="max-h-40 rounded-lg border">
                                @endif
                            </span>
                            @if ($answers && $option->is_correct)
                                <span class="font-semibold text-success">Correct answer</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </x-card>
        @empty
            <x-empty-state icon="circle-help" title="No questions yet" description="Add questions to see the paper." />
        @endforelse
    </div>
@endsection
