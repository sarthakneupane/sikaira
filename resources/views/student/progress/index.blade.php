@extends('layouts.student')

@section('title', 'Progress')
@section('description', 'Each question counts once, by your latest answer to it.')

@section('content')
    <div class="space-y-4">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            @foreach ([
                'Questions practised' => $summary['answered'],
                'Practised today' => $summary['today'],
                'Correct' => $summary['answered'] ? round($summary['correct'] / $summary['answered'] * 100).'%' : '—',
                'Topics studied' => $topics->count(),
            ] as $label => $value)
                <x-card>
                    <p class="text-sm text-muted-foreground">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-semibold">{{ $value }}</p>
                </x-card>
            @endforeach
        </div>

        @if (! $summary['answered'] && $topics->isEmpty())
            <x-empty-state title="No study recorded yet" description="Check a practice answer, or mark a topic as studied." icon="chart-column">
                <x-button :href="route('student.practice.index')">Start practising</x-button>
            </x-empty-state>
        @endif

        @if ($summary['subjects']->isNotEmpty())
            <x-card title="By subject">
                <ul class="space-y-3">
                    @foreach ($summary['subjects'] as $subject)
                        <li>
                            <div class="flex justify-between gap-3 text-sm">
                                <span class="font-medium">{{ $subject['name'] }}</span>
                                <span class="shrink-0 text-muted-foreground">{{ $subject['correct'] }} of {{ $subject['answered'] }} correct</span>
                            </div>
                            {{-- The count above says the same in words. --}}
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                                <div class="h-full bg-primary" style="width: {{ $subject['correct'] / $subject['answered'] * 100 }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        @endif

        @if ($recent->isNotEmpty())
            <x-card title="Recent answers">
                <ul class="divide-y">
                    @foreach ($recent as ['answer' => $answer, 'available' => $available])
                        <li class="flex items-start justify-between gap-3 py-2.5 text-sm">
                            <span class="min-w-0 break-words">
                                @if ($available)
                                    <a href="{{ route('student.practice.show', [$answer->question_id, 'level' => '']) }}" data-math class="hover:text-link">{{ $answer->version->preview() }}</a>
                                @else
                                    <span class="text-muted-foreground">This question is no longer available.</span>
                                @endif
                                <span class="block text-xs text-muted-foreground">{{ $answer->created_at->timezone(config('sikaira.timezone'))->format('j M, g:i a') }}</span>
                            </span>
                            <x-badge :color="$answer->is_correct ? 'green' : 'red'" class="shrink-0">{{ $answer->is_correct ? 'Correct' : 'Incorrect' }}</x-badge>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        @endif

        @if ($topics->isNotEmpty())
            <x-card title="Studied topics">
                <ul class="divide-y">
                    @foreach ($topics as $topic)
                        <li class="py-2.5 text-sm">
                            <a href="{{ route('student.topics.show', $topic) }}" class="font-medium hover:text-link">{{ $topic->name }}</a>
                            <span class="block text-xs text-muted-foreground">{{ $topic->chapter->subject->name }} · {{ $topic->chapter->name }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        @endif
    </div>
@endsection
