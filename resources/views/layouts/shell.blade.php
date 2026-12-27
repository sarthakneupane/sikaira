{{-- The signed-in shell for staff: icon rail, contextual sidebar, header. Expects $area (a key of config/navigation.php). --}}
@extends('layouts.base')

@php
    // Keep only what this user may see, then work out where they are.
    $modules = collect(config("navigation.{$area}"))
        ->map(fn (array $module): array => [...$module, 'items' => array_values(array_filter($module['items'], fn (array $item): bool => auth()->user()->can($item['can'])))])
        ->filter(fn (array $module): bool => $module['items'] !== []);

    $current = $modules->first(fn (array $module): bool => request()->routeIs(...$module['match']));
    $url = fn (array $item): string => route($item['route'], $item['params'] ?? []);
    $isActive = fn (array $item): bool => request()->routeIs($item['route'])
        && (! isset($item['params']) || request()->query('type') === $item['params']['type']);

    $crumbs = [];
    if ($current) {
        $crumbs[] = [$current['label'], $url($current['items'][0])];
    }
    $crumbs[] = [trim($__env->yieldContent('title')), null];

    $home = route(auth()->user()->homeRoute());
    $railButton = 'flex size-10 items-center justify-center rounded-lg text-muted-foreground hover:bg-muted hover:text-foreground aria-current:bg-accent aria-current:text-link';
@endphp

