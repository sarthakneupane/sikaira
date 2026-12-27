{{-- Move, edit and delete for one record: menu rows on a card, icon buttons in a table. --}}
@can('update', $record)
    @if ($reorder)
        @foreach (['up' => 'arrow-up', 'down' => 'arrow-down'] as $direction => $arrow)
            <form method="POST" action="{{ route('admin.'.$uri.'.move', $record->id) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="direction" value="{{ $direction }}">
                @if ($parent)
                    <input type="hidden" name="{{ $filter }}" value="{{ $parent }}">
                @endif
                @if ($menu)
                    <x-dropdown.item type="submit" :icon="$arrow">Move {{ $direction }}</x-dropdown.item>
                @else
                    <x-button variant="ghost" size="icon" :icon="$arrow" aria-label="Move {{ $record->name }} {{ $direction }}" />
                @endif
            </form>
        @endforeach
    @endif
    @if ($menu)
        <x-dropdown.item icon="pencil" :href="route('admin.'.$uri.'.edit', $record->id)">Edit</x-dropdown.item>
    @else
        <x-button variant="ghost" size="icon" icon="pencil" :href="route('admin.'.$uri.'.edit', $record->id)" aria-label="Edit {{ $record->name }}" />
    @endif
@endcan
@can('delete', $record)
    @if ($menu)
        <x-dropdown.item icon="trash-2" class="text-danger" x-on:click="open = false; $dispatch('open-modal', 'delete-{{ $record->id }}')">Delete</x-dropdown.item>
    @else
        <x-button variant="ghost" size="icon" icon="trash-2" type="button" class="text-danger" aria-label="Delete {{ $record->name }}"
            x-data x-on:click="$dispatch('open-modal', 'delete-{{ $record->id }}')" />
    @endif
@endcan
