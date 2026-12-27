@props(['variant' => 'primary', 'size' => 'md', 'type' => 'submit', 'href' => null, 'icon' => null, 'loading' => false])
@php
    $classes = 'inline-flex shrink-0 items-center justify-center gap-2 rounded-lg font-medium whitespace-nowrap transition-colors disabled:pointer-events-none disabled:opacity-50 '
        .match ($variant) {
            'secondary' => 'bg-accent text-accent-foreground hover:bg-accent/70',
            'outline' => 'border bg-card hover:bg-muted',
            'ghost' => 'hover:bg-muted',
            'danger' => 'bg-danger text-danger-foreground hover:bg-danger/90',
            'link' => 'text-link underline-offset-4 hover:underline',
            default => 'bg-primary text-primary-foreground hover:bg-primary-hover',
        }.' '.match ($size) {
            'sm' => 'h-8 px-3 text-xs',
            'lg' => 'h-11 px-6 text-base',
            'icon' => 'size-9',
            default => 'h-9 px-4 text-sm',
        };
    $tag = $href ? 'a' : 'button';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @else type="{{ $type }}" @disabled($loading) @endif
    @if ($loading) aria-busy="true" @endif {{ $attributes->class($classes) }}>
    @if ($loading)
        <x-spinner class="size-4" />
    @elseif ($icon)
        <x-dynamic-component :component="'lucide-'.$icon" class="size-4" aria-hidden="true" />
    @endif
    {{ $slot }}
</{{ $tag }}>
