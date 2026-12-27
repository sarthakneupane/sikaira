@props(['color' => 'slate'])
@php
    $classes = match ($color) {
        'green' => 'bg-success-soft text-success',
        'amber' => 'bg-warning-soft text-warning',
        'red' => 'bg-danger-soft text-danger',
        'indigo' => 'bg-accent text-accent-foreground',
        default => 'bg-muted text-muted-foreground',
    };
@endphp
<span {{ $attributes->class("inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium $classes") }}>{{ $slot }}</span>
