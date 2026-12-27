<?php

namespace App\Services\Examination;

use App\Enums\ContentStatus;
use App\Enums\QuestionAction;
use App\Enums\QuestionType;
use App\Exceptions\StaleQuestionException;
use App\Models\ExamLevel;
use App\Models\Question;
use App\Models\QuestionHistory;
use App\Models\QuestionMedia;
use App\Models\QuestionTag;
use App\Models\QuestionVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The only writer of questions: drafts, review outcomes and archiving. Every action runs in one
 * transaction with its history record, and raises the revision that exposes stale pages.
 */
class QuestionService
{
    private const VERSION_FIELDS = [
        'question_text_ne', 'question_text_en', 'explanation_ne', 'explanation_en',
        'question_image_id', 'difficulty', 'marks', 'negative_marks',
    ];

    /**
     * @param  array<string, mixed>  $data  validated question fields, with "level_ids" and an "options" list
     */
    public function create(User $author, array $data): Question
    {
        return DB::transaction(function () use ($author, $data): Question {
            $question = new Question(['question_type' => $data['question_type']]);
            $question->created_by = $author->id;
            $question->save();

            $version = $this->newVersion($question, $author, 1);
            $this->writeDraft($question, $version, $author, $data);
            $this->syncTags($question, $data);
            $this->record($question, QuestionAction::DraftCreated, $author, $version);

            return $question;
        });
    }

    /**
     * Edits the open draft, or starts a new version when the latest one is published or rejected.
     * Editing a version that is in review sends it back to draft.
     *
     * @param  array<string, mixed>  $data  "revision" is the one the editor loaded
     */
    public function update(Question $question, User $editor, array $data): QuestionVersion
    {
        return DB::transaction(function () use ($question, $editor, $data): QuestionVersion {
            $question = $this->lock($question, $data['revision'] ?? null);
            $this->assertNotArchived($question);

            // The answer format cannot change once students may have seen it.
            if ($question->published_version_id !== null && $data['question_type'] !== $question->question_type->value) {
                throw ValidationException::withMessages(['question_type' => 'The type of a published question cannot change.']);
            }

            $question->question_type = $data['question_type'];

            $open = $question->openVersion;
            $version = $open ?? $this->newVersion($question, $editor, (int) $question->versions()->max('version_number') + 1);

            $this->writeDraft($question, $version, $editor, $data);
            $this->syncTags($question, $data);
            $this->bump($question);
            $this->record($question, $open ? QuestionAction::DraftSaved : QuestionAction::DraftCreated, $editor, $version);

            return $version;
        });
    }

    public function submitForReview(Question $question, ?int $revision = null, ?User $actor = null): QuestionVersion
    {
        return DB::transaction(function () use ($question, $revision, $actor): QuestionVersion {
            $question = $this->lock($question, $revision);
            $this->assertNotArchived($question);
            $version = $this->openVersionIn($question, ContentStatus::Draft, 'There is no draft to submit.');
            $this->assertPublishable($question, $version);
            $version->forceFill(['status' => ContentStatus::Review])->save();
            $this->bump($question);
            $this->record($question, QuestionAction::Submitted, $actor ?? $version->editor, $version);

            return $version;
        });
    }

    /**
     * Approves the version in review and makes it the live one. Mock exams keep theirs.
     */
    public function publish(Question $question, User $reviewer, ?int $revision = null, ?string $comment = null): QuestionVersion
    {
        return DB::transaction(function () use ($question, $reviewer, $revision, $comment): QuestionVersion {
            [$question, $version] = $this->lockForReview($question, $reviewer, $revision);
            $this->assertPublishable($question, $version);

            $version->forceFill([
                'status' => ContentStatus::Published,
                'reviewed_by' => $reviewer->id,
                'published_at' => now(),
            ])->save();

            $question->published_version_id = $version->id;
            $this->bump($question);
            $this->record($question, QuestionAction::Published, $reviewer, $version, $comment);

            return $version;
        });
    }

    /**
     * Returns the version in review to its author as a draft.
     */
    public function sendBack(Question $question, User $reviewer, string $comment, ?int $revision = null): QuestionVersion
    {
        return $this->turnDown($question, $reviewer, $comment, $revision, ContentStatus::Draft, QuestionAction::SentBack);
    }

    /**
     * Closes the version in review for good. A revision of the question starts a new version.
     */
    public function reject(Question $question, User $reviewer, string $comment, ?int $revision = null): QuestionVersion
    {
        return $this->turnDown($question, $reviewer, $comment, $revision, ContentStatus::Rejected, QuestionAction::Rejected);
    }

