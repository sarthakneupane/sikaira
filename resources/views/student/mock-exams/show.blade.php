@extends('layouts.student')

@section('title', $exam->title)
@section('description', $exam->examLevel->examination->name.' · '.$exam->examLevel->name)

@section('content')
    <x-breadcrumbs full class="mb-4" :items="[['Mock examinations', route('student.mock-exams.index')], [$exam->title, null]]" />

    <div class="space-y-4">
        @if ($exam->description)
            <p class="max-w-3xl whitespace-pre-line text-muted-foreground">{{ $exam->description }}</p>
        @endif

        <x-card title="Rules">
            <dl class="grid gap-4 sm:grid-cols-3">
                @foreach ([
                    'Questions' => $exam->question_count,
                    'Duration' => $exam->duration_minutes.' minutes',
                    'Total marks' => (float) $exam->total_marks,
                    'Pass marks' => $exam->pass_marks === null ? 'None' : (float) $exam->pass_marks,
                    'Negative marking' => ! $exam->negative_marking_enabled ? 'None' : ($exam->negative_marking_percent === null ? 'Set per question' : (float) $exam->negative_marking_percent.'% of the marks for a wrong answer'),
                ] as $label => $value)
                    <div>
                        <dt class="text-sm text-muted-foreground">{{ $label }}</dt>
                        <dd class="font-semibold">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-card>

        @if ($exam->instructions_ne || $exam->instructions_en)
            <x-card title="Instructions">
                <div class="space-y-4">
                    @if ($exam->instructions_ne)
                        <p lang="ne" class="whitespace-pre-line">{{ $exam->instructions_ne }}</p>
                    @endif
                    @if ($exam->instructions_en)
                        <p lang="en" class="whitespace-pre-line">{{ $exam->instructions_en }}</p>
                    @endif
                </div>
            </x-card>
        @endif

        <x-alert type="info">Sitting timed papers is not open yet.</x-alert>
    </div>
@endsection
