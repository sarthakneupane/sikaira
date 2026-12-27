{{-- Expects $mockExams with their examLevel loaded. --}}
<div class="grid gap-4 sm:grid-cols-2">
    @foreach ($mockExams as $exam)
        <x-card :title="$exam->title" :description="$exam->examLevel->name" class="flex flex-col">
            @if (($chosen ?? null) === $exam->exam_level_id)
                <p class="mb-2"><x-badge color="green">Your level</x-badge></p>
            @endif
            <p class="mb-4 text-sm text-muted-foreground">
                {{ $exam->question_count }} questions · {{ $exam->duration_minutes }} minutes · {{ (float) $exam->total_marks }} marks
            </p>
            <x-button variant="outline" :href="route('student.mock-exams.show', $exam->id)" class="mt-auto self-start" aria-label="View details: {{ $exam->title }}">View details</x-button>
        </x-card>
    @endforeach
</div>
