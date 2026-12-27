@extends('layouts.student')

@section('title', 'Learning materials')
@section('description', 'Notes and PDF files to study from.')

@section('content')
    <form method="GET" action="{{ route('student.learning-materials.index') }}" class="mb-4 grid gap-3 sm:grid-cols-2" x-data x-on:change="$el.submit()">
        <x-select name="examination" label="Examination" :options="$examinations" :selected="$filters['examination'] ?? null" placeholder="All" />
        <x-select name="subject" label="Subject" :options="$subjects" :selected="$filters['subject'] ?? null" placeholder="All" />
        <noscript><x-button>Apply</x-button></noscript>
    </form>

    @if ($materials->isEmpty())
        <x-empty-state title="No materials here yet" description="Published notes and files will appear here." icon="file-text">
            @if ($filters)
                <x-button variant="outline" :href="route('student.learning-materials.index')">Show all materials</x-button>
            @endif
        </x-empty-state>
    @else
        <x-card>
            @include('student.materials.list')
        </x-card>
        <x-pagination :paginator="$materials" />
    @endif
@endsection
