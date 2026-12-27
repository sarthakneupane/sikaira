@extends('layouts.guest')

@section('title', 'Choose a new password')

@section('content')
    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-input name="email" label="Email" type="email" :value="$email" required />
        <x-input name="password" label="New password" type="password" required autocomplete="new-password" />
        <x-input name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
        <x-button class="w-full">Reset password</x-button>
    </form>
@endsection
