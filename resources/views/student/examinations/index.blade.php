@extends('layouts.student')

@section('title', 'Examinations')
@section('description', 'See what each examination covers.')

@section('content')
    @if ($examinations->isEmpty())
        <x-empty-state title="No examinations yet" description="Please check back soon." icon="graduation-cap" />
    @else
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($examinations as $examination)
                <x-card :title="$examination->name" :description="$examination->description" class="flex flex-col">
                    <ul class="mb-4 flex flex-wrap gap-2">
                        @foreach ($examination->levels as $level)
                            <li><x-badge>{{ $level->name }}</x-badge></li>
                        @endforeach
                    </ul>
                    <x-button variant="outline" :href="route('student.examinations.show', $examination)" class="mt-auto self-start" aria-label="View syllabus and exams: {{ $examination->name }}">View syllabus and exams</x-button>
                </x-card>
            @endforeach
        </div>
    @endif
@endsection
