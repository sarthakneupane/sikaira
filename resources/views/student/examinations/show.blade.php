@extends('layouts.student')

@section('title', $examination->name)
@section('description', $examination->organization ?? '')

@section('content')
    <x-breadcrumbs full class="mb-4" :items="[['Examinations', route('student.examinations.index')], [$examination->name, null]]" />

    <div class="space-y-6">
        @if ($examination->description)
            <p class="max-w-3xl text-muted-foreground">{{ $examination->description }}</p>
        @endif

        @foreach ($examination->levels as $level)
            <x-card :title="$level->name" :description="$level->description">
                @if ($level->subjects->isEmpty())
                    <p class="text-sm text-muted-foreground">The subjects of this level have not been added yet.</p>
                @else
                    @include('student.subjects.list', ['subjects' => $level->subjects])
                @endif
            </x-card>
        @endforeach

        <section aria-labelledby="mocks-heading" class="space-y-3">
            <h2 id="mocks-heading" class="text-lg">Mock examinations</h2>
            @if ($mockExams->isEmpty())
                <p class="text-sm text-muted-foreground">No mock examination has been published for this examination yet.</p>
            @else
                @include('student.mock-exams.list', ['mockExams' => $mockExams])
            @endif
        </section>
    </div>
@endsection
