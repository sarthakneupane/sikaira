@extends('layouts.admin')

@section('title', $question ? 'Edit question #'.$question->id : 'Create question')
@section('description', 'Saved as a draft. Nothing here reaches students until it is published.')

@if ($question)
    @section('actions')
        <x-button variant="outline" :href="route('admin.questions.show', $question)" icon="arrow-left">Question details</x-button>
    @endsection
@endif

@php
    $conflict = session('conflict');
    $unsaved = session()->getOldInput() !== [];
    $canSubmit = $question ? auth()->user()->can('submit', $question) : auth()->user()->can('questions.submit');
    $languages = ['ne' => 'Nepali', 'en' => 'English'];
@endphp

@section('content')
    @if ($conflict)
        <x-alert type="error" class="mb-4">
            <p class="font-semibold">{{ $conflict }}</p>
            <p>Your text is still below but cannot be saved over the newer version. Copy anything you need, then load the latest.</p>
            <p class="mt-2 flex flex-wrap gap-4">
                <a class="font-semibold underline" href="{{ route('admin.questions.show', $question) }}" target="_blank" rel="noopener">Review the latest (new tab)</a>
                <a class="font-semibold underline" href="{{ route('admin.questions.edit', $question) }}">Discard mine and load the latest</a>
            </p>
        </x-alert>
    @endif

    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            <ul class="list-disc pl-4">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @if ($feedback)
        <x-alert type="warning" class="mb-4">
            <p class="font-semibold">{{ $feedback->action->label() }} by {{ $feedback->user->name }}</p>
            <p class="whitespace-pre-line">{{ $feedback->comment }}</p>
        </x-alert>
    @endif

    @if ($version?->status === App\Enums\ContentStatus::Rejected)
        <x-alert type="info" class="mb-4">Version {{ $version->version_number }} was rejected and is closed. Saving starts a new version.</x-alert>
    @elseif ($version?->status === App\Enums\ContentStatus::Published)
        <x-alert type="info" class="mb-4">Version {{ $version->version_number }} is live. Saving creates a new draft and leaves the live version as it is.</x-alert>
    @elseif ($version?->status === App\Enums\ContentStatus::Review)
        <x-alert type="warning" class="mb-4">This version is in review. Saving sends it back to draft.</x-alert>
    @endif

    <form method="POST" action="{{ $question ? route('admin.questions.update', $question) : route('admin.questions.store') }}"
        x-data="questionEditor(@js($state), @js($hierarchy), @js(route('admin.question-media.store')), @js($unsaved))" x-on:submit="submitting = true">
        @csrf
        @if ($question)
            @method('PUT')
            <input type="hidden" name="revision" value="{{ $revision }}">
        @endif
        <input type="hidden" name="question_type" value="single_choice">

        <div class="mb-4 grid grid-cols-2 gap-2 lg:hidden" role="group" aria-label="Editor view">
            <button type="button" class="rounded-lg border px-3 py-2 text-sm font-semibold" x-on:click="tab = 'edit'" x-bind:class="tab === 'edit' && 'bg-accent'" x-bind:aria-pressed="tab === 'edit'">Edit</button>
            <button type="button" class="rounded-lg border px-3 py-2 text-sm font-semibold" x-on:click="tab = 'preview'" x-bind:class="tab === 'preview' && 'bg-accent'" x-bind:aria-pressed="tab === 'preview'">Preview</button>
        </div>

        <p class="mb-3 rounded-lg bg-danger-soft px-3 py-2 text-sm text-danger" role="alert" x-show="uploadError" x-text="uploadError" x-cloak></p>

        <div class="grid items-start gap-4 lg:grid-cols-5">
            <div class="min-w-0 space-y-4 lg:col-span-3" x-bind:class="tab !== 'edit' && 'max-lg:hidden'">
                <x-card title="Question" description="Write it in Nepali, English or both. Maths: \( … \) in a line, $$ … $$ on its own.">
                    <div class="space-y-3">
                        @foreach ($languages as $code => $language)
                            <div>
                                <label for="question_text_{{ $code }}" class="mb-1 block text-sm font-medium">Question in {{ $language }}</label>
                                <textarea id="question_text_{{ $code }}" name="question_text_{{ $code }}" rows="3" lang="{{ $code }}" class="field" x-model="form.question_text_{{ $code }}"></textarea>
                            </div>
                        @endforeach

                        <input type="hidden" name="question_image_id" x-bind:value="form.image?.id ?? ''">
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="text-sm font-medium">
                                <span class="mb-1 block">Question image (optional)</span>
                                <input type="file" accept="image/jpeg,image/png,image/webp" class="text-sm" x-on:change="upload($event, (image) => form.image = image)">
                            </label>
                            <template x-if="form.image">
                                <div class="flex items-center gap-2">
                                    <img x-bind:src="form.image.url" alt="Question image" class="h-16 rounded border">
                                    <x-button type="button" variant="ghost" size="sm" x-on:click="form.image = null">Remove image</x-button>
                                </div>
                            </template>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label for="difficulty" class="mb-1 block text-sm font-medium">Difficulty</label>
                                <select id="difficulty" name="difficulty" class="field" x-model="form.difficulty">
                                    @foreach ($difficulties as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="marks" class="mb-1 block text-sm font-medium">Marks</label>
                                <input id="marks" name="marks" type="number" step="0.01" min="0.01" max="999" class="field" x-model="form.marks">
                            </div>
                            <div>
                                <label for="negative_marks" class="mb-1 block text-sm font-medium">Negative marks</label>
                                <input id="negative_marks" name="negative_marks" type="number" step="0.01" min="0" class="field" x-model="form.negative_marks">
                            </div>
                        </div>
                    </div>
                </x-card>

                <x-card title="Academic placement" description="Saved with this version. A shared subject can serve several levels.">
                    <div class="space-y-3">
                        <div>
                            <label for="examination" class="mb-1 block text-sm font-medium">Examination</label>
                            <select id="examination" class="field" x-model="examination">
                                @foreach ($hierarchy['examinations'] as $examination)
                                    <option value="{{ $examination['id'] }}">{{ $examination['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <fieldset>
                            <legend class="mb-1 text-sm font-medium">Levels</legend>
                            <div class="flex flex-wrap gap-x-4 gap-y-2">
                                <template x-for="level in levels" x-bind:key="level.id">
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="level_ids[]" class="size-4 accent-primary" x-bind:value="level.id"
                                            x-bind:checked="form.level_ids.includes(level.id)"
                                            x-on:change="form.level_ids = $event.target.checked ? [...form.level_ids, level.id] : form.level_ids.filter((id) => id !== level.id); levelsChanged()">
                                        <span x-text="level.name"></span>
                                    </label>
                                </template>
                            </div>
                        </fieldset>
                        <div class="grid gap-3 sm:grid-cols-3">
                            @foreach (['subject' => ['Subject', 'Choose a subject', "subject_id", "chapter_id = ''; form.topic_id = ''"], 'chapter' => ['Chapter (optional)', 'No chapter', 'chapter_id', "topic_id = ''"], 'topic' => ['Topic (optional)', 'No topic', 'topic_id', null]] as $key => [$label, $empty, $field, $reset])
                                <div>
                                    <label for="{{ $field }}" class="mb-1 block text-sm font-medium">{{ $label }}</label>
                                    <select id="{{ $field }}" name="{{ $field }}" class="field" x-model="form.{{ $field }}" @if ($reset) x-on:change="form.{{ $reset }}" @endif>
                                        <option value="">{{ $empty }}</option>
                                        <template x-for="item in {{ $key }}s" x-bind:key="item.id">
                                            <option x-bind:value="item.id" x-text="item.name"></option>
                                        </template>
                                    </select>
                                </div>
                            @endforeach
                        </div>
                        <p class="text-xs text-muted-foreground" x-show="! form.level_ids.length">Tick a level to see its subjects.</p>
                    </div>
                </x-card>

                <x-card title="Answer options" description="Exactly one must be correct before review.">
                    <ol class="space-y-3">
                        <template x-for="(option, index) in form.options" x-bind:key="option.key">
                            <li class="rounded-lg border p-3" x-bind:class="option.correct && 'border-success! bg-success-soft'">
                                <div class="mb-2 flex flex-wrap items-center gap-2">
                                    <span class="font-semibold" x-text="letter(index)"></span>
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="radio" name="correct_choice" class="size-4 accent-primary" x-bind:checked="option.correct" x-on:change="markCorrect(option)">
                                        Correct answer
                                    </label>
                                    <span class="ml-auto flex">
                                        <x-button type="button" variant="ghost" size="icon" icon="arrow-up" x-on:click="moveOption(index, -1)" x-bind:disabled="index === 0" x-bind:aria-label="`Move option ${letter(index)} up`" />
                                        <x-button type="button" variant="ghost" size="icon" icon="arrow-down" x-on:click="moveOption(index, 1)" x-bind:disabled="index === form.options.length - 1" x-bind:aria-label="`Move option ${letter(index)} down`" />
                                        <x-button type="button" variant="ghost" size="icon" icon="trash-2" x-on:click="form.options.splice(index, 1)" x-bind:aria-label="`Remove option ${letter(index)}`" />
                                    </span>
                                </div>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ($languages as $code => $language)
                                        <textarea rows="2" lang="{{ $code }}" class="field" placeholder="{{ $language }}" x-model="option.{{ $code }}"
                                            x-bind:name="`options[${index}][option_text_{{ $code }}]`" x-bind:aria-label="`Option ${letter(index)} in {{ $language }}`"></textarea>
                                    @endforeach
                                </div>
                                <input type="hidden" x-bind:name="`options[${index}][is_correct]`" x-bind:value="option.correct ? 1 : 0">
                                <input type="hidden" x-bind:name="`options[${index}][image_id]`" x-bind:value="option.image?.id ?? ''">
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <input type="file" accept="image/jpeg,image/png,image/webp" class="text-xs" x-on:change="upload($event, (image) => option.image = image)" x-bind:aria-label="`Image for option ${letter(index)}`">
                                    <template x-if="option.image">
                                        <span class="flex items-center gap-2">
                                            <img x-bind:src="option.image.url" alt="" class="h-12 rounded border">
                                            <x-button type="button" variant="ghost" size="sm" x-on:click="option.image = null">Remove image</x-button>
                                        </span>
                                    </template>
                                </div>
                            </li>
                        </template>
                    </ol>
                    <x-button type="button" variant="outline" size="sm" icon="plus" class="mt-3" x-on:click="addOption()" x-bind:disabled="form.options.length >= 10">Add option</x-button>
                    <p class="mt-2 text-sm text-warning" x-show="missing.length" x-cloak x-text="`Some options have no ${missing.join(' or ')} text. Students reading that language will see the other one.`"></p>
                </x-card>

                <x-card title="Explanation" description="Shown to students only after they submit.">
                    <div class="space-y-3">
                        @foreach ($languages as $code => $language)
                            <div>
                                <label for="explanation_{{ $code }}" class="mb-1 block text-sm font-medium">Explanation in {{ $language }}</label>
                                <textarea id="explanation_{{ $code }}" name="explanation_{{ $code }}" rows="3" lang="{{ $code }}" class="field" x-model="form.explanation_{{ $code }}"></textarea>
                            </div>
                        @endforeach
                    </div>
                </x-card>

                <x-card title="Tags" description="Internal labels. They apply to the whole question as soon as you save.">
                    <ul class="mb-2 flex flex-wrap gap-2">
                        <template x-for="(tag, index) in form.tags" x-bind:key="tag">
                            <li class="flex items-center gap-1 rounded-full bg-accent px-3 py-1 text-xs font-semibold text-accent-foreground">
                                <input type="hidden" name="tags[]" x-bind:value="tag">
                                <span x-text="tag"></span>
                                <button type="button" x-on:click="form.tags.splice(index, 1)" x-bind:aria-label="`Remove tag ${tag}`">×</button>
                            </li>
                        </template>
                    </ul>
                    {{-- Sent when there are no tags, so removing the last one is saved. --}}
                    <template x-if="! form.tags.length"><input type="hidden" name="tags" value=""></template>
                    <div class="flex gap-2">
                        <input type="text" list="tag-suggestions" maxlength="50" class="field" placeholder="Add a tag" aria-label="New tag" x-model="newTag" x-on:keydown.enter.prevent="addTag()">
                        <x-button type="button" variant="outline" size="sm" x-on:click="addTag()">Add</x-button>
                    </div>
                    <datalist id="tag-suggestions">
                        @foreach ($tagSuggestions as $name)
                            <option value="{{ $name }}"></option>
                        @endforeach
                    </datalist>
                </x-card>
            </div>

            <aside class="min-w-0 lg:sticky lg:top-4 lg:col-span-2 lg:max-h-[calc(100vh-2rem)] lg:overflow-y-auto" x-bind:class="tab !== 'preview' && 'max-lg:hidden'" aria-label="Preview">
                <x-card title="Preview" description="Staff view, with the answer marked.">
                    <div class="mb-3 flex gap-1" role="group" aria-label="Preview language">
                        @foreach (['both' => 'Both', 'ne' => 'नेपाली', 'en' => 'English'] as $code => $label)
                            <button type="button" class="rounded-lg border px-3 py-1 text-xs font-semibold" x-on:click="language = '{{ $code }}'" x-bind:class="language === '{{ $code }}' && 'bg-accent'" x-bind:aria-pressed="language === '{{ $code }}'">{{ $label }}</button>
                        @endforeach
                    </div>
                    @foreach ($languages as $code => $language)
                        <p class="mb-2 text-lg break-words whitespace-pre-line" lang="{{ $code }}" x-show="shows('{{ $code }}') && form.question_text_{{ $code }}" x-math="form.question_text_{{ $code }}"></p>
                    @endforeach
                    <template x-if="form.image"><img x-bind:src="form.image.url" alt="Question image" class="max-h-72 rounded-lg border"></template>
                    <ol class="mt-3 space-y-2">
                        <template x-for="(option, index) in form.options" x-bind:key="option.key">
                            <li class="flex items-start gap-3 rounded-lg border px-3 py-2 text-sm" x-bind:class="option.correct && 'border-success! bg-success-soft'">
                                <span class="font-semibold" x-text="letter(index)"></span>
                                <span class="min-w-0 flex-1 space-y-1 break-words">
                                    @foreach ($languages as $code => $language)
                                        <span class="block whitespace-pre-line" lang="{{ $code }}" x-show="shows('{{ $code }}') && option.{{ $code }}" x-math="option.{{ $code }}"></span>
                                    @endforeach
                                    <template x-if="option.image"><img x-bind:src="option.image.url" alt="" class="max-h-32 rounded border"></template>
                                </span>
                                <span class="font-semibold text-success" x-show="option.correct">✓ Correct</span>
                            </li>
                        </template>
                    </ol>
                    <div x-show="form.explanation_ne || form.explanation_en">
                        <h3 class="mt-4 mb-1 text-sm">Explanation</h3>
                        @foreach ($languages as $code => $language)
                            <p class="mb-2 text-sm break-words whitespace-pre-line text-muted-foreground" lang="{{ $code }}" x-show="shows('{{ $code }}') && form.explanation_{{ $code }}" x-math="form.explanation_{{ $code }}"></p>
                        @endforeach
                    </div>
                </x-card>
            </aside>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-end gap-3 border-t pt-4">
            <p class="mr-auto text-sm text-muted-foreground" x-show="uploading" x-cloak role="status">Uploading image…</p>
            <x-button variant="outline" name="intent" value="draft" :disabled="(bool) $conflict" x-bind:disabled="uploading > 0 || {{ $conflict ? 'true' : 'false' }}">Save draft</x-button>
            @if ($canSubmit)
                <x-button name="intent" value="review" :disabled="(bool) $conflict" x-bind:disabled="uploading > 0 || {{ $conflict ? 'true' : 'false' }}">Save and submit for review</x-button>
            @endif
        </div>
    </form>
@endsection
