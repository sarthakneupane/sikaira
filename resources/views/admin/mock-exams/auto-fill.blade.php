@extends('layouts.admin')

@section('title', 'Random fill')
@section('description', $exam->title.' — holds '.$held.' of '.($exam->question_count ?? '—').'. Questions are added to the ones it already holds.')

@section('actions')
    <x-button variant="outline" :href="route('admin.mock-exams.show', $exam)" icon="arrow-left">Back to the exam</x-button>
@endsection

@php
    $blank = ['subject_id' => '', 'chapter_id' => '', 'topic_id' => '', 'difficulty' => '', 'count' => $remaining ?: ''];
    // What was typed comes back after a refusal.
    $rows = array_values(array_map(
        fn ($rule): array => array_map(fn ($value): string => (string) $value, array_merge($blank, (array) $rule)),
        (array) old('rules', [$blank]),
    ));
@endphp

@section('content')
    @if (session('conflict'))
        <x-alert type="error" class="mb-4">{{ session('conflict') }} Check your rules and try again.</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4" title="No questions were added">
            <ul class="list-disc pl-4">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <div class="grid items-start gap-4 xl:grid-cols-3">
        <x-card title="Rules" description="Each rule takes that many random questions. No question is taken twice." class="xl:col-span-2">
            <form method="POST" action="{{ route('admin.mock-exams.auto-fill.store', $exam) }}"
                x-data="{
                    rows: @js($rows),
                    blank: @js($blank),
                    subjects: @js($hierarchy),
                    chapters(row) { return this.subjects.find(s => String(s.id) === row.subject_id)?.chapters ?? [] },
                    topics(row) { return this.chapters(row).find(c => String(c.id) === row.chapter_id)?.topics ?? [] },
                }">
                @csrf
                <input type="hidden" name="revision" value="{{ $exam->revision }}">

                <ol class="space-y-3">
                    <template x-for="(row, index) in rows" :key="index">
                        <li class="grid items-end gap-3 rounded-lg border p-3 sm:grid-cols-2 lg:grid-cols-3">
                            <label class="text-sm">
                                <span class="mb-1 block font-medium" x-text="'Rule ' + (index + 1) + ': subject'"></span>
                                <select class="field" x-bind:name="`rules[${index}][subject_id]`" x-model="row.subject_id" x-on:change="row.chapter_id = ''; row.topic_id = ''">
                                    <option value="">Any subject</option>
                                    <template x-for="subject in subjects" :key="subject.id">
                                        <option x-bind:value="subject.id" x-text="subject.name" x-bind:selected="String(subject.id) === row.subject_id"></option>
                                    </template>
                                </select>
                            </label>
                            <label class="text-sm">
                                <span class="mb-1 block font-medium">Chapter</span>
                                <select class="field" x-bind:name="`rules[${index}][chapter_id]`" x-model="row.chapter_id" x-on:change="row.topic_id = ''">
                                    <option value="">Any chapter</option>
                                    <template x-for="chapter in chapters(row)" :key="chapter.id">
                                        <option x-bind:value="chapter.id" x-text="chapter.name" x-bind:selected="String(chapter.id) === row.chapter_id"></option>
                                    </template>
                                </select>
                            </label>
                            <label class="text-sm">
                                <span class="mb-1 block font-medium">Topic</span>
                                <select class="field" x-bind:name="`rules[${index}][topic_id]`" x-model="row.topic_id">
                                    <option value="">Any topic</option>
                                    <template x-for="topic in topics(row)" :key="topic.id">
                                        <option x-bind:value="topic.id" x-text="topic.name" x-bind:selected="String(topic.id) === row.topic_id"></option>
                                    </template>
                                </select>
                            </label>
                            <label class="text-sm">
                                <span class="mb-1 block font-medium">Difficulty</span>
                                <select class="field" x-bind:name="`rules[${index}][difficulty]`" x-model="row.difficulty">
                                    <option value="">Any difficulty</option>
                                    @foreach ($difficulties as $difficulty)
                                        <option value="{{ $difficulty->value }}">{{ $difficulty->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="text-sm">
                                <span class="mb-1 block font-medium">Questions</span>
                                <input type="number" min="1" max="500" required class="field" x-bind:name="`rules[${index}][count]`" x-model="row.count">
                            </label>
                            <div>
                                <x-button type="button" variant="ghost" size="sm" icon="trash-2" x-show="rows.length > 1" x-on:click="rows.splice(index, 1)"
                                    x-bind:aria-label="'Remove rule ' + (index + 1)">Remove rule</x-button>
                            </div>
                        </li>
                    </template>
                </ol>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <x-button icon="shuffle">Add random questions</x-button>
                    <x-button type="button" variant="outline" icon="plus" x-on:click="rows.push({ ...blank, count: '' })" x-bind:disabled="rows.length >= {{ $maxRules }}">Add rule</x-button>
                    <span class="text-sm text-muted-foreground" aria-live="polite">
                        <span x-text="rows.reduce((sum, row) => sum + (Number(row.count) || 0), 0)"></span> asked for; the exam needs {{ $remaining }} more.
                    </span>
                </div>
            </form>
        </x-card>

        <x-card title="Available to add" description="Published, set for this level and not in the exam.">
            @if ($availability === [])
                <p class="text-sm text-muted-foreground">This level has no subjects.</p>
            @else
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th>Subject</th>
                            @foreach ($difficulties as $difficulty)
                                <th>{{ $difficulty->name }}</th>
                            @endforeach
                            <th>All</th>
                        </tr>
                    </x-slot:head>
                    @foreach ($availability as $row)
                        <tr>
                            <td>{{ $row['subject'] }}</td>
                            @foreach ($row['counts'] as $count)
                                <td>{{ $count }}</td>
                            @endforeach
                            <td class="font-semibold">{{ $row['total'] }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </div>
@endsection
