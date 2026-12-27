@extends('layouts.student')

@section('title', $title)

@section('content')
    <x-card>
        <x-badge color="amber">Coming soon</x-badge>
        <p class="mt-3 text-sm text-muted-foreground">{{ $title }} will be built in a later phase.</p>
    </x-card>
@endsection
