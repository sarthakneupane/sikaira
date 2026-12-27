@extends('layouts.base')

@section('body')
    <main class="flex min-h-screen flex-col items-center justify-center p-4">
        <div class="mb-6 flex items-center gap-2 text-2xl font-bold"><x-logo />{{ config('app.name') }}</div>
        <x-card class="w-full max-w-md">
            <h1 class="mb-4 text-lg font-semibold">@yield('title')</h1>
            @if (session('status'))
                <x-alert class="mb-4">{{ session('status') }}</x-alert>
            @endif
            @yield('content')
        </x-card>
    </main>
@endsection
