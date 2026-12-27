@extends('layouts.admin')

@section('title', 'Academic overview')
@section('description', 'Examinations, their levels, and the subjects and chapters taught in them.')

@section('content')
    @forelse ($examinations as $examination)
        <x-card class="mb-4" :title="$examination->name">
            <x-slot:actions>
                @if ($examination->status->value === 'inactive')
                    <x-badge>Inactive</x-badge>
                @endif
            </x-slot:actions>
            @forelse ($examination->levels as $level)
                <details class="border-t py-2 first:border-t-0" open>
                    <summary class="cursor-pointer font-medium">
                        <a class="hover:underline" href="{{ route('admin.subjects.index', ['level' => $level->id]) }}">{{ $level->name }}</a>
                        @if ($level->status->value === 'inactive') <x-badge>Inactive</x-badge> @endif
                    </summary>
                    <ul class="mt-2 ml-5 space-y-1">
                        @forelse ($level->subjects as $subject)
                            <li>
                                <details>
                                    <summary class="cursor-pointer text-sm">
                                        <a class="text-link hover:underline" href="{{ route('admin.chapters.index', ['subject' => $subject->id]) }}">{{ $subject->name }}</a>
                                        <span class="text-muted-foreground">· {{ $subject->chapters->count() }} {{ Str::plural('chapter', $subject->chapters->count()) }}</span>
                                        @if ($subject->status->value === 'inactive') <x-badge>Inactive</x-badge> @endif
                                    </summary>
                                    <ul class="mt-1 ml-5 space-y-1 text-sm">
                                        @foreach ($subject->chapters as $chapter)
                                            <li>
                                                <a class="hover:underline" href="{{ route('admin.topics.index', ['chapter' => $chapter->id]) }}">{{ $chapter->name }}</a>
                                                <span class="text-muted-foreground">· {{ $chapter->topics_count }} {{ Str::plural('topic', $chapter->topics_count) }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            </li>
                        @empty
                            <li class="text-sm text-muted-foreground">No subjects yet.</li>
                        @endforelse
                    </ul>
                </details>
            @empty
                <p class="text-sm text-muted-foreground">No levels yet.</p>
            @endforelse
        </x-card>
    @empty
        <x-empty-state title="No examinations yet" description="Create an examination to start the hierarchy.">
            @can('create', App\Models\Examination::class)
                <x-button :href="route('admin.examinations.create')" icon="plus">New examination</x-button>
            @endcan
        </x-empty-state>
    @endforelse
@endsection