@section('body')
    <a href="#main" class="sr-only rounded-lg bg-primary px-3 py-2 text-primary-foreground focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50">Skip to content</a>

    <div x-data="{ drawer: false, sidebar: localStorage.getItem('sidebar') !== 'closed' }" x-on:keydown.escape.window="drawer = false" class="flex min-h-screen bg-surface">
        {{-- Icon rail --}}
        <div class="sticky top-0 hidden h-screen w-16 shrink-0 flex-col items-center justify-between border-r bg-sidebar py-4 lg:flex">
            <nav aria-label="Modules" class="flex flex-col items-center gap-1.5">
                <a href="{{ $home }}" class="mb-4 rounded-xl" aria-label="{{ config('app.name') }} home"><x-logo /></a>
                @foreach ($modules as $module)
                    @if ($loop->index === 4)
                        <span class="my-1 h-px w-6 bg-border" aria-hidden="true"></span>
                    @endif
                    <x-tooltip :text="$module['label']" side="right">
                        <a href="{{ $url($module['items'][0]) }}" aria-label="{{ $module['label'] }}" @if ($current === $module) aria-current="true" @endif class="{{ $railButton }}">
                            <x-dynamic-component :component="'lucide-'.$module['icon']" class="size-5" aria-hidden="true" />
                        </a>
                    </x-tooltip>
                @endforeach
            </nav>
            <div class="flex flex-col items-center gap-2">
                <x-tooltip text="Help" side="right">
                    <button type="button" x-on:click="$dispatch('open-modal', 'help')" aria-label="Help" class="{{ $railButton }}"><x-lucide-circle-help class="size-5" aria-hidden="true" /></button>
                </x-tooltip>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-tooltip text="Log out" side="right">
                        <button type="submit" aria-label="Log out" class="{{ $railButton }}"><x-lucide-log-out class="size-5" aria-hidden="true" /></button>
                    </x-tooltip>
                </form>
            </div>
        </div>

        {{-- Contextual sidebar --}}
        @if ($current)
            <aside x-show="sidebar" class="sticky top-0 hidden h-screen w-57 shrink-0 overflow-y-auto border-r bg-sidebar p-4 lg:block">
                <div class="mb-5 flex items-center justify-between gap-2 pt-1">
                    <h2 class="text-[15px] leading-snug">{{ $current['label'] }}</h2>
                    <button type="button" x-on:click="sidebar = false; localStorage.setItem('sidebar', 'closed')" aria-label="Collapse sidebar"
                        class="flex size-6 shrink-0 items-center justify-center rounded-full border bg-card text-muted-foreground hover:text-foreground">
                        <x-lucide-arrow-left class="size-3.5" aria-hidden="true" />
                    </button>
                </div>
                @include('admin.partials.nav-items', ['items' => $current['items'], 'label' => $current['label']])
                @if ($area === 'admin' && request()->routeIs('admin.academic.*', 'admin.examinations.*', 'admin.exam-levels.*', 'admin.subjects.*', 'admin.chapters.*', 'admin.topics.*'))
                    @can('exam_levels.view')
                        @include('admin.partials.quick-links')
                    @endcan
                @endif
            </aside>
        @endif

        {{-- Mobile drawer: every module and item --}}
        <div x-show="drawer" x-cloak class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="Navigation">
            <div class="absolute inset-0 bg-black/50" x-on:click="drawer = false"></div>
            <div class="relative h-full w-72 max-w-[85%] overflow-y-auto border-r bg-sidebar p-3">
                <div class="mb-2 flex items-center justify-between px-3 py-2">
                    <span class="flex items-center gap-2 font-semibold"><x-logo class="size-8!" />{{ config('app.name') }}</span>
                    <button type="button" x-ref="close" x-on:click="drawer = false" aria-label="Close navigation"><x-lucide-x class="size-5" /></button>
                </div>
                @foreach ($modules as $module)
                    <p class="px-3 pt-3 pb-1 text-xs font-semibold text-muted-foreground">{{ $module['label'] }}</p>
                    @include('admin.partials.nav-items', ['items' => $module['items'], 'label' => $module['label']])
                @endforeach
            </div>
        </div>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-16 items-center gap-2.5 border-b bg-surface px-4 lg:px-6">
                <x-button type="button" variant="ghost" size="icon" class="lg:hidden" aria-label="Open navigation"
                    x-on:click="drawer = true; $nextTick(() => $refs.close.focus())"><x-lucide-menu class="size-5" /></x-button>
                @if ($current)
                    {{-- The wrapper is what hides: the button's own display classes would override x-show. --}}
                    <span x-show="! sidebar" x-cloak class="hidden lg:block">
                        <x-button type="button" variant="outline" size="icon" aria-label="Expand sidebar"
                            x-on:click="sidebar = true; localStorage.setItem('sidebar', 'open')"><x-lucide-panel-left class="size-4" /></x-button>
                    </span>
                @endif
                <x-breadcrumbs :items="$crumbs" class="flex-1" />

                <x-theme-toggle />
                {{-- Jumps to the page's own search box, when it has one. --}}
                <x-button type="button" variant="outline" size="icon" aria-label="Focus search" x-data="{ field: null }" x-init="field = document.querySelector('main input[type=search]')"
                    x-show="field" x-cloak x-on:click="field.focus()"><x-lucide-search class="size-4" /></x-button>
                <x-dropdown label="Notifications" class="size-9 justify-center">
                    <x-slot:trigger><x-lucide-bell class="size-4" aria-hidden="true" /></x-slot:trigger>
                    <p class="px-3 py-4 text-center text-sm text-muted-foreground">No notifications yet.</p>
                </x-dropdown>
                <x-dropdown label="Account menu" class="h-9">
                    <x-slot:trigger>
                        <span class="flex size-6 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-foreground">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="hidden max-w-32 truncate font-semibold sm:block">{{ auth()->user()->name }}</span>
                        <x-lucide-chevron-down class="size-4 text-muted-foreground" aria-hidden="true" />
                    </x-slot:trigger>
                    <div class="border-b px-3 py-2 text-sm">
                        <p class="truncate font-medium">{{ auth()->user()->name }}</p>
                        <p class="truncate text-muted-foreground">{{ auth()->user()->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-dropdown.item type="submit" icon="log-out">Log out</x-dropdown.item>
                    </form>
                </x-dropdown>
            </header>

            <main id="main" class="flex w-full flex-1 flex-col p-4 lg:p-6">
                <x-page-header :title="trim($__env->yieldContent('title'))" :description="trim($__env->yieldContent('description')) ?: null">
                    @hasSection('actions')
                        <x-slot:actions>@yield('actions')</x-slot:actions>
                    @endif
                </x-page-header>
                @yield('content')
            </main>
        </div>
    </div>

    <x-modal name="help" title="Help">
        <p class="text-sm text-muted-foreground">
            Content is arranged as examination, level, subject, chapter and topic. Records in use cannot be deleted; set them to inactive instead.
        </p>
    </x-modal>
    <x-toast />
@endsection
