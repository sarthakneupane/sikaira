@extends('layouts.student')

@section('title', 'My examination')
@section('description', 'Choose the examination level you are preparing for.')

@section('content')
    @if ($examinations->isEmpty())
        <x-empty-state title="No examinations yet" description="Please check back soon." icon="graduation-cap" />
    @else
        <form method="POST" action="{{ route('student.examination.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <x-input-error name="exam_level_id" />

            @foreach ($examinations as $examination)
                <x-card :title="$examination->name" :description="$examination->description">
                    <fieldset class="space-y-3">
                        <legend class="sr-only">{{ $examination->name }} levels</legend>
                        @foreach ($examination->levels as $level)
                            <x-radio name="exam_level_id" :label="$level->name" :value="$level->id" :checked="$chosen === $level->id" />
                        @endforeach
                    </fieldset>
                </x-card>
            @endforeach

            <x-button>Save choice</x-button>
        </form>
    @endif
@endsection
