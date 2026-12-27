@extends('layouts.base')

@section('title', 'Exam preparation')

@section('body')
    <div class="flex min-h-screen flex-col">
        <header class="border-b bg-surface">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4">
                <a href="{{ url('/') }}" class="flex items-center gap-2 font-semibold">
                    <x-logo class="size-9!" />
                    {{ config('app.name') }}
                </a>
                <nav aria-label="Account" class="flex items-center gap-2">
                    <x-theme-toggle />
                    @auth
                        <x-button :href="route(auth()->user()->homeRoute())">Dashboard</x-button>
                    @else
                        <x-button variant="ghost" :href="route('login')">Log in</x-button>
                        <x-button :href="route('register')" class="max-sm:hidden">Create account</x-button>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="flex-1">
            <section class="mx-auto max-w-3xl px-4 py-16 text-center sm:py-24">
                <x-badge color="indigo">By Ohho Nepal</x-badge>
                <h1 class="mt-5 text-4xl font-semibold tracking-tight text-balance sm:text-5xl">Prepare for your exam, one topic at a time</h1>
                <p class="mx-auto mt-4 max-w-xl text-lg text-muted-foreground">
                    {{ config('app.name') }} organises each syllabus into subjects, chapters and topics, so you always know what to study next.
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    @auth
                        <x-button size="lg" :href="route(auth()->user()->homeRoute())" icon="arrow-right">Go to your dashboard</x-button>
                    @else
                        <x-button size="lg" :href="route('register')" icon="user-plus">Create a free account</x-button>
                        <x-button size="lg" variant="outline" :href="route('login')">I already have one</x-button>
                    @endauth
                </div>
                <p class="mt-4 text-sm text-muted-foreground">Practice and study materials are open now. Timed mock exams are coming.</p>
            </section>

            @if ($examinations->isNotEmpty())
                <section aria-labelledby="examinations-heading" class="mx-auto max-w-6xl px-4 pb-16">
                    <h2 id="examinations-heading" class="mb-4 text-xl font-semibold">Examinations</h2>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($examinations as $examination)
                            <x-card :title="$examination->name" :description="$examination->description">
                                <ul class="flex flex-wrap gap-2">
                                    @foreach ($examination->levels as $level)
                                        <li><x-badge>{{ $level->name }}</x-badge></li>
                                    @endforeach
                                </ul>
                            </x-card>
                        @endforeach
                    </div>
                </section>
            @endif

            <section aria-labelledby="coming-heading" class="border-t bg-surface">
                <div class="mx-auto max-w-6xl px-4 py-16">
                    <h2 id="coming-heading" class="text-xl font-semibold">What you can do</h2>
                    <ul class="mt-6 grid gap-6 sm:grid-cols-3">
                        @foreach ([
                            ['circle-help', 'Question practice', 'Answer reviewed questions topic by topic and read why an answer is right.'],
                            ['timer', 'Mock examinations', 'Read the rules of each paper now. Sitting it, timed, is coming soon.'],
                            ['chart-column', 'Your progress', 'See what you have practised and how often you were right.'],
                        ] as [$icon, $heading, $text])
                            <li>
                                <span class="flex size-10 items-center justify-center rounded-lg bg-accent text-accent-foreground">
                                    <x-dynamic-component :component="'lucide-'.$icon" class="size-5" aria-hidden="true" />
                                </span>
                                <h3 class="mt-3 font-semibold">{{ $heading }}</h3>
                                <p class="mt-1 text-sm text-muted-foreground">{{ $text }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        </main>

        <footer class="border-t py-6 text-center text-sm text-muted-foreground">
            © {{ date('Y') }} Ohho Nepal
        </footer>
    </div>
@endsection
