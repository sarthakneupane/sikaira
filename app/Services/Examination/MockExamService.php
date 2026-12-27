<?php

namespace App\Services\Examination;

use App\Enums\ContentStatus;
use App\Exceptions\StaleMockExamException;
use App\Models\MockExam;
use App\Models\MockExamQuestion;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The only writer of mock examinations. Every action locks the exam, checks the revision the
 * person was looking at and raises it. Only a draft nobody has attempted may be edited.
 */
class MockExamService
{
    public function __construct(
        private QuestionDistribution $distribution,
        private MockExamValidator $validator,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated exam settings
     */
    public function create(User $author, array $data): MockExam
    {
        return DB::transaction(function () use ($author, $data): MockExam {
            $exam = new MockExam($this->settings($data));
            $exam->slug = $this->slug($exam);
            $exam->forceFill(['status' => ContentStatus::Draft, 'created_by' => $author->id])->save();

            return $exam;
        });
    }

    /**
     * @param  array<string, mixed>  $data  validated exam settings
     */
    public function update(MockExam $exam, array $data, int $revision): MockExam
    {
        return DB::transaction(function () use ($exam, $data, $revision): MockExam {
            $exam = $this->lockDraft($exam, $revision);
            $exam->fill($this->settings($data));

            if ($exam->isDirty('exam_level_id')) {
                // Its questions were chosen for the old level.
                if ($exam->examQuestions()->exists()) {
                    throw ValidationException::withMessages(['exam_level_id' => 'Remove the questions before changing the level.']);
                }

                $exam->slug = $this->slug($exam);
            }

            $deductionChanged = $exam->isDirty(['negative_marking_enabled', 'negative_marking_percent']);
            $this->bump($exam);

            if ($deductionChanged) {
                foreach ($exam->examQuestions()->get() as $entry) {
                    $entry->update(['negative_marks' => $this->deduction($exam, (float) $entry->marks)]);
                }
            }

            return $exam;
        });
    }

    /**
     * Questions this exam may take: published, not archived, and whose live version is set for
     * the exam's level.
     *
     * @return Builder<Question>
     */
    public function eligibleQuestions(MockExam $exam): Builder
    {
        return Question::query()->available()
            ->whereHas('publishedVersion.levels', fn (Builder $levels) => $levels->whereKey($exam->exam_level_id))
            ->whereDoesntHave('examEntries', fn (Builder $entries) => $entries->where('mock_exam_id', $exam->id));
    }

    /**
     * Adds the live version of each question at the end, with the question's own marks.
     *
     * @param  list<int>  $questionIds  in the order they should appear
     */
    public function addQuestions(MockExam $exam, array $questionIds, int $revision): int
    {
        return DB::transaction(function () use ($exam, $questionIds, $revision): int {
            $exam = $this->lockDraft($exam, $revision);
            $questions = $this->eligibleQuestions($exam)->with('publishedVersion')->findMany($questionIds)->keyBy('id');

            if ($questions->count() !== count($questionIds)) {
                throw ValidationException::withMessages(['question_ids' => 'Some of those questions cannot be added. Reload the list and choose again.']);
            }

            $order = (int) $exam->examQuestions()->max('display_order');

            foreach ($questionIds as $id) {
                $version = $questions[$id]->publishedVersion;

                $exam->examQuestions()->create([
                    'question_id' => $id,
                    'question_version_id' => $version->id,
                    'display_order' => ++$order,
                    'marks' => $version->marks,
                    'negative_marks' => $this->deduction($exam, (float) $version->marks),
                ]);
            }

            $this->bump($exam);

            return count($questionIds);
        });
    }

    /**
     * Adds random eligible questions according to the rules, grouped in rule order. If any
     * rule cannot be met in full, nothing is added and each shortfall is reported.
     *
     * @param  list<array<string, mixed>>  $rules  see QuestionDistribution
     */
    public function addRandomQuestions(MockExam $exam, array $rules, int $revision): int
    {
        return DB::transaction(function () use ($exam, $rules, $revision): int {
            $exam = $this->lockDraft($exam, $revision);
            ['picks' => $picks, 'available' => $available] = $this->distribution->pick($this->eligibleQuestions($exam), $rules);
            $shortfalls = [];

            foreach ($rules as $index => $rule) {
                $filled = count($picks[$index]);

                if ($filled === (int) $rule['count']) {
                    continue;
                }

                $message = 'Rule '.($index + 1)." asks for {$rule['count']} but only {$filled} can be filled";
                $message .= $available[$index] > $filled
                    ? " ({$available[$index]} match, the others are needed by other rules)."
                    : '.';
                $shortfalls["rules.{$index}"] = $message;
            }

            if ($shortfalls !== []) {
                throw ValidationException::withMessages($shortfalls);
            }

            return $this->addQuestions($exam, array_merge(...$picks), $revision);
        });
    }

    public function removeQuestion(MockExam $exam, int $entryId, int $revision): void
    {
        DB::transaction(function () use ($exam, $entryId, $revision): void {
            $exam = $this->lockDraft($exam, $revision);
            $this->entry($exam, $entryId)->delete();
            $this->renumber($this->orderedEntries($exam));
            $this->bump($exam);
        });
    }

    /**
     * Swaps an entry with its neighbour. Moving past either end changes nothing.
     */
    public function moveQuestion(MockExam $exam, int $entryId, string $direction, int $revision): void
    {
        DB::transaction(function () use ($exam, $entryId, $direction, $revision): void {
            $exam = $this->lockDraft($exam, $revision);
            $entries = $this->orderedEntries($exam)->all();
            $from = array_search($this->entry($exam, $entryId)->id, array_column($entries, 'id'), true);
            $to = $from + ($direction === 'up' ? -1 : 1);

            if (! isset($entries[$to])) {
                return;
            }

            [$entries[$from], $entries[$to]] = [$entries[$to], $entries[$from]];
            $this->renumber(collect($entries));
            $this->bump($exam);
        });
    }

    /**
     * Saves typed positions and marks together. An entry given a position that is taken goes
     * in front of the holder when it moves up, and behind it when it moves down.
     *
     * @param  array<int, int>  $positions  by entry id
     * @param  array<int, float|string>  $marks  by entry id
     */
    public function arrangeQuestions(MockExam $exam, array $positions, array $marks, int $revision): void
    {
        DB::transaction(function () use ($exam, $positions, $marks, $revision): void {
            $exam = $this->lockDraft($exam, $revision);
            $entries = $this->orderedEntries($exam);

            if (array_diff(array_keys($positions + $marks), $entries->modelKeys()) !== []) {
                throw ValidationException::withMessages(['marks' => 'Those questions are not all in this exam.']);
            }

            $sorted = $entries->values()->map(function (MockExamQuestion $entry, int $index) use ($positions, $marks, $exam): array {
                if (isset($marks[$entry->id])) {
                    $entry->marks = $marks[$entry->id];
                    $entry->negative_marks = $this->deduction($exam, (float) $entry->marks);
                }

                $current = $index + 1;
                $wanted = (int) ($positions[$entry->id] ?? $current);

                return ['entry' => $entry, 'key' => [$wanted + 0.5 * ($wanted <=> $current), $current]];
            })->sortBy('key')->pluck('entry');

            $this->renumber($sorted);
            $this->bump($exam);
        });
    }

    /**
     * Moves an entry to the question's live version. Never happens on its own.
     */
    public function updateQuestionVersion(MockExam $exam, int $entryId, int $revision): void
    {
        DB::transaction(function () use ($exam, $entryId, $revision): void {
            $exam = $this->lockDraft($exam, $revision);
            $entry = $this->entry($exam, $entryId);
            $question = $entry->question()->withTrashed()->with('publishedVersion.levels')->firstOrFail();
            $live = $question->publishedVersion;

            $refusal = match (true) {
                $question->archived_at !== null || $question->trashed() => 'The question is archived.',
                $live === null || $live->id === $entry->question_version_id => 'There is no newer version.',
                ! $live->levels->contains('id', $exam->exam_level_id) => 'The newer version is not set for this exam\'s level.',
                default => null,
            };

            if ($refusal !== null) {
                throw ValidationException::withMessages(['version' => $refusal]);
            }

            $entry->update(['question_version_id' => $live->id]);
            $this->bump($exam);
        });
    }

    /**
     * A new draft with the same settings and the same pinned versions, leaving the original
     * alone. Questions archived since they were added cannot be copied.
     *
     * @return array{exam: MockExam, skipped: int}
     */
    public function duplicate(MockExam $source, User $author): array
    {
        return DB::transaction(function () use ($source, $author): array {
            // Locked so the copy is not taken halfway through an edit.
            $source = MockExam::whereKey($source->id)->lockForUpdate()->firstOrFail();

            $settings = $source->only((new MockExam)->getFillable());
            $settings['title'] = Str::limit($source->title, 248, '').' (copy)';
            $copy = $this->create($author, Arr::except($settings, 'slug'));

            $entries = $source->examQuestions()
                ->with(['question' => fn ($question) => $question->withTrashed()])
                ->orderBy('display_order')->orderBy('id')->get();
            $usable = $entries->reject(fn (MockExamQuestion $entry): bool => $entry->question->archived_at !== null || $entry->question->trashed())->values();

            foreach ($usable as $index => $entry) {
                $copy->examQuestions()->create(
                    ['display_order' => $index + 1] + $entry->only(['question_id', 'question_version_id', 'marks', 'negative_marks']),
                );
            }

            return ['exam' => $copy, 'skipped' => $entries->count() - $usable->count()];
        });
    }

    /**
     * Makes a draft available to students. A draft that was attempted before it was archived
     * can be published again, unchanged.
     */
    public function publish(MockExam $exam, User $publisher, int $revision): void
    {
        DB::transaction(function () use ($exam, $publisher, $revision): void {
            $exam = $this->lock($exam, $revision);

            if ($exam->status !== ContentStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Only a draft can be published.']);
            }

            if ($problems = $this->validator->problems($exam)) {
                throw ValidationException::withMessages(['publish' => $problems]);
            }

            $exam->forceFill(['status' => ContentStatus::Published, 'published_at' => now(), 'published_by' => $publisher->id]);
            $this->bump($exam);
        });
    }

    /**
     * Back to draft, only while nobody has attempted it.
     */
    public function unpublish(MockExam $exam, int $revision): void
    {
        DB::transaction(function () use ($exam, $revision): void {
            $exam = $this->lock($exam, $revision);

            if ($exam->status !== ContentStatus::Published) {
                throw ValidationException::withMessages(['status' => 'The mock exam is not published.']);
            }

            if ($exam->attempts()->exists()) {
                throw ValidationException::withMessages(['status' => 'Students have attempted this exam, so it cannot be unpublished. Archive it instead.']);
            }

            $exam->forceFill(['status' => ContentStatus::Draft, 'published_at' => null, 'published_by' => null]);
            $this->bump($exam);
        });
    }

    /**
     * Takes an exam out of use. Attempts and the questions it holds are kept.
     */
    public function archive(MockExam $exam, int $revision): void
    {
        DB::transaction(function () use ($exam, $revision): void {
            $exam = $this->lock($exam, $revision);

            if ($exam->status === ContentStatus::Archived) {
                throw ValidationException::withMessages(['status' => 'The mock exam is already archived.']);
            }

            $exam->forceFill(['status' => ContentStatus::Archived]);
            $this->bump($exam);
        });
    }

    /**
     * An archived exam comes back as a draft, so it is checked again before students see it.
     */
    public function restore(MockExam $exam, int $revision): void
    {
        DB::transaction(function () use ($exam, $revision): void {
            $exam = $this->lock($exam, $revision);

            if ($exam->status !== ContentStatus::Archived) {
                throw ValidationException::withMessages(['status' => 'The mock exam is not archived.']);
            }

            $exam->forceFill(['status' => ContentStatus::Draft]);
            $this->bump($exam);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function settings(array $data): array
    {
        if (! ($data['negative_marking_enabled'] ?? false)) {
            $data['negative_marking_percent'] = null;
        }

        return $data;
    }

    private function lockDraft(MockExam $exam, int $revision): MockExam
    {
        $exam = $this->lock($exam, $revision);

        if ($exam->status !== ContentStatus::Draft) {
            throw ValidationException::withMessages(['status' => 'Only a draft can be edited.']);
        }

        if ($exam->attempts()->exists()) {
            throw ValidationException::withMessages(['status' => 'Students have attempted this exam, so its settings and questions are locked.']);
        }

        return $exam;
    }

    private function entry(MockExam $exam, int $entryId): MockExamQuestion
    {
        return $exam->examQuestions()->findOrFail($entryId);
    }

    /**
     * @return Collection<int, MockExamQuestion>
     */
    private function orderedEntries(MockExam $exam): Collection
    {
        return $exam->examQuestions()->orderBy('display_order')->orderBy('id')->get();
    }

    /**
     * @param  SupportCollection<int, MockExamQuestion>  $entries  in their new order
     */
    private function renumber(SupportCollection $entries): void
    {
        foreach ($entries->values() as $index => $entry) {
            $entry->display_order = $index + 1;
            $entry->save();
        }
    }

    private function deduction(MockExam $exam, float $marks): float
    {
        return $exam->negative_marking_enabled ? round($marks * (float) $exam->negative_marking_percent / 100, 2) : 0;
    }

    private function lock(MockExam $exam, int $revision): MockExam
    {
        $exam = MockExam::whereKey($exam->id)->lockForUpdate()->firstOrFail();

        if ($revision !== $exam->revision) {
            throw new StaleMockExamException;
        }

        return $exam;
    }

    private function bump(MockExam $exam): void
    {
        $exam->revision++;
        $exam->save();
    }

    /**
     * Unique within the level, counting deleted exams. A title written in Devanagari may
     * transliterate to nothing, hence the fallback.
     */
    private function slug(MockExam $exam): string
    {
        $base = Str::limit(Str::slug($exam->title), 200, '') ?: 'mock-exam';
        $slug = $base;

        for ($suffix = 2; MockExam::withTrashed()->where('exam_level_id', $exam->exam_level_id)
            ->where('slug', $slug)->whereKeyNot($exam->getKey() ?? 0)->exists(); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
