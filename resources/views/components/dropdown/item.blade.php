@props(['href' => null, 'icon' => null])
@php($tag = $href ? 'a' : 'button')
<{{ $tag }} @if ($href) href="{{ $href }}" @else type="{{ $attributes->get('type', 'button') }}" @endif
    {{ $attributes->except('type')->class('flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-sm hover:bg-muted') }}>
    @if ($icon)
        <x-dynamic-component :component="'lucide-'.$icon" class="size-4 text-muted-foreground" aria-hidden="true" />
    @endif
    {{ $slot }}
</{{ $tag }}>
