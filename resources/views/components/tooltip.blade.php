@props(['text', 'id' => 'tip-'.\Illuminate\Support\Str::random(8), 'side' => 'top'])
{{-- Put the same id in aria-describedby on the focusable element inside when the text adds information. --}}
<span class="group relative inline-flex" {{ $attributes }}>
    {{ $slot }}
    <span role="tooltip" id="{{ $id }}" @class([
        'pointer-events-none invisible absolute z-40 rounded-md bg-foreground px-2 py-1 text-xs whitespace-nowrap text-background opacity-0 transition-opacity group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100',
        'bottom-full left-1/2 mb-2 -translate-x-1/2' => $side === 'top',
        'top-1/2 left-full ml-2 -translate-y-1/2' => $side === 'right',
    ])>{{ $text }}</span>
</span>
