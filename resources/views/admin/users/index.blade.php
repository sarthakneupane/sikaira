@extends('layouts.admin')

@section('title', $title)

@section('content')
    @if ($users->isEmpty())
        <x-empty-state title="No users found" icon="users" />
    @else
        <x-table>
            <x-slot:head><tr><th>Name</th><th>Email</th><th>Roles</th></tr></x-slot:head>
            @foreach ($users as $user)
                <tr>
                    <td><a class="font-medium text-link hover:underline" href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a></td>
                    <td>{{ $user->email }}</td>
                    <td>@foreach ($user->roles as $role) <x-badge color="indigo">{{ $role->name }}</x-badge> @endforeach</td>
                </tr>
            @endforeach
        </x-table>
        <x-pagination :paginator="$users" />
    @endif
@endsection
