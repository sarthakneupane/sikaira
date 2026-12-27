@props(['type' => 'success', 'title' => null, 'dismissible' => false])
@php
    [$classes, $icon] = match ($type) {
        'error' => ['bg-danger-soft text-danger', 'circle-alert'],
        'warning' => ['bg-warning-soft text-warning', 'triangle-alert'],
        'info' => ['bg-accent text-accent-foreground', 'info'],
        default => ['bg-success-soft text-success', 'circle-check'],
    };
@endphp
<div role="{{ $type === 'error' ? 'alert' : 'status' }}" @if ($dismissible) x-data="{ shown: true }" x-show="shown" @endif
    {{ $attributes->class("flex items-start gap-3 rounded-lg px-4 py-3 text-sm $classes") }}>
    <x-dynamic-component :component="'lucide-'.$icon" class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
    <div class="flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        {{ $slot }}
    </div>
    @if ($dismissible)
        <button type="button" x-on:click="shown = false" aria-label="Dismiss"><x-lucide-x class="size-4" /></button>
    @endif
</div>
