@props(['tabs', 'label' => 'Sections'])
{{-- tabs: [key => label]. Put one <x-tabs.panel name="key"> per tab in the slot. Arrow keys move between tabs. --}}
<div x-data="{ tab: @js(array_key_first($tabs)) }" {{ $attributes }}>
    <div role="tablist" aria-label="{{ $label }}" class="mb-4 inline-flex gap-1 rounded-lg bg-muted p-1"
        x-on:keydown.right.prevent="($event.target.nextElementSibling ?? $el.firstElementChild).focus(); document.activeElement.click()"
        x-on:keydown.left.prevent="($event.target.previousElementSibling ?? $el.lastElementChild).focus(); document.activeElement.click()">
        @foreach ($tabs as $key => $text)
            <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}"
                x-on:click="tab = @js($key)" x-bind:aria-selected="tab === @js($key)" x-bind:tabindex="tab === @js($key) ? 0 : -1"
                x-bind:class="tab === @js($key) ? 'bg-card shadow-xs' : 'text-muted-foreground'"
                class="rounded-md px-3 py-1.5 text-sm font-medium">{{ $text }}</button>
        @endforeach
    </div>
    {{ $slot }}
</div>
