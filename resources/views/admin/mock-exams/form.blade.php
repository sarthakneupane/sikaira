@extends('layouts.admin')

@section('title', $exam ? 'Edit mock exam' : 'Create mock exam')
@section('description', 'Saved as a draft. Students cannot see it until it is published.')

@section('content')
    @if (session('conflict'))
        <x-alert type="error" class="mb-4 max-w-3xl">
            <p class="font-semibold">{{ session('conflict') }}</p>
            <p>What you typed is still below but cannot be saved over the newer version.
                <a class="font-semibold underline" href="{{ route('admin.mock-exams.edit', $exam) }}">Discard it and load the latest</a>
            </p>
        </x-alert>
    @endif
    @error('status')
        <x-alert type="error" class="mb-4 max-w-3xl">{{ $message }}</x-alert>
    @enderror

    <form method="POST" action="{{ $exam ? route('admin.mock-exams.update', $exam) : route('admin.mock-exams.store') }}" class="max-w-3xl space-y-4"
        x-data="{ negative: @js((bool) (old() ? old('negative_marking_enabled') : $exam?->negative_marking_enabled)) }">
        @csrf
        @if ($exam)
            @method('PUT')
            {{-- A refused stale save keeps its old number, so it cannot be sent again over the newer version. --}}
            <input type="hidden" name="revision" value="{{ old('revision', $exam->revision) }}">
        @endif

        <x-card title="About">
            <div class="space-y-4">
                <x-input name="title" label="Title" :value="$exam?->title" maxlength="255" hint="May hold both Nepali and English." />
                <x-select name="exam_level_id" label="Examination and level" :options="$levels" :selected="$exam?->exam_level_id" placeholder="Choose a level" />
                <x-textarea name="description" label="Description" :value="$exam?->description" rows="3" />
                <x-textarea name="instructions_ne" label="Instructions (Nepali)" :value="$exam?->instructions_ne" />
                <x-textarea name="instructions_en" label="Instructions (English)" :value="$exam?->instructions_en" />
            </div>
        </x-card>

        <x-card title="Timing and marks">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="duration_minutes" label="Duration (minutes)" type="number" min="1" max="600" :value="$exam?->duration_minutes" />
                <x-input name="question_count" label="Number of questions" type="number" min="1" max="500" :value="$exam?->question_count" />
                <x-input name="total_marks" label="Total marks" type="number" step="0.01" min="0.01" :value="$exam ? (float) $exam->total_marks : null" />
                <x-input name="pass_marks" label="Pass marks" type="number" step="0.01" min="0" :value="$exam?->pass_marks === null ? null : (float) $exam->pass_marks" hint="Leave empty if there is no pass mark." />
                <div class="sm:col-span-2">
                    <x-checkbox name="negative_marking_enabled" label="Deduct marks for wrong answers" :checked="(bool) $exam?->negative_marking_enabled" x-model="negative" />
                </div>
                <div x-show="negative">
                    <x-input name="negative_marking_percent" label="Deduction (% of the question's marks)" type="number" step="0.01" min="0.01" max="100"
                        :value="$exam?->negative_marking_percent === null ? null : (float) $exam->negative_marking_percent" />
                </div>
            </div>
        </x-card>

        <div class="flex gap-2">
            <x-button>{{ $exam ? 'Save changes' : 'Create mock exam' }}</x-button>
            <x-button variant="outline" :href="$exam ? route('admin.mock-exams.show', $exam) : route('admin.mock-exams.index')">Cancel</x-button>
        </div>
    </form>
@endsection
