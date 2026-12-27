@props(['name', 'title', 'description' => null])
{{-- Open with $dispatch('open-modal', 'name'). The native dialog traps focus and closes on Escape. --}}
<dialog x-data x-on:open-modal.window="if ($event.detail === @js($name)) $el.showModal()"
    x-on:click="if ($event.target === $el) $el.close()" aria-labelledby="{{ $name }}-title"
    {{ $attributes->class('m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border bg-card p-0 text-foreground shadow-xl shadow-2xl backdrop:bg-[#121118]/55') }}>
    <div class="p-6">
        <div class="mb-4 flex items-start justify-between gap-4">
            <div>
                <h2 id="{{ $name }}-title" class="text-base font-semibold">{{ $title }}</h2>
                @if ($description)
                    <p class="mt-1 text-sm text-muted-foreground">{{ $description }}</p>
                @endif
            </div>
            <form method="dialog">
                <button class="rounded text-muted-foreground hover:text-foreground" aria-label="Close"><x-lucide-x class="size-4" /></button>
            </form>
        </div>
        {{ $slot }}
    </div>
</dialog>
