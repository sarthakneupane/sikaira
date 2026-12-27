@props(['label', 'align' => 'right'])
<div x-data="{ open: false }" x-on:keydown.escape="open = false; $refs.trigger.focus()" x-on:click.outside="open = false" class="relative">
    <button type="button" x-ref="trigger" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="{{ $label }}"
        {{ $attributes->class('flex items-center gap-2 rounded-lg border bg-card px-2 py-1.5 text-sm hover:bg-muted') }}>
        {{ $trigger }}
    </button>
    <div x-show="open" x-cloak @class(['absolute z-40 mt-2 min-w-52 rounded-lg border bg-card p-1 shadow-lg', 'right-0' => $align === 'right', 'left-0' => $align === 'left'])>
        {{ $slot }}
    </div>
</div>
