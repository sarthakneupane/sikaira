@extends('layouts.admin')

@section('title', 'Permissions')

@section('content')
    <x-table>
        <x-slot:head><tr><th>Permission</th><th>Roles</th></tr></x-slot:head>
        @foreach ($permissions as $permission)
            <tr>
                <td>{{ $permission->name }}</td>
                <td>@foreach ($permission->roles as $role) <x-badge>{{ $role->name }}</x-badge> @endforeach</td>
            </tr>
        @endforeach
    </x-table>
@endsection