    /**
     * Takes a question out of use without removing anything. Exams that include it keep working.
     */
    public function archive(Question $question, User $actor, ?int $revision = null): void
    {
        $this->setArchived($question, $actor, $revision, true);
    }

    public function restore(Question $question, User $actor, ?int $revision = null): void
    {
        $this->setArchived($question, $actor, $revision, false);
    }

    private function turnDown(Question $question, User $reviewer, string $comment, ?int $revision, ContentStatus $status, QuestionAction $action): QuestionVersion
    {
        if (trim($comment) === '') {
            throw ValidationException::withMessages(['comment' => 'Say why, so the author knows what to do.']);
        }

        return DB::transaction(function () use ($question, $reviewer, $comment, $revision, $status, $action): QuestionVersion {
            [$question, $version] = $this->lockForReview($question, $reviewer, $revision);

            $version->forceFill([
                'status' => $status,
                'reviewed_by' => $status === ContentStatus::Rejected ? $reviewer->id : null,
            ])->save();

            $this->bump($question);
            $this->record($question, $action, $reviewer, $version, trim($comment));

            return $version;
        });
    }

    private function setArchived(Question $question, User $actor, ?int $revision, bool $archive): void
    {
        DB::transaction(function () use ($question, $actor, $revision, $archive): void {
            $question = $this->lock($question, $revision);

            if (($question->archived_at !== null) === $archive) {
                throw ValidationException::withMessages(['status' => $archive ? 'The question is already archived.' : 'The question is not archived.']);
            }

            $question->archived_at = $archive ? now() : null;
            $this->bump($question);
            $this->record($question, $archive ? QuestionAction::Archived : QuestionAction::Restored, $actor);
        });
    }

    /**
     * @return array{Question, QuestionVersion}
     */
    private function lockForReview(Question $question, User $reviewer, ?int $revision): array
    {
        $question = $this->lock($question, $revision);
        $this->assertNotArchived($question);
        $version = $this->openVersionIn($question, ContentStatus::Review, 'There is no version waiting for review.');

        if (! config('sikaira.questions.allow_self_approval')
            && in_array($reviewer->id, [$question->created_by, $version->created_by, $version->updated_by], true)) {
            throw ValidationException::withMessages(['status' => 'Someone else has to review a question you worked on.']);
        }

        return [$question, $version];
    }

    /**
     * Holds the question row until the transaction ends, so the revision check cannot be raced.
     */
    private function lock(Question $question, int|string|null $revision): Question
    {
        $question = Question::whereKey($question->id)->lockForUpdate()->firstOrFail();

        if ($revision !== null && (int) $revision !== $question->revision) {
            throw new StaleQuestionException($question);
        }

        return $question;
    }

    private function bump(Question $question): void
    {
        $question->revision++;
        $question->save();
    }

    private function record(Question $question, QuestionAction $action, User $actor, ?QuestionVersion $version = null, ?string $comment = null): void
    {
        QuestionHistory::create([
            'question_id' => $question->id,
            'question_version_id' => $version?->id,
            'action' => $action,
            'user_id' => $actor->id,
            'comment' => blank($comment) ? null : $comment,
        ]);
    }

    private function assertNotArchived(Question $question): void
    {
        if ($question->archived_at !== null) {
            throw ValidationException::withMessages(['status' => 'This question is archived. Restore it first.']);
        }
    }

    private function openVersionIn(Question $question, ContentStatus $status, string $message): QuestionVersion
    {
        return $question->versions()->where('status', $status)->first()
            ?? throw ValidationException::withMessages(['status' => $message]);
    }

    private function newVersion(Question $question, User $author, int $number): QuestionVersion
    {
        return $question->versions()->make()->forceFill(['version_number' => $number, 'created_by' => $author->id]);
    }

