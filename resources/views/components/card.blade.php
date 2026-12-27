@props(['title' => null, 'description' => null])
<section {{ $attributes->class('rounded-xl border bg-card p-5 shadow-xs') }}>
    @if ($title || isset($actions))
        <div class="mb-4 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold">{{ $title }}</h2>
                @if ($description)
                    <p class="text-sm text-muted-foreground">{{ $description }}</p>
                @endif
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif
    {{ $slot }}
    @isset($footer)
        <div class="mt-4 border-t pt-4">{{ $footer }}</div>
    @endisset
</section>
