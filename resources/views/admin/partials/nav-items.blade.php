{{-- Expects $items, $label, and the layout's $url and $isActive closures. Items with a "group" go in a collapsible section. --}}
<nav aria-label="{{ $label }}">
    @foreach (collect($items)->groupBy(fn (array $item): string => $item['group'] ?? '') as $group => $links)
        @if ($group !== '')
            <details class="group mt-4 border-t pt-4" open>
                <summary class="flex cursor-pointer list-none items-center justify-between px-1 pb-2 text-xs font-semibold text-muted-foreground hover:text-foreground">
                    {{ $group }}<x-lucide-chevron-down class="size-4 transition-transform group-open:rotate-180" aria-hidden="true" />
                </summary>
        @endif
        <div class="space-y-1">
            @foreach ($links as $item)
                <a href="{{ $url($item) }}" @if ($isActive($item)) aria-current="page" @endif
                    class="flex items-center gap-2.5 rounded-lg border border-transparent px-3 py-2 text-sm text-muted-foreground hover:bg-muted hover:text-foreground aria-[current=page]:border-border aria-[current=page]:bg-card aria-[current=page]:font-semibold aria-[current=page]:text-foreground aria-[current=page]:shadow-xs [&[aria-current=page]>svg]:text-link">
                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-4.5 shrink-0" aria-hidden="true" />
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>
        @if ($group !== '')
            </details>
        @endif
    @endforeach
</nav>
