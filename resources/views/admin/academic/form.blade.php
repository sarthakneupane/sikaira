@extends('layouts.admin')

@section('title', ($record ? 'Edit ' : 'New ').$singular)

@section('content')
    <x-card class="max-w-2xl">
        <form method="POST" action="{{ $record ? route('admin.'.$uri.'.update', $record->id) : route('admin.'.$uri.'.store') }}" class="space-y-4">
            @csrf
            @if ($record)
                @method('PUT')
            @endif

            @foreach ($fields as $field)
                @if ($field['type'] === 'select')
                    <x-select :name="$field['name']" :label="$field['label']" :options="$field['options']" :selected="$field['value']" :placeholder="$field['placeholder']" />
                @elseif ($field['type'] === 'textarea')
                    <x-textarea :name="$field['name']" :label="$field['label']" :value="$field['value']" :hint="$field['hint']" />
                @elseif ($field['type'] === 'checkboxes')
                    @php($checked = array_map(intval(...), session()->hasOldInput() ? (array) old($field['name'], []) : $field['value']))
                    <fieldset>
                        <legend class="mb-1 text-sm font-medium">{{ $field['label'] }}</legend>
                        <p class="mb-2 text-xs text-muted-foreground">{{ $field['hint'] }}</p>
                        <div class="max-h-48 space-y-2 overflow-y-auto rounded-lg border p-3">
                            @forelse ($field['options'] as $value => $label)
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="{{ $field['name'] }}[]" value="{{ $value }}" class="size-4 accent-primary" @checked(in_array($value, $checked, true))>
                                    {{ $label }}
                                </label>
                            @empty
                                <p class="text-sm text-muted-foreground">Create a level first.</p>
                            @endforelse
                        </div>
                        <x-input-error :name="$field['name']" />
                    </fieldset>
                @else
                    <x-input :name="$field['name']" :label="$field['label']" :type="$field['type']" :value="$field['value']" :hint="$field['hint']" />
                @endif
            @endforeach

            <div class="flex gap-2 pt-2">
                <x-button>{{ $record ? 'Save changes' : 'Create '.$singular }}</x-button>
                <x-button variant="outline" :href="route('admin.'.$uri.'.index')">Cancel</x-button>
            </div>
        </form>
    </x-card>
@endsection
