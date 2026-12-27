@extends('layouts.admin')

@section('title', $material->title)
@section('description', collect([$material->subject->name, $material->chapter?->name, $material->topic?->name])->filter()->implode(' › '))

@section('actions')
    @if ($material->trashed())
        @can('delete', $material)
            <form method="POST" action="{{ route('admin.learning-materials.restore', $material) }}">
                @csrf
                @method('DELETE')
                <x-button icon="rotate-ccw">Restore</x-button>
            </form>
        @endcan
    @else
        @if ($material->status->value === 'draft')
            @can('update', $material)
                <x-button variant="outline" :href="route('admin.learning-materials.edit', $material)" icon="pencil">Edit</x-button>
            @endcan
        @endif
        @can('publish', $material)
            <form method="POST" action="{{ route($material->status->value === 'published' ? 'admin.learning-materials.unpublish' : 'admin.learning-materials.publish', $material) }}">
                @csrf
                @if ($material->status->value === 'published')
                    @method('DELETE')
                    <x-button variant="outline">Unpublish</x-button>
                @else
                    <x-button icon="circle-check">Publish</x-button>
                @endif
            </form>
        @endcan
        @can('delete', $material)
            <x-button type="button" variant="outline" icon="archive" x-data x-on:click="$dispatch('open-modal', 'archive-material')">Archive</x-button>
        @endcan
    @endif
@endsection

@section('content')
    @error('status')
        <x-alert type="error" class="mb-4 max-w-3xl">{{ $message }}</x-alert>
    @enderror

    <div class="max-w-3xl space-y-4">
        <p>
            <x-badge :color="$material->trashed() ? 'red' : ($material->status->value === 'published' ? 'green' : 'slate')">{{ $material->trashed() ? 'Archived' : ucfirst($material->status->value) }}</x-badge>
            <span class="ml-2 text-sm text-muted-foreground">Added by {{ $material->creator->name }}</span>
        </p>
        @if ($material->description)
            <p class="whitespace-pre-line text-muted-foreground">{{ $material->description }}</p>
        @endif
        @if ($material->file_path)
            <x-card title="File">
                <p class="text-sm break-words">{{ $material->file_name }} · {{ Number::fileSize($material->file_size ?? 0, 1) }}</p>
                @unless ($material->trashed())
                    <x-button variant="outline" size="sm" class="mt-3" :href="route('admin.learning-materials.file', $material)" target="_blank" rel="noopener">Open PDF</x-button>
                @endunless
            </x-card>
        @endif
        @if ($material->content)
            <x-card title="Text">
                <p data-math class="break-words whitespace-pre-line">{{ $material->content }}</p>
            </x-card>
        @endif
    </div>

    @if (! $material->trashed())
        @can('delete', $material)
            <x-confirm-dialog name="archive-material" title="Archive this material?" :action="route('admin.learning-materials.archive', $material)" confirm-label="Archive">
                Students will no longer see it. It can be restored later.
            </x-confirm-dialog>
        @endcan
    @endif
@endsection
