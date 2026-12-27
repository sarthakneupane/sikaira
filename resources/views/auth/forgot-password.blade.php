@extends('layouts.guest')

@section('title', 'Reset your password')

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <x-input name="email" label="Email" type="email" required autofocus />
        <x-button class="w-full">Send reset link</x-button>
    </form>
    <p class="mt-4 text-sm"><a class="text-link hover:underline" href="{{ route('login') }}">Back to log in</a></p>
@endsection
