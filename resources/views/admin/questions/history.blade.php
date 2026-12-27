<x-card title="History" description="Every action, oldest first. It cannot be edited.">
    <ol class="divide-y">
        @forelse ($question->history->sortBy('id') as $entry)
            <li class="py-2.5 text-sm first:pt-0 last:pb-0">
                <p>
                    <span class="font-semibold">{{ $entry->action->label() }}</span>
                    @if ($entry->version) · version {{ $entry->version->version_number }} @endif
                </p>
                <p class="text-muted-foreground">{{ $entry->user->name }} · {{ $entry->created_at->format('j M Y, H:i') }}</p>
                @if ($entry->comment)
                    <p class="mt-1 rounded-lg bg-muted px-3 py-2 whitespace-pre-line">{{ $entry->comment }}</p>
                @endif
            </li>
        @empty
            <li class="text-sm text-muted-foreground">Nothing recorded.</li>
        @endforelse
    </ol>
</x-card>
