<ul class="divide-y">
    @foreach ($subjects as $subject)
        <li>
            <a href="{{ route('student.subjects.show', $subject) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-3 hover:bg-muted">
                <span>
                    <span class="font-medium">{{ $subject->name }}</span>
                    <span class="block text-sm text-muted-foreground">
                        {{ $subject->chapters_count }} {{ Str::plural('chapter', $subject->chapters_count) }} ·
                        {{ $subject->topics_count }} {{ Str::plural('topic', $subject->topics_count) }}
                    </span>
                </span>
                <x-lucide-chevron-right class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
            </a>
        </li>
    @endforeach
</ul>
