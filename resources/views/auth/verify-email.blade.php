@extends('layouts.guest')

@section('title', 'Verify your email')

@section('content')
    <p class="mb-4 text-sm text-muted-foreground">We sent a verification link to {{ auth()->user()->email }}. Open it to continue.</p>
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <x-button class="w-full">Resend verification email</x-button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <x-button variant="secondary" class="w-full">Log out</x-button>
    </form>
@endsection
