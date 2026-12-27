@extends('layouts.admin')

@section('title', 'Learning materials')
@section('description', 'PDF files and written notes for students.')

@can('create', App\Models\LearningMaterial::class)
    @section('actions')
        <x-button :href="route('admin.learning-materials.create')" icon="plus">New material</x-button>
    @endsection
@endcan

@section('content')
    <form method="GET" action="{{ route('admin.learning-materials.index') }}" class="mb-4 flex flex-wrap items-center gap-2.5" x-data x-on:change="if ($event.target.tagName === 'SELECT') $el.submit()">
        <div class="relative min-w-0 flex-1 sm:w-80 sm:flex-none">
            <label for="q" class="sr-only">Search titles</label>
            <x-lucide-search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search titles" class="field py-1.5! pl-9!">
        </div>
        <div class="w-full sm:w-72">
            <x-select name="subject" label="Subject" :options="$subjects" :selected="$filters['subject'] ?? null" placeholder="Any subject" label-hidden class="py-1.5!" />
        </div>
        <div class="w-full sm:w-44">
            <x-select name="status" label="Status" :options="$statuses" :selected="$filters['status'] ?? null" placeholder="Draft or published" label-hidden class="py-1.5!" />
        </div>
        <x-button variant="outline" size="sm">Search</x-button>
        @if ($filters)
            <x-button variant="link" size="sm" :href="route('admin.learning-materials.index')">Clear all</x-button>
        @endif
    </form>

    @if ($materials->isEmpty())
        <x-empty-state icon="file-text" :title="$filters ? 'Nothing matches these filters' : 'No materials yet'"
            :description="$filters ? 'Change or clear the filters.' : 'Add the first PDF or note.'" />
    @else
        <x-table class="relative">
            <x-slot:head>
                <tr><th>Title</th><th>Placed under</th><th>File</th><th>Status</th><th>Updated</th><th><span class="sr-only">Actions</span></th></tr>
            </x-slot:head>
            @foreach ($materials as $material)
                <tr>
                    <td class="min-w-64 font-medium">{{ $material->title }}</td>
                    <td class="min-w-48 text-muted-foreground">{{ collect([$material->subject->name, $material->chapter?->name, $material->topic?->name])->filter()->implode(' › ') }}</td>
                    <td class="whitespace-nowrap">{{ $material->file_size ? Number::fileSize($material->file_size, 1) : 'Text only' }}</td>
                    <td>
                        <x-badge :color="$material->trashed() ? 'red' : ($material->status->value === 'published' ? 'green' : 'slate')">{{ $material->trashed() ? 'Archived' : ucfirst($material->status->value) }}</x-badge>
                    </td>
                    <td class="whitespace-nowrap text-muted-foreground">{{ $material->updated_at->diffForHumans() }}</td>
                    <td><x-button variant="ghost" size="sm" :href="route('admin.learning-materials.show', $material)" aria-label="View {{ $material->title }}">View</x-button></td>
                </tr>
            @endforeach
        </x-table>
    @endif

    <x-pagination :paginator="$materials" class="mt-auto pt-6" />
@endsection
