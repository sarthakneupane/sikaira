@extends('layouts.admin')

@section('title', 'Review question #'.$question->id)
@section('description', 'Approving publishes exactly what you see here.')

@section('actions')
    <x-button variant="outline" :href="route('admin.questions.reviews')" icon="arrow-left">Pending reviews</x-button>
    <x-button variant="outline" :href="route('admin.questions.show', $question)">All versions</x-button>
@endsection

@php
    // What the reviewer compares, as plain values of one version.
    $facts = fn ($version): array => [
        'Levels' => $version->levels->map(fn ($level) => $level->examination->name.' — '.$level->name)->sort()->join(', '),
        'Subject' => $version->subject->name,
        'Chapter' => $version->chapter?->name ?? '—',
        'Topic' => $version->topic?->name ?? '—',
        'Difficulty' => $version->difficulty->name,
        'Marks' => $version->marks,
        'Negative marks' => $version->negative_marks,
    ];
    $content = fn ($version): array => [
        'Nepali question' => $version->question_text_ne,
        'English question' => $version->question_text_en,
        'Question image' => $version->question_image_id,
        'Options' => $version->options->map->only(['option_text_ne', 'option_text_en', 'image_id'])->all(),
        'Correct answer' => $version->options->search(fn ($option) => $option->is_correct),
        'Explanation' => [$version->explanation_ne, $version->explanation_en],
    ];
    $changed = $submitted && $live
        ? collect($content($submitted) + $facts($submitted))->filter(fn ($value, $key) => $value !== ($content($live) + $facts($live))[$key])->keys()
        : collect();
@endphp

@section('content')
    @if (session('conflict'))
        <x-alert type="error" class="mb-4">{{ session('conflict') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">{{ $errors->first() }}</x-alert>
    @endif

    @if (! $submitted)
        <x-empty-state icon="circle-check" title="Nothing is waiting for review" description="This question has no version in review. See its history below." />
    @else
        @if ($question->archived_at)
            <x-alert type="warning" class="mb-4">This question is archived. Restore it before deciding.</x-alert>
        @endif
        @if ($live)
            <x-alert type="info" class="mb-4">
                Changed from the live version: {{ $changed->join(', ') ?: 'nothing' }}.
                @if ($examCount) {{ $examCount }} mock exam {{ Str::plural('entry', $examCount) }} keep the version they use. @endif
            </x-alert>
        @endif

        <div @class(['grid items-start gap-4', 'lg:grid-cols-2' => $live])>
            @foreach (array_filter(['Submitted' => $submitted, 'Live now' => $live]) as $heading => $version)
                <x-card :title="$heading.' · version '.$version->version_number" :description="'By '.$version->creator->name">
                    <dl class="mb-4 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 rounded-lg bg-muted px-3 py-2 text-[13px]">
                        @foreach ($facts($version) as $term => $value)
                            <dt class="text-muted-foreground">{{ $term }}</dt>
                            <dd @class(['font-semibold text-warning' => $heading === 'Submitted' && $changed->contains($term)])>{{ $value }}</dd>
                        @endforeach
                    </dl>
                    @include('admin.questions.content', ['version' => $version])
                </x-card>
            @endforeach
        </div>

        @unless ($question->archived_at)
            <x-card title="Decision" description="A comment is required to send back or reject." class="mt-4">
                <form id="review-form" method="POST" action="{{ route('admin.questions.publish', $question) }}">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $question->revision }}">
                    <x-textarea name="comment" label="Comment to the author" rows="3" maxlength="2000" />
                    <div class="mt-3 flex flex-wrap justify-end gap-2">
                        @can('review', $question)
                            <x-button type="button" variant="outline" x-data x-on:click="$dispatch('open-modal', 'reject-version')">Reject</x-button>
                            <x-button variant="secondary" formaction="{{ route('admin.questions.send-back', $question) }}">Send back</x-button>
                        @endcan
                        @can('publish', $question)
                            <x-button icon="check">Approve and publish</x-button>
                        @endcan
                    </div>
                </form>
            </x-card>

            <x-modal name="reject-version" title="Reject this version?">
                <p class="text-sm text-muted-foreground">It is closed for good and stays in the history. The author would have to start a new version. Your comment is the reason.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <x-button variant="outline" type="button" x-on:click="$el.closest('dialog').close()" autofocus>Cancel</x-button>
                    <x-button variant="danger" form="review-form" formaction="{{ route('admin.questions.reject', $question) }}">Reject version</x-button>
                </div>
            </x-modal>
        @endunless
    @endif

    <div class="mt-4">
        @include('admin.questions.history')
    </div>
@endsection
