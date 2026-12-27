{{-- The student area: a top bar on wide screens, tabs along the bottom on phones. --}}
@extends('layouts.base')

@php
    $modules = collect(config('navigation.student'))
        ->map(fn (array $module): array => [...$module, 'items' => array_values(array_filter($module['items'], fn (array $item): bool => auth()->user()->can($item['can'])))])
        ->filter(fn (array $module): bool => $module['items'] !== []);

    $current = $modules->first(fn (array $module): bool => request()->routeIs(...$module['match']));
    $link = 'flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-muted-foreground hover:bg-muted hover:text-foreground aria-current:bg-accent aria-current:text-link';
@endphp

@section('body')
    <a href="#main" class="sr-only rounded-lg bg-primary px-3 py-2 text-primary-foreground focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50">Skip to content</a>

    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-30 border-b bg-surface">
            <div class="mx-auto flex h-16 max-w-5xl items-center gap-3 px-4">
                <a href="{{ route('student.dashboard') }}" class="flex items-center gap-2 font-semibold">
                    <x-logo class="size-9!" />
                    <span class="max-sm:sr-only">{{ config('app.name') }}</span>
                </a>
                <nav aria-label="Main" class="ml-4 hidden items-center gap-1 md:flex">
                    @foreach ($modules as $module)
                        <a href="{{ route($module['items'][0]['route']) }}" @if ($current === $module) aria-current="true" @endif class="{{ $link }}">{{ $module['label'] }}</a>
                    @endforeach
                </nav>
                <div class="ml-auto flex items-center gap-2">
                    <x-theme-toggle />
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
                        <x-dropdown.item :href="route('student.profile.edit')" icon="user">Profile</x-dropdown.item>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown.item type="submit" icon="log-out">Log out</x-dropdown.item>
                        </form>
                    </x-dropdown>
                </div>
            </div>

            {{-- The pages inside the current tab, when it has more than one. --}}
            @if ($current && count($current['items']) > 1)
                <nav aria-label="{{ $current['label'] }}" class="mx-auto flex max-w-5xl flex-wrap gap-1 px-4 pb-2">
                    @foreach ($current['items'] as $item)
                        <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['route'])) aria-current="page" @endif class="{{ $link }} shrink-0">{{ $item['label'] }}</a>
                    @endforeach
                </nav>
            @endif
        </header>

        {{-- The bottom padding keeps the last line clear of the tab bar. --}}
        <main id="main" class="mx-auto flex w-full max-w-5xl flex-1 flex-col p-4 pb-24 md:pb-8">
            <x-page-header :title="trim($__env->yieldContent('title'))" :description="trim($__env->yieldContent('description')) ?: null" />
            @yield('content')
        </main>

        <nav aria-label="Main" class="fixed inset-x-0 bottom-0 z-30 grid auto-cols-fr grid-flow-col border-t bg-surface pb-[env(safe-area-inset-bottom)] md:hidden">
            @foreach ($modules as $module)
                <a href="{{ route($module['items'][0]['route']) }}" @if ($current === $module) aria-current="true" @endif
                    class="flex flex-col items-center gap-1 py-2 text-xs font-medium text-muted-foreground aria-current:text-link">
                    <x-dynamic-component :component="'lucide-'.$module['icon']" class="size-5" aria-hidden="true" />
                    {{ $module['label'] }}
                </a>
            @endforeach
        </nav>
    </div>
    <x-toast />
@endsection
