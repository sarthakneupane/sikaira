{{-- One version of a question for staff, correct answer marked. Never include on student pages. --}}
@php($languages = ['ne' => 'नेपाली', 'en' => 'English'])
@foreach ($languages as $code => $language)
    @if ($version->{"question_text_{$code}"})
        <p class="mb-2 text-lg whitespace-pre-line" lang="{{ $code }}" data-math>{{ $version->{"question_text_{$code}"} }}</p>
    @endif
@endforeach

@if ($version->questionImage)
    <img src="{{ $version->questionImage->url() }}" alt="Question image" class="mt-2 max-h-80 rounded-lg border">
@endif

<ol class="mt-4 space-y-2" aria-label="Answer options">
    @forelse ($version->options as $option)
        <li @class(['flex items-start gap-3 rounded-lg border px-3 py-2 text-sm', 'border-success! bg-success-soft' => $option->is_correct])>
            <span class="font-semibold">{{ chr(64 + $loop->iteration) }}.</span>
            <span class="flex-1 space-y-1">
                @foreach ($languages as $code => $language)
                    @if ($option->{"option_text_{$code}"})
                        <span class="block whitespace-pre-line" lang="{{ $code }}" data-math>{{ $option->{"option_text_{$code}"} }}</span>
                    @endif
                @endforeach
                @if ($option->image)
                    <img src="{{ $option->image->url() }}" alt="Image for option {{ chr(64 + $loop->iteration) }}" class="max-h-40 rounded-lg border">
                @endif
            </span>
            @if ($option->is_correct)
                <span class="flex shrink-0 items-center gap-1 font-semibold text-success"><x-lucide-check class="size-4" aria-hidden="true" />Correct answer</span>
            @endif
        </li>
    @empty
        <li class="text-sm text-muted-foreground">No options yet.</li>
    @endforelse
</ol>

<h3 class="mt-5 mb-1 text-sm">Explanation</h3>
@if ($version->explanation_ne || $version->explanation_en)
    @foreach ($languages as $code => $language)
        @if ($version->{"explanation_{$code}"})
            <p class="mb-2 text-sm whitespace-pre-line text-muted-foreground" lang="{{ $code }}" data-math>{{ $version->{"explanation_{$code}"} }}</p>
        @endif
    @endforeach
@else
    <p class="text-sm text-muted-foreground">None given.</p>
@endif
