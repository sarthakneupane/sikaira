@if ($paginator->total() > 0)
    @php($item = 'inline-flex size-8 items-center justify-center rounded-full text-xs font-semibold tabular-nums')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            @if ($paginator->hasPages())
                <nav aria-label="Pagination" class="flex flex-wrap items-center gap-1">
                    @if ($paginator->onFirstPage())
                        <span class="{{ $item }} opacity-40" aria-hidden="true"><x-lucide-chevron-left class="size-4" /></span>
                    @else
                        <a class="{{ $item }} hover:bg-muted" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page"><x-lucide-chevron-left class="size-4" /></a>
                    @endif
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="{{ $item }} text-muted-foreground">{{ $element }}</span>
                        @else
                            @foreach ($element as $page => $url)
                                @if ($page === $paginator->currentPage())
                                    <span class="{{ $item }} bg-muted" aria-current="page">{{ $page }}</span>
                                @else
                                    <a class="{{ $item }} text-muted-foreground hover:bg-muted" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                    @if ($paginator->hasMorePages())
                        <a class="{{ $item }} hover:bg-muted" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page"><x-lucide-chevron-right class="size-4" /></a>
                    @else
                        <span class="{{ $item }} opacity-40" aria-hidden="true"><x-lucide-chevron-right class="size-4" /></span>
                    @endif
                </nav>
            @endif
        </div>
        <div class="flex items-center gap-3 text-sm text-muted-foreground tabular-nums">
            @if (! empty($perPageOptions))
                <form method="GET" class="flex items-center gap-2">
                    @foreach (request()->except(['per_page', 'page']) as $name => $value)
                        @if (is_string($value))
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <label for="per_page">Show:</label>
                    <select id="per_page" name="per_page" class="field w-auto! py-1!" x-data x-on:change="$el.form.submit()">
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($paginator->perPage() === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
            <p>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</p>
        </div>
    </div>
@endif
