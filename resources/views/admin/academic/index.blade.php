@extends('layouts.admin')

@section('title', $plural)
@section('description', 'Review and manage your '.strtolower($plural).'.')

@section('actions')
    @can('examinations.view')
        <x-button variant="ghost" :href="route('admin.academic.index')" icon="network">Overview</x-button>
    @endcan
    @can('create', $model)
        <x-button :href="route('admin.'.$uri.'.create', $parent ? [$filter => $parent] : [])">Create {{ $singular }}</x-button>
    @endcan
@endsection

@section('content')
    @if ($trail)
        <x-breadcrumbs :items="$trail" class="mb-4" />
    @endif

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        {{-- Selects apply at once; Enter submits the search. --}}
        <form method="GET" action="{{ route('admin.'.$uri.'.index') }}" class="flex flex-1 flex-wrap items-center gap-2.5" x-data x-on:change="if ($event.target.tagName === 'SELECT') $el.submit()">
            <div class="relative w-full sm:w-64">
                <label for="q" class="sr-only">Search {{ strtolower($plural) }}</label>
                <x-lucide-search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Search {{ strtolower($plural) }}" class="field py-1.5! pl-9!">
            </div>
            @if ($filter)
                <div class="w-full sm:w-auto sm:max-w-64"><x-select :name="$filter" :label="ucfirst($filter)" :options="$parentOptions" :selected="$parent" :placeholder="'All '.$filter.'s'" label-hidden class="py-1.5!" /></div>
            @endif
            <div class="w-full sm:w-auto"><x-select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :selected="request('status')" placeholder="All statuses" label-hidden class="py-1.5!" /></div>
            <button type="submit" class="sr-only">Apply filters</button>
            @if ($filtered)
                <x-button variant="ghost" size="sm" :href="route('admin.'.$uri.'.index')">Clear</x-button>
            @endif
        </form>
        @php($other = $view === 'grid' ? 'list' : 'grid')
        <x-button variant="outline" size="icon" :href="request()->fullUrlWithQuery(['view' => $other])" :icon="$view === 'grid' ? 'list' : 'layout-grid'" aria-label="Show as {{ $other }}" />
    </div>

    @if ($records->isEmpty())
        <x-empty-state :title="$filtered ? 'Nothing matches these filters' : 'No '.strtolower($plural).' yet'"
            :description="$filtered ? 'Change or clear the filters.' : null" :icon="$icon" />
    @elseif ($view === 'grid')
        <div class="grid items-stretch gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($records as $record)
                @php($details = $card($record))
                <article class="flex flex-col gap-3 rounded-xl border bg-card p-3 transition-colors hover:border-primary">
                    <div class="relative">
                        <div class="cat-{{ $details['seed'] % 7 }} flex aspect-[16/9] items-center justify-center rounded-lg">
                            <x-dynamic-component :component="'lucide-'.$icon" class="size-10 opacity-70" aria-hidden="true" />
                        </div>
                        @canany(['update', 'delete'], $record)
                            <div class="absolute top-2 right-2">
                                <x-dropdown label="Options for {{ $record->name }}" class="size-7 justify-center p-0!">
                                    <x-slot:trigger><x-lucide-ellipsis-vertical class="size-4" aria-hidden="true" /></x-slot:trigger>
                                    @include('admin.academic.actions', ['menu' => true])
                                </x-dropdown>
                            </div>
                        @endcanany
                    </div>
                    <div class="flex flex-1 flex-col items-start gap-2">
                        <x-pill :seed="$details['seed']">{{ $details['pill'] }}</x-pill>
                        <h3 class="text-base leading-snug text-balance">{{ $record->name }}</h3>
                        @if ($record->status->value === 'inactive')
                            <x-badge>Inactive</x-badge>
                        @endif
                    </div>
                    <div class="flex items-end justify-between gap-2 text-[13px] text-muted-foreground">
                        <span class="truncate">{{ $details['meta'] }}</span>
                        @if ($details['count'] !== null)
                            <span class="flex shrink-0 items-baseline gap-1"><span class="font-display text-xl font-bold text-foreground tabular-nums">{{ $details['count'] }}</span>{{ Str::plural($details['unit'], $details['count']) }}</span>
                        @endif
                    </div>
                    @if ($url = $childUrl($record))
                        <x-button variant="secondary" :href="$url" class="w-full">View {{ Str::plural($details['unit']) }}</x-button>
                    @elseif (auth()->user()->can('update', $record))
                        <x-button variant="secondary" :href="route('admin.'.$uri.'.edit', $record->id)" class="w-full">Edit {{ $singular }}</x-button>
                    @endif
                    @include('admin.academic.delete-dialog')
                </article>
            @endforeach

            @can('create', $model)
                <article class="flex min-h-72 flex-col items-center justify-center gap-3 rounded-xl border bg-sidebar p-6 text-center transition-colors hover:border-primary">
                    <h3 class="text-base">Add another {{ $singular }}</h3>
                    <p class="max-w-[24ch] text-[13px] text-pretty text-muted-foreground">Keep building the syllabus your students will study.</p>
                    <x-button variant="secondary" icon="pencil" :href="route('admin.'.$uri.'.create', $parent ? [$filter => $parent] : [])">Create {{ $singular }}</x-button>
                </article>
            @endcan
        </div>
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th>Name</th>
                    @foreach (array_keys($columns) as $heading)
                        <th>{{ $heading }}</th>
                    @endforeach
                    <th>Status</th>
                    <th><span class="sr-only">Actions</span></th>
                </tr>
            </x-slot:head>
            @foreach ($records as $record)
                <tr>
                    <td class="font-medium">
                        @if ($url = $childUrl($record))
                            <a class="text-link hover:underline" href="{{ $url }}">{{ $record->name }}</a>
                        @else
                            {{ $record->name }}
                        @endif
                    </td>
                    @foreach ($columns as $column)
                        <td class="text-muted-foreground">{{ $column($record) }}</td>
                    @endforeach
                    <td><x-badge :color="$record->status->value === 'active' ? 'green' : 'slate'">{{ ucfirst($record->status->value) }}</x-badge></td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            @include('admin.academic.actions', ['menu' => false])
                            @include('admin.academic.delete-dialog')
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif

    <x-pagination :paginator="$records" :per-page-options="$pageSizes" class="mt-auto pt-6" />
@endsection
