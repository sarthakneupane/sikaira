{{-- Expects $materials with subject, chapter and topic loaded. --}}
<ul class="divide-y">
    @foreach ($materials as $material)
        <li>
            <a href="{{ route('student.learning-materials.show', $material->id) }}" class="-mx-2 flex items-start justify-between gap-3 rounded-lg px-2 py-3 hover:bg-muted">
                <span class="min-w-0 break-words">
                    <span class="font-medium">{{ $material->title }}</span>
                    <span class="block text-xs text-muted-foreground">{{ collect([$material->subject->name, $material->chapter?->name, $material->topic?->name])->filter()->implode(' · ') }}</span>
                    @if ($material->description)
                        <span class="mt-1 block text-sm text-muted-foreground">{{ Str::limit($material->description, 140) }}</span>
                    @endif
                </span>
                <x-badge class="shrink-0">{{ $material->file_path ? 'PDF · '.Number::fileSize($material->file_size ?? 0, 1) : 'Notes' }}</x-badge>
            </a>
        </li>
    @endforeach
</ul>
