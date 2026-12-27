@extends('layouts.admin')

@section('title', $title)
@section('description', match ($scope) {
    'published' => 'Questions students can be given. A newer draft, if any, is not live.',
    'reviews' => 'Versions waiting for a reviewer.',
    'archived' => 'Out of use. Nothing is deleted, and mock exams that include them still work.',
    default => 'Every question in the bank.',
})

@can('create', App\Models\Question::class)
    @section('actions')
        <x-button :href="route('admin.questions.create')" icon="plus">Create question</x-button>
    @endsection
@endcan

@php
    $route = 'admin.questions.'.($scope === 'all' ? 'index' : $scope);
    $labels = ['examination' => 'Examination', 'level' => 'Level', 'subject' => 'Subject', 'chapter' => 'Chapter', 'topic' => 'Topic', 'difficulty' => 'Difficulty', 'status' => 'Status', 'author' => 'Author'];
    $selected = fn (string $key) => $filters[$key] ?? null;
    $value = fn (string $key) => $selected($key) instanceof BackedEnum ? $selected($key)->value : $selected($key);
    $query = collect($filters)->map(fn ($item) => $item instanceof BackedEnum ? $item->value : $item);

    // Removing a filter also removes the ones that depend on it.
    $without = function (string $key) use ($query, $route): string {
        $chain = ['examination', 'level', 'subject', 'chapter', 'topic'];
        $drop = in_array($key, $chain, true) ? array_slice($chain, array_search($key, $chain, true)) : [$key];

        return route($route, $query->except($drop)->all());
    };

    // What a listing shows for one question: the live version on the published list, otherwise the newest.
    $present = function (App\Models\Question $question) use ($scope): array {
        $version = $scope === 'published' ? $question->publishedVersion : $question->latestVersion;
        $levels = $version->levels;

        return [
            'version' => $version,
            'state' => $question->state(),
            'examinations' => $levels->map(fn ($level) => $level->examination->name)->unique()->join(', ') ?: '—',
            'levels' => $levels->pluck('name')->unique()->join(', ') ?: '—',
            'subject' => $version->subject->name,
            'chapter' => collect([$version->chapter?->name, $version->topic?->name])->filter()->join(' / ') ?: '—',
            'updated' => $version && $version->updated_at->gt($question->updated_at) ? $version->updated_at : $question->updated_at,
            'url' => $scope === 'reviews' ? route('admin.questions.review', $question)
                : route('admin.questions.show', ['question' => $question, 'version' => $scope === 'published' ? $version?->version_number : null]),
            'action' => $scope === 'reviews' ? 'Review' : 'View details',
        ];
    };
@endphp

