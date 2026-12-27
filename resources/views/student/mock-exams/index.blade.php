@extends('layouts.student')

@section('title', 'Mock examinations')
@section('description', 'Read the rules of each paper before you sit it.')

@section('content')
    @if ($mockExams->isEmpty())
        <x-empty-state title="No mock examinations yet" description="Published papers will appear here." icon="timer" />
    @else
        @include('student.mock-exams.list')
    @endif
@endsection
