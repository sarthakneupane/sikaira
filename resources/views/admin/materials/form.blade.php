@extends('layouts.admin')

@section('title', $material ? 'Edit material' : 'New material')
@section('description', 'Saved as a draft. Students cannot see it until it is published.')

@section('content')
    <form method="POST" action="{{ $material ? route('admin.learning-materials.update', $material) : route('admin.learning-materials.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-4">
        @csrf
        @if ($material)
            @method('PUT')
        @endif

        <x-card title="About">
            <div class="space-y-4">
                <x-input name="title" label="Title" :value="$material?->title" maxlength="255" hint="May hold both Nepali and English." />
                <x-select name="placement" label="Subject, chapter or topic" placeholder="Choose where it belongs">
                    @foreach ($subjects as $subject)
                        <optgroup label="{{ $subject->name }}">
                            <option value="subject:{{ $subject->id }}" @selected(old('placement', $placement) === "subject:{$subject->id}")>Whole subject: {{ $subject->name }}</option>
                            @foreach ($subject->chapters as $chapter)
                                <option value="chapter:{{ $chapter->id }}" @selected(old('placement', $placement) === "chapter:{$chapter->id}")>{{ $chapter->name }}</option>
                                @foreach ($chapter->topics as $topic)
                                    <option value="topic:{{ $topic->id }}" @selected(old('placement', $placement) === "topic:{$topic->id}")>— {{ $topic->name }}</option>
                                @endforeach
                            @endforeach
                        </optgroup>
                    @endforeach
                </x-select>
                <x-textarea name="description" label="Short description" :value="$material?->description" rows="2" />
            </div>
        </x-card>

        <x-card title="What students read" description="Written text, a PDF, or both.">
            <div class="space-y-4">
                <x-textarea name="content" label="Text" :value="$material?->content" rows="12" hint="Plain text. TeX may be written between \( \) or $$ $$." />
                <x-input name="file" label="PDF file" type="file" accept="application/pdf,.pdf" :hint="'PDF only, up to '.$maxMegabytes.' MB.'" />
                @if ($material?->file_path)
                    <p class="text-sm">Current file: <a class="text-link underline" href="{{ route('admin.learning-materials.file', $material) }}" target="_blank" rel="noopener">{{ $material->file_name }}</a></p>
                    <x-checkbox name="remove_file" label="Remove the current file" />
                @endif
            </div>
        </x-card>

        <div class="flex gap-2">
            <x-button>{{ $material ? 'Save changes' : 'Save draft' }}</x-button>
            <x-button variant="outline" :href="$material ? route('admin.learning-materials.show', $material) : route('admin.learning-materials.index')">Cancel</x-button>
        </div>
    </form>
@endsection
