@extends('layouts.guest')

@section('title', 'Create your student account')

@section('content')
    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <x-input name="name" label="Name" required autofocus autocomplete="name" />
        <x-input name="email" label="Email" type="email" required autocomplete="username" />
        <x-input name="password" label="Password" type="password" required autocomplete="new-password" />
        <x-input name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
        <x-button class="w-full">Register</x-button>
    </form>
    <p class="mt-4 text-sm"><a class="text-link hover:underline" href="{{ route('login') }}">Already registered? Log in</a></p>
@endsection
