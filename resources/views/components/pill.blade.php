@props(['seed' => 0])
<span {{ $attributes->class('cat-'.($seed % 7).' inline-block max-w-full truncate rounded-md px-2.5 py-0.5 text-xs font-semibold') }}>{{ $slot }}</span>
