@extends('layouts.student')

@section('title', 'Subjects')
@section('description', $level ? $level->examination->name.' · '.$level->name : '')

@section('content')
    @if (! $level)
        <x-empty-state title="Choose your examination" description="Pick the level you are preparing for to see its subjects." icon="graduation-cap">
            <x-button :href="route('student.examination')">Choose examination</x-button>
        </x-empty-state>
    @elseif ($subjects->isEmpty())
        <x-empty-state title="No subjects yet" description="The subjects of this level have not been added yet." icon="book">
            <x-button variant="outline" :href="route('student.examination')">Choose another level</x-button>
        </x-empty-state>
    @else
        <x-card>
            @include('student.subjects.list', ['subjects' => $subjects])
        </x-card>
    @endif
@endsection
