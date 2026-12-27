@extends('layouts.student')

@section('title', $material->title)
@section('description', collect([$material->subject->name, $material->chapter?->name, $material->topic?->name])->filter()->implode(' · '))

@section('content')
    <x-breadcrumbs full class="mb-4" :items="[['Learning materials', route('student.learning-materials.index')], [$material->title, null]]" />

    <div class="max-w-3xl space-y-4">
        @can('bookmarks.manage')
            <form method="POST" action="{{ route($bookmarked ? 'student.bookmarks.materials.destroy' : 'student.bookmarks.materials.store', $material->id) }}">
                @csrf
                @if ($bookmarked)
                    @method('DELETE')
                @endif
                <x-button variant="outline" size="sm" :icon="$bookmarked ? 'bookmark-check' : 'bookmark'" aria-pressed="{{ $bookmarked ? 'true' : 'false' }}">{{ $bookmarked ? 'Saved' : 'Save' }}</x-button>
            </form>
        @endcan

        @if ($material->description)
            <p class="whitespace-pre-line text-muted-foreground">{{ $material->description }}</p>
        @endif

        @if ($material->file_path)
            <x-card title="PDF file">
                <p class="mb-3 text-sm break-words text-muted-foreground">{{ $material->file_name }} · {{ Number::fileSize($material->file_size ?? 0, 1) }}</p>
                <div class="flex flex-wrap gap-2">
                    <x-button :href="route('student.learning-materials.file', $material->id)" target="_blank" rel="noopener" icon="external-link">Open</x-button>
                    <x-button variant="outline" :href="route('student.learning-materials.file', [$material->id, 'download' => 1])" icon="download">Download</x-button>
                </div>
            </x-card>
        @endif

        @if ($material->content)
            <x-card>
                <p data-math class="break-words whitespace-pre-line">{{ $material->content }}</p>
            </x-card>
        @endif
    </div>
@endsection
