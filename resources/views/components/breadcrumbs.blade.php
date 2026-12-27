@props(['items', 'full' => false])
{{-- items: list of [label, url|null]. The last one is the current page.
    Narrow screens show only that one, unless "full" keeps the whole trail and lets it wrap. --}}
<nav aria-label="Breadcrumb" {{ $attributes->class('min-w-0 text-sm') }}>
    <ol @class(['flex items-center gap-2', 'truncate' => ! $full, 'flex-wrap' => $full])>
        @foreach ($items as [$label, $url])
            @if ($loop->last)
                <li class="truncate font-medium" aria-current="page">{{ $label }}</li>
            @else
                <li @class(['text-muted-foreground', 'max-sm:hidden' => ! $full])>
                    @if ($url)
                        <a href="{{ $url }}" class="hover:text-foreground">{{ $label }}</a>
                    @else
                        {{ $label }}
                    @endif
                </li>
                <li @class(['text-muted-foreground/60', 'max-sm:hidden' => ! $full]) aria-hidden="true">/</li>
            @endif
        @endforeach
    </ol>
</nav>
