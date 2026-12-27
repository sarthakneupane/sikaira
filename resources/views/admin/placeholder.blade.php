@extends('layouts.admin')

@section('title', $title)

@section('content')
    <x-empty-state :title="$title.' is not built yet'" description="This section will be added in a later phase." icon="hammer" />
@endsection
