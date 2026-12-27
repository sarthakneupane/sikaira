@extends('layouts.student')

@section('title', 'Profile')

@section('content')
    <div class="max-w-xl space-y-4">
        <x-card title="Your details">
            <p class="mb-4 text-sm text-muted-foreground">{{ $user->email }} <x-badge color="green">Verified</x-badge></p>
            <form method="POST" action="{{ route('student.profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-input name="name" label="Name" :value="$user->name" required autocomplete="name" />
                <x-input name="phone" label="Phone" type="tel" :value="$profile?->phone" autocomplete="tel" />
                <x-input name="date_of_birth" label="Date of birth" type="date" :value="$profile?->date_of_birth?->format('Y-m-d')" />
                <x-button>Save profile</x-button>
            </form>
        </x-card>

        <x-card title="Change password" description="Your other signed-in devices will be logged out.">
            <form method="POST" action="{{ route('student.profile.password') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-input name="current_password" label="Current password" type="password" required autocomplete="current-password" />
                <x-input name="password" label="New password" type="password" required autocomplete="new-password" />
                <x-input name="password_confirmation" label="Confirm new password" type="password" required autocomplete="new-password" />
                <x-button>Change password</x-button>
            </form>
        </x-card>
    </div>
@endsection
