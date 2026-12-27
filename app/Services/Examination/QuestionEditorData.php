<?php

namespace App\Services\Examination;

use App\Enums\Difficulty;
use App\Enums\QuestionAction;
use App\Models\Chapter;
use App\Models\Examination;
use App\Models\Question;
use App\Models\QuestionMedia;
use App\Models\QuestionTag;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\Topic;

/**
 * Read side of the question editor: the form's starting state and the academic choices.
 */
class QuestionEditorData
{
    /**
     * @param  array<string, mixed>  $old  input of a rejected save, which wins over what is stored
     * @return array<string, mixed>
     */
    public function for(?Question $question, array $old): array
    {
        $question?->load(['openVersion', 'publishedVersion', 'latestVersion', 'tags']);
        // After a rejection with nothing live, start from the rejected wording.
        $version = $question?->openVersion ?? $question?->publishedVersion ?? $question?->latestVersion;
        $outcome = $question?->history()->with('user')
            ->whereIn('action', [QuestionAction::SentBack, QuestionAction::Rejected, QuestionAction::Published])
            ->latest('id')->first();
        $version?->load(['options.image', 'questionImage', 'levels']);

        return [
            'question' => $question,
            'version' => $version,
            'feedback' => $outcome?->action === QuestionAction::Published ? null : $outcome,
            'revision' => $old['revision'] ?? $question?->revision,
            'state' => $old === [] ? $this->stored($question, $version) : $this->typed($old),
            'hierarchy' => $this->hierarchy(),
            'difficulties' => collect(Difficulty::cases())->mapWithKeys(fn (Difficulty $case): array => [$case->value => $case->name])->all(),
            'tagSuggestions' => QuestionTag::orderBy('name')->limit(200)->pluck('name'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stored(?Question $question, ?QuestionVersion $version): array
    {
        $options = $version?->options->map(fn ($option): array => [
            'ne' => $option->option_text_ne ?? '',
            'en' => $option->option_text_en ?? '',
            'image' => $this->image($option->image),
            'correct' => $option->is_correct,
        ])->all();

        return [
            'level_ids' => $version?->levels->modelKeys() ?? [],
            'subject_id' => (string) $version?->subject_id,
            'chapter_id' => (string) $version?->chapter_id,
            'topic_id' => (string) $version?->topic_id,
            'question_text_ne' => $version?->question_text_ne ?? '',
            'question_text_en' => $version?->question_text_en ?? '',
            'explanation_ne' => $version?->explanation_ne ?? '',
            'explanation_en' => $version?->explanation_en ?? '',
            'difficulty' => $version?->difficulty->value ?? Difficulty::Medium->value,
            'marks' => (float) ($version?->marks ?? 1),
            'negative_marks' => (float) ($version?->negative_marks ?? 0),
            'image' => $this->image($version?->questionImage),
            'options' => $version ? $options : array_fill(0, 4, ['ne' => '', 'en' => '', 'image' => null, 'correct' => false]),
            'tags' => $question?->tags->pluck('name')->all() ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $old
     * @return array<string, mixed>
     */
    private function typed(array $old): array
    {
        $options = array_values($old['options'] ?? []);
        $media = QuestionMedia::findMany([$old['question_image_id'] ?? null, ...array_column($options, 'image_id')])->keyBy('id');
        $text = fn (array $from, string $key): string => (string) ($from[$key] ?? '');

        $state = [
            'level_ids' => array_map(intval(...), $old['level_ids'] ?? []),
            'image' => $this->image($media->get($old['question_image_id'] ?? 0)),
            'options' => array_map(fn (array $option): array => [
                'ne' => $text($option, 'option_text_ne'),
                'en' => $text($option, 'option_text_en'),
                'image' => $this->image($media->get($option['image_id'] ?? 0)),
                'correct' => (bool) ($option['is_correct'] ?? false),
            ], $options),
            'tags' => array_values(array_filter((array) ($old['tags'] ?? []))),
        ];

        foreach (['subject_id', 'chapter_id', 'topic_id', 'question_text_ne', 'question_text_en', 'explanation_ne', 'explanation_en', 'difficulty', 'marks', 'negative_marks'] as $key) {
            $state[$key] = $text($old, $key);
        }

        return $state;
    }

    /**
     * @return array{id: int, url: string}|null
     */
    private function image(?QuestionMedia $media): ?array
    {
        return $media ? ['id' => $media->id, 'url' => $media->url()] : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function hierarchy(): array
    {
        return [
            'examinations' => Examination::with('levels:id,examination_id,name,display_order')->orderBy('display_order')->orderBy('id')->get()
                ->map(fn (Examination $examination): array => [
                    'id' => $examination->id,
                    'name' => $examination->name,
                    'levels' => $examination->levels->map->only(['id', 'name'])->values()->all(),
                ])->all(),
            'subjects' => Subject::with('examLevels:id')->orderBy('name')->get()
                ->map(fn (Subject $subject): array => ['id' => $subject->id, 'name' => $subject->name, 'levels' => $subject->examLevels->modelKeys()])
                ->all(),
            'chapters' => Chapter::orderBy('display_order')->orderBy('id')->get(['id', 'subject_id', 'name'])->toArray(),
            'topics' => Topic::orderBy('display_order')->orderBy('id')->get(['id', 'chapter_id', 'name'])->toArray(),
        ];
    }
}
