@extends('layouts.admin')

@section('title', 'Dashboard')
@section('description', 'What is in the platform right now.')

@section('content')
    @if ($stats)
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($stats as [$label, $value, $icon])
                <x-card>
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm text-muted-foreground">{{ $label }}</p>
                        <x-dynamic-component :component="'lucide-'.$icon" class="size-4 text-muted-foreground" aria-hidden="true" />
                    </div>
                    <p class="mt-2 text-3xl font-semibold tabular-nums">{{ number_format($value) }}</p>
                </x-card>
            @endforeach
        </div>
    @else
        <x-empty-state title="Nothing to summarise" description="Use the menu to open the sections you work in." />
    @endif
@endsection