@section('content')
    <form method="GET" action="{{ route($route) }}" class="mb-4 space-y-2.5" x-data="{ filtering: false }" x-on:change="if ($event.target.tagName === 'SELECT') $el.submit()">
        <div class="flex items-center gap-2.5">
            <div class="relative min-w-0 flex-1 sm:w-80 sm:flex-none">
                <label for="q" class="sr-only">Search question text</label>
                <x-lucide-search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search question text" class="field py-1.5! pl-9!">
            </div>
            <x-button variant="outline" size="sm">Search</x-button>
            <x-button variant="outline" size="icon" type="button" icon="sliders-horizontal" class="sm:hidden" aria-label="Filters" x-on:click="filtering = ! filtering" x-bind:aria-expanded="filtering" />
            @php($other = $view === 'grid' ? 'list' : 'grid')
            <x-button variant="outline" size="icon" class="ml-auto" :href="request()->fullUrlWithQuery(['view' => $other])" :icon="$view === 'grid' ? 'list' : 'layout-grid'" aria-label="Show as {{ $other }}" />
        </div>
        <div class="hidden gap-2.5 sm:grid sm:grid-cols-2 lg:grid-cols-4" x-bind:class="{ 'grid!': filtering }">
            @foreach ($labels as $key => $label)
                <x-select :name="$key" :label="$label" :options="$options[$key]" :selected="$value($key)"
                    :placeholder="'Any '.strtolower($label)" label-hidden class="py-1.5!" />
            @endforeach
        </div>
    </form>

    @if ($filters)
        <ul class="mb-4 flex flex-wrap items-center gap-2" aria-label="Active filters">
            @foreach ($filters as $key => $item)
                @php($text = $key === 'q' ? $item : ($options[$key][$value($key)] ?? $item))
                <li>
                    <a href="{{ $without($key) }}" class="inline-flex items-center gap-1.5 rounded-full bg-accent px-3 py-1 text-xs font-semibold text-accent-foreground hover:bg-accent/70">
                        <span class="max-w-60 truncate">{{ $key === 'q' ? 'Search' : $labels[$key] }}: {{ $text }}</span>
                        <x-lucide-x class="size-3" aria-hidden="true" /><span class="sr-only">Remove filter</span>
                    </a>
                </li>
            @endforeach
            <li><x-button variant="link" size="sm" :href="route($route)">Clear all</x-button></li>
        </ul>
    @endif

    @if ($questions->isEmpty())
        <x-empty-state icon="circle-help" :title="$filters ? 'Nothing matches these filters' : match ($scope) { 'reviews' => 'Nothing is waiting for review', 'archived' => 'Nothing is archived', 'published' => 'Nothing is published yet', default => 'No questions here yet' }"
            :description="$filters ? 'Change or clear the filters.' : match ($scope) { 'reviews' => 'Submitted questions appear here.', 'archived' => 'Archived questions appear here.', 'published' => 'Approved questions appear here.', default => 'Create the first question to fill the bank.' }" />
    @elseif ($view === 'grid')
        <div class="grid items-stretch gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($questions as $question)
                @php($row = $present($question))
                <article class="flex flex-col gap-3 rounded-xl border bg-card p-4 transition-colors hover:border-primary">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-pill :seed="$row['version']->subject_id">{{ $row['subject'] }}</x-pill>
                        <x-badge :color="$row['state']->color()">{{ $row['state']->label() }}</x-badge>
                        @if ($question->archived_at) <x-badge color="red">Archived</x-badge> @endif
                    </div>
                    <h3 class="line-clamp-3 text-base leading-snug">{{ $row['version']->preview() }}</h3>
                    <dl class="mt-auto grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-[13px]">
                        @foreach (['Examination' => $row['examinations'], 'Level' => $row['levels'], 'Subject' => $row['subject'], 'Chapter / topic' => $row['chapter'], 'Difficulty' => $row['version']?->difficulty->name, 'Author' => $question->creator->name, 'Updated' => $row['updated']->diffForHumans()] as $term => $detail)
                            <dt class="text-muted-foreground">{{ $term }}</dt>
                            <dd class="truncate">{{ $detail }}</dd>
                        @endforeach
                    </dl>
                    <x-button variant="secondary" :href="$row['url']" class="w-full">{{ $row['action'] }}</x-button>
                </article>
            @endforeach
        </div>
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th>Question</th><th>Examination / level</th><th>Subject</th><th>Chapter / topic</th>
                    <th>Difficulty</th><th>Status</th><th>Author</th><th>Updated</th><th><span class="sr-only">Actions</span></th>
                </tr>
            </x-slot:head>
            @foreach ($questions as $question)
                @php($row = $present($question))
                <tr>
                    <td class="min-w-64 font-medium"><span class="line-clamp-2">{{ $row['version']->preview() }}</span></td>
                    <td class="text-muted-foreground">{{ $row['examinations'] }}<br>{{ $row['levels'] }}</td>
                    <td>{{ $row['subject'] }}</td>
                    <td class="text-muted-foreground">{{ $row['chapter'] }}</td>
                    <td>{{ $row['version']?->difficulty->name }}</td>
                    <td>
                        <x-badge :color="$row['state']->color()">{{ $row['state']->label() }}</x-badge>
                        @if ($question->archived_at) <x-badge color="red">Archived</x-badge> @endif
                    </td>
                    <td>{{ $question->creator->name }}</td>
                    <td class="whitespace-nowrap text-muted-foreground">{{ $row['updated']->diffForHumans() }}</td>
                    <td><x-button variant="ghost" size="sm" :href="$row['url']">{{ $row['action'] }}</x-button></td>
                </tr>
            @endforeach
        </x-table>
    @endif

    <x-pagination :paginator="$questions" :per-page-options="$pageSizes" class="mt-auto pt-6" />
@endsection
