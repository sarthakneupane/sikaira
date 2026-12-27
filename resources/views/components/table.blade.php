<div {{ $attributes->class('overflow-x-auto rounded-xl border bg-card') }}>
    <table class="min-w-full divide-y text-sm">
        @isset($head)
            <thead class="bg-muted/50 text-left text-muted-foreground [&_th]:px-4 [&_th]:py-3 [&_th]:font-medium">{{ $head }}</thead>
        @endisset
        <tbody class="divide-y [&_td]:px-4 [&_td]:py-3 [&_tr:hover]:bg-muted/40">{{ $slot }}</tbody>
    </table>
</div>
