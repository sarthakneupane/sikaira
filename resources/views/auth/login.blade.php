@extends('layouts.guest')

@section('title', 'Log in')

@section('content')
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-input name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-input name="password" label="Password" type="password" required autocomplete="current-password" />
        <x-checkbox name="remember" label="Remember me" />
        <x-button class="w-full">Log in</x-button>
    </form>
    <p class="mt-4 flex justify-between text-sm">
        <a class="text-link hover:underline" href="{{ route('password.request') }}">Forgot password?</a>
        <a class="text-link hover:underline" href="{{ route('register') }}">Create account</a>
    </p>
@endsection
