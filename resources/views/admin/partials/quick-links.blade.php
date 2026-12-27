{{-- $quickExaminations comes from a view composer. --}}
@if ($quickExaminations->isNotEmpty())
    <details class="group mt-4 border-t pt-4" open>
        <summary class="flex cursor-pointer list-none items-center justify-between px-1 pb-2 text-xs font-semibold text-muted-foreground hover:text-foreground">
            Examinations<x-lucide-chevron-down class="size-4 transition-transform group-open:rotate-180" aria-hidden="true" />
        </summary>
        <ul class="space-y-1">
            @foreach ($quickExaminations as $examination)
                <li>
                    <a href="{{ route('admin.exam-levels.index', ['examination' => $examination->id]) }}" class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 text-[13px] text-muted-foreground hover:bg-muted hover:text-foreground">
                        <span @class(['size-2 shrink-0 rounded-full', ['bg-success', 'bg-primary', 'bg-warning'][$loop->index % 3]])></span>
                        <span class="truncate">{{ $examination->name }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </details>
@endif
