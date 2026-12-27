@props(['title', 'description' => null, 'icon' => 'inbox'])
<div {{ $attributes->class('flex flex-col items-center rounded-xl border border-dashed bg-card px-6 py-12 text-center') }}>
    <x-dynamic-component :component="'lucide-'.$icon" class="mb-3 size-8 text-muted-foreground" aria-hidden="true" />
    <p class="font-semibold">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-muted-foreground">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