    /**
     * A draft may be incomplete, but it always has some wording, a subject and a level.
     *
     * @param  array<string, mixed>  $data
     */
    private function writeDraft(Question $question, QuestionVersion $version, User $editor, array $data): void
    {
        if (! $this->isMeaningful($data['question_text_ne'] ?? null) && ! $this->isMeaningful($data['question_text_en'] ?? null)) {
            throw ValidationException::withMessages(['question_text_ne' => 'Write the question in Nepali, English or both.']);
        }

        $levels = array_values(array_unique(array_map(intval(...), $data['level_ids'] ?? [])));
        $this->assertLevelsTeach((int) $data['subject_id'], $levels, 'level_ids');

        $options = array_values(array_filter($data['options'] ?? [], fn (array $option): bool => filled($option['option_text_ne'] ?? null)
            || filled($option['option_text_en'] ?? null) || filled($option['image_id'] ?? null) || ! empty($option['is_correct'])));

        if ($question->question_type === QuestionType::SingleChoice
            && count(array_filter($options, fn (array $option): bool => ! empty($option['is_correct']))) > 1) {
            throw ValidationException::withMessages(['options' => 'Only one option can be correct.']);
        }

        $this->assertMayUseImages($question, $editor, [$data['question_image_id'] ?? null, ...array_column($options, 'image_id')]);

        // Anything left out is cleared, not carried over. A missing chapter is derived from the topic.
        $version->fill(array_merge(
            array_fill_keys([...self::VERSION_FIELDS, 'chapter_id', 'topic_id'], null),
            array_intersect_key($data, array_flip([...self::VERSION_FIELDS, 'subject_id', 'chapter_id', 'topic_id'])),
        ));
        $version->forceFill(['status' => ContentStatus::Draft, 'updated_by' => $editor->id]);
        $version->updated_at = now();
        $version->save();

        $version->levels()->sync($levels);

        // Draft options have never been used in an attempt, so they can simply be replaced.
        $version->options()->get()->each->delete();

        foreach ($options as $index => $option) {
            $version->options()->create([
                'option_text_ne' => $option['option_text_ne'] ?? null,
                'option_text_en' => $option['option_text_en'] ?? null,
                'image_id' => $option['image_id'] ?? null,
                'is_correct' => ! empty($option['is_correct']),
                'display_order' => $index + 1,
            ]);
        }
    }

    private function isMeaningful(?string $text): bool
    {
        return preg_match('/[\p{L}\p{N}]/u', (string) $text) === 1;
    }

    /**
     * @param  list<int>  $levels
     */
    private function assertLevelsTeach(int $subject, array $levels, string $field): void
    {
        $taught = ExamLevel::whereKey($levels)->whereHas('subjects', fn ($query) => $query->whereKey($subject))->count();

        if ($levels === [] || $taught !== count($levels)) {
            throw ValidationException::withMessages([$field => 'Choose at least one level that teaches this subject.']);
        }
    }

    /**
     * An image may be attached by whoever uploaded it, or kept if this question already uses it.
     *
     * @param  list<int|string|null>  $ids
     */
    private function assertMayUseImages(Question $question, User $editor, array $ids): void
    {
        $ids = array_values(array_unique(array_map(intval(...), array_filter($ids))));

        if ($ids === []) {
            return;
        }

        $versions = $question->versions()->with('options')->get();
        $inUse = $versions->pluck('question_image_id')
            ->merge($versions->flatMap->options->pluck('image_id'))->filter()->all();
        $own = QuestionMedia::whereKey($ids)->where('uploaded_by', $editor->id)->pluck('id')->all();

        if (array_diff($ids, $inUse, $own) !== []) {
            throw ValidationException::withMessages(['options' => 'One of the images cannot be used. Upload it again.']);
        }
    }

    /**
     * Tags belong to the question, not a version, so they apply at once.
     *
     * @param  array<string, mixed>  $data  tags are left alone when the key is absent
     */
    private function syncTags(Question $question, array $data): void
    {
        if (! array_key_exists('tags', $data)) {
            return;
        }

        $ids = [];

        foreach ($data['tags'] ?? [] as $name) {
            $name = Str::squish((string) $name);
            // Str::slug() drops Devanagari, so keep letters, marks and digits of any script.
            $slug = trim(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', mb_strtolower($name)), '-');

            if ($slug !== '') {
                $ids[] = QuestionTag::firstOrCreate(['slug' => $slug], ['name' => $name])->id;
            }
        }

        $question->tags()->sync($ids);
    }

    private function assertPublishable(Question $question, QuestionVersion $version): void
    {
        $this->assertLevelsTeach($version->subject_id, $version->levels()->pluck('exam_levels.id')->all(), 'level_ids');

        $options = $version->options()->get();

        $error = match (true) {
            ! $this->isMeaningful($version->question_text_ne) && ! $this->isMeaningful($version->question_text_en) => 'The question text is empty.',
            (float) $version->marks <= 0 => 'Marks must be greater than zero.',
            $options->count() < 2 => 'At least two options are required.',
            $options->contains(fn ($option): bool => blank($option->option_text_ne) && blank($option->option_text_en) && $option->image_id === null) => 'Options cannot be blank.',
            $question->question_type === QuestionType::SingleChoice && $options->where('is_correct', true)->count() !== 1 => 'Exactly one option must be correct.',
            default => null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages(['options' => $error]);
        }
    }
}
