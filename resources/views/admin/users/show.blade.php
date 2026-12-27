@extends('layouts.admin')

@section('title', $user->name)

@section('content')
    @if ($errors->any())
        <x-alert type="error" class="mb-6">{{ $errors->first() }}</x-alert>
    @endif

    <x-card title="Roles" class="mb-6 max-w-2xl">
        <p class="mb-4 text-sm text-muted-foreground">{{ $user->email }}</p>
        <ul class="space-y-2">
            @forelse ($user->roles as $role)
                <li class="flex items-center justify-between gap-4">
                    <x-badge color="indigo">{{ $role->name }}</x-badge>
                    @can('assignRoles', $user)
                        <form method="POST" action="{{ route('admin.users.roles.destroy', [$user, $role->name]) }}">
                            @csrf
                            @method('DELETE')
                            <x-button variant="danger">Remove</x-button>
                        </form>
                    @endcan
                </li>
            @empty
                <li class="text-sm text-muted-foreground">No roles.</li>
            @endforelse
        </ul>

        @can('assignRoles', $user)
            @if ($availableRoles)
                <form method="POST" action="{{ route('admin.users.roles.store', $user) }}" class="mt-6 flex gap-2">
                    @csrf
                    <label for="role" class="sr-only">Role</label>
                    <select id="role" name="role" class="field w-auto!">
                        @foreach ($availableRoles as $role)
                            <option value="{{ $role->value }}">{{ $role->value }}</option>
                        @endforeach
                    </select>
                    <x-button>Assign role</x-button>
                </form>
            @endif
        @endcan
    </x-card>

    <x-table class="max-w-2xl">
        <x-slot:head><tr><th>When</th><th>Change</th><th>By</th></tr></x-slot:head>
        @forelse ($changes as $change)
            <tr><td>{{ $change->created_at }}</td><td>{{ $change->action }} {{ $change->role }}</td><td>{{ $change->actor->name }}</td></tr>
        @empty
            <tr><td colspan="3" class="text-muted-foreground">No role changes recorded.</td></tr>
        @endforelse
    </x-table>
@endsection
