@props(['name', 'title', 'action', 'method' => 'DELETE', 'confirmLabel' => 'Delete', 'variant' => 'danger', 'fields' => []])
<x-modal :name="$name" :title="$title">
    <div class="text-sm text-muted-foreground">{{ $slot }}</div>
    <div class="mt-6 flex justify-end gap-2">
        <x-button variant="outline" type="button" x-on:click="$el.closest('dialog').close()" autofocus>Cancel</x-button>
        <form method="POST" action="{{ $action }}">
            @csrf
            @method($method)
            @foreach ($fields as $field => $value)
                <input type="hidden" name="{{ $field }}" value="{{ $value }}">
            @endforeach
            <x-button :variant="$variant">{{ $confirmLabel }}</x-button>
        </form>
    </div>
</x-modal>
