@extends('layouts.student')

@section('title', 'Namaste, '.$name)

@section('content')
    <div class="space-y-4">
        @if ($level)
            <x-card :title="$level->examination->name" :description="$level->name">
                <div class="flex flex-wrap gap-2">
                    <x-button :href="route('student.practice.index')" icon="circle-help">Practise</x-button>
                    <x-button variant="outline" :href="route('student.subjects.index')" icon="book">Subjects</x-button>
                    <x-button variant="ghost" :href="route('student.examination')">Change examination</x-button>
                </div>
            </x-card>
        @else
            <x-card title="Choose your examination" description="Pick the level you are preparing for, so we can show what matters to you.">
                <x-button :href="route('student.examination')" icon="arrow-right">Choose examination</x-button>
            </x-card>
        @endif

        @if ($lastTopic)
            <x-card title="Continue studying" :description="$lastTopic->chapter->subject->name.' · '.$lastTopic->chapter->name">
                <x-button variant="outline" :href="route('student.topics.show', $lastTopic)" icon="arrow-right" class="max-w-full">
                    <span class="truncate">{{ $lastTopic->name }}</span>
                </x-button>
            </x-card>
        @endif

        <section aria-labelledby="progress-heading">
            <div class="mb-2 flex items-center justify-between gap-3">
                <h2 id="progress-heading" class="text-lg">Your progress</h2>
                <a href="{{ route('student.progress.index') }}" class="text-sm text-link hover:underline">See all progress</a>
            </div>
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ([
                    'Questions practised' => $summary['answered'],
                    'Correct' => $summary['answered'] ? round($summary['correct'] / $summary['answered'] * 100).'%' : '—',
                    'Topics studied' => $studiedTopics,
                    'Bookmarks' => $bookmarks,
                ] as $label => $value)
                    <div class="rounded-xl border bg-card p-4">
                        <dt class="text-sm text-muted-foreground">{{ $label }}</dt>
                        <dd class="mt-1 text-2xl font-semibold">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        @if ($recent->isNotEmpty())
            <x-card title="Recent answers">
                <ul class="divide-y">
                    @foreach ($recent as ['answer' => $answer, 'available' => $available])
                        <li class="flex items-start justify-between gap-3 py-2.5 text-sm">
                            @if ($available)
                                <a href="{{ route('student.practice.show', [$answer->question_id, 'level' => '']) }}" data-math class="min-w-0 break-words hover:text-link">{{ $answer->version->preview() }}</a>
                            @else
                                <span class="text-muted-foreground">This question is no longer available.</span>
                            @endif
                            <x-badge :color="$answer->is_correct ? 'green' : 'red'" class="shrink-0">{{ $answer->is_correct ? 'Correct' : 'Incorrect' }}</x-badge>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        @endif

        @if ($mockExams->isNotEmpty())
            <section aria-labelledby="mocks-heading" class="space-y-2">
                <h2 id="mocks-heading" class="text-lg">Mock examinations</h2>
                @include('student.mock-exams.list')
            </section>
        @endif

        @if ($materials->isNotEmpty())
            <x-card title="New learning materials">
                @include('student.materials.list')
            </x-card>
        @endif
    </div>
@endsection
