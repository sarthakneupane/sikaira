@extends('layouts.admin')

@section('title', 'Question #'.$question->id)
@section('description', 'Versions, placement and history.')

@section('actions')
    <x-button variant="outline" :href="route('admin.questions.index')" icon="arrow-left">All questions</x-button>
    @can('delete', $question)
        <x-button type="button" variant="outline" icon="archive" x-data x-on:click="$dispatch('open-modal', 'archive-question')">{{ $question->archived_at ? 'Restore' : 'Archive' }}</x-button>
    @endcan
    @unless ($question->archived_at)
        @if ($question->openVersion?->status === App\Enums\ContentStatus::Review)
            @can('review', $question)
                <x-button :href="route('admin.questions.review', $question)" icon="clipboard-check">Review</x-button>
            @endcan
        @endif
        @can('update', $question)
            <x-button :href="route('admin.questions.edit', $question)" icon="square-pen">Edit</x-button>
        @endcan
    @endunless
@endsection

@php
    $state = $question->state();
    $isLive = fn ($version) => $live && $version->id === $live->id;
    $date = fn ($value) => $value?->format('j M Y, H:i') ?? '—';
    $versionLabel = fn ($version) => match (true) {
        $isLive($version) => 'Published, live',
        $version->status === App\Enums\ContentStatus::Published => 'Published, replaced',
        $version->status === App\Enums\ContentStatus::Review => 'In review',
        $version->status === App\Enums\ContentStatus::Rejected => 'Rejected',
        default => ucfirst($version->status->value),
    };
@endphp

@section('content')
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <x-badge :color="$state->color()">{{ $state->label() }}</x-badge>
        @if ($question->archived_at) <x-badge color="red">Archived</x-badge> @endif
    </div>

    @if (session('conflict'))
        <x-alert type="error" class="mb-4">{{ session('conflict') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">{{ $errors->first() }}</x-alert>
    @endif

    @if ($shown && $live && ! $isLive($shown))
        <x-alert type="warning" class="mb-4">
            You are viewing version {{ $shown->version_number }}, which is not live. Students are given version {{ $live->version_number }}.
            <a class="font-semibold underline" href="{{ route('admin.questions.show', ['question' => $question, 'version' => $live->version_number]) }}">View the live version</a>
        </x-alert>
    @elseif ($shown && ! $live)
        <x-alert type="info" class="mb-4">Nothing is published yet, so students cannot be given this question.</x-alert>
    @endif

    <div class="grid items-start gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            @if ($shown)
                <x-card :title="'Version '.$shown->version_number" :description="$versionLabel($shown)">
                    @include('admin.questions.content', ['version' => $shown])
                </x-card>
            @else
                <x-empty-state title="This question has no versions" />
            @endif

            <x-card title="Version history" description="Oldest first.">
                <ol class="divide-y">
                    @foreach ($versions as $version)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="space-y-1 text-sm">
                                <p class="flex flex-wrap items-center gap-2 font-semibold">
                                    Version {{ $version->version_number }}
                                    <x-badge :color="$isLive($version) ? 'green' : match ($version->status) { App\Enums\ContentStatus::Review => 'amber', App\Enums\ContentStatus::Rejected => 'red', default => 'slate' }">{{ $versionLabel($version) }}</x-badge>
                                </p>
                                <p class="text-muted-foreground">Created {{ $date($version->created_at) }} by {{ $version->creator->name }} · last changed {{ $date($version->updated_at) }}</p>
                                @if ($version->published_at)
                                    <p class="text-muted-foreground">Published {{ $date($version->published_at) }}{{ $version->reviewer ? ', reviewed by '.$version->reviewer->name : '' }}</p>
                                @endif
                                <p class="text-muted-foreground">{{ $version->difficulty->name }} · {{ $version->marks }} marks, {{ $version->negative_marks }} negative</p>
                            </div>
                            @if ($shown && $version->id === $shown->id)
                                <span class="text-sm text-muted-foreground">Viewing</span>
                            @else
                                <x-button variant="outline" size="sm" :href="route('admin.questions.show', ['question' => $question, 'version' => $version->version_number])"
                                    aria-label="View version {{ $version->version_number }}">View</x-button>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </x-card>

            @include('admin.questions.history')
        </div>

        <div class="space-y-4">
            <x-card title="Placement" :description="$shown ? 'Of version '.$shown->version_number.'.' : null">
                <dl class="space-y-2 text-sm">
                    @foreach ([
                        'Examination and level' => $shown?->levels->map(fn ($level) => $level->examination->name.' — '.$level->name)->join(', ') ?: 'Not assigned',
                        'Subject' => $shown?->subject->name ?? '—',
                        'Chapter' => $shown?->chapter?->name ?? '—',
                        'Topic' => $shown?->topic?->name ?? '—',
                        'Tags (all versions)' => $question->tags->pluck('name')->join(', ') ?: '—',
                    ] as $term => $detail)
                        <div><dt class="text-muted-foreground">{{ $term }}</dt><dd>{{ $detail }}</dd></div>
                    @endforeach
                </dl>
            </x-card>
            <x-card title="Details">
                <dl class="space-y-2 text-sm">
                    @foreach ([
                        'Type' => 'Single choice',
                        'Difficulty' => $shown?->difficulty->name ?? '—',
                        'Marks' => $shown?->marks ?? '—',
                        'Negative marks' => $shown?->negative_marks ?? '—',
                        'Author' => $question->creator->name,
                        'Created' => $date($question->created_at),
                        'Last updated' => $date($versions->pluck('updated_at')->push($question->updated_at)->max()),
                    ] as $term => $detail)
                        <div class="flex justify-between gap-3"><dt class="text-muted-foreground">{{ $term }}</dt><dd class="text-right">{{ $detail }}</dd></div>
                    @endforeach
                </dl>
            </x-card>
            <x-card title="Mock examinations" description="Each keeps the version it was given.">
                <ul class="space-y-2 text-sm">
                    @forelse ($question->examEntries as $entry)
                        <li class="flex justify-between gap-3">
                            <span>{{ $entry->mockExam->title }}@if ($entry->mockExam->trashed()) <span class="text-muted-foreground">(deleted)</span>@endif</span>
                            <span class="shrink-0 text-muted-foreground">version {{ $entry->version->version_number }}</span>
                        </li>
                    @empty
                        <li class="text-muted-foreground">Not used in any mock exam.</li>
                    @endforelse
                </ul>
            </x-card>
        </div>
    </div>

    @can('delete', $question)
        <x-confirm-dialog name="archive-question" method="POST" :variant="$question->archived_at ? 'primary' : 'danger'"
            :title="$question->archived_at ? 'Restore this question?' : 'Archive this question?'"
            :action="route($question->archived_at ? 'admin.questions.restore' : 'admin.questions.archive', $question)"
            :confirm-label="$question->archived_at ? 'Restore question' : 'Archive question'" :fields="['revision' => $question->revision]">
            {{ $question->archived_at ? 'It returns to the normal listings and can be added to mock exams again.' : 'It leaves the normal listings and cannot be added to new mock exams. Nothing is removed, and you can restore it.' }}
        </x-confirm-dialog>
    @endcan
@endsection
