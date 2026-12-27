<?php

namespace App\Services\Examination;

use App\Enums\ContentStatus;
use App\Enums\Difficulty;
use App\Enums\QuestionState;
use App\Models\Chapter;
use App\Models\Examination;
use App\Models\ExamLevel;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Read side of the question bank: the three listings, their filters and the filter choices.
 * Writing stays in QuestionService.
 */
class QuestionCatalogue
{
    public const ALL = 'all';

    public const PUBLISHED = 'published';

    public const REVIEWS = 'reviews';

    public const ARCHIVED = 'archived';

    /** Academic filters from the top of the hierarchy down. */
    public const ACADEMIC = ['examination', 'level', 'subject', 'chapter', 'topic'];

    /**
     * The states that can occur on a listing.
     *
     * @return list<QuestionState>
     */
    public function states(string $scope): array
    {
        return match ($scope) {
            self::PUBLISHED => [QuestionState::Published, QuestionState::PublishedWithDraft],
            self::REVIEWS => [QuestionState::InReview, QuestionState::PublishedWithDraft],
            default => QuestionState::cases(),
        };
    }

    /**
     * Drops anything unusable, including a choice that does not belong under the one above it.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function filters(array $input, string $scope): array
    {
        $text = fn (string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        $filters = [];

        if ($text('q') !== '') {
            $filters['q'] = mb_substr($text('q'), 0, 200);
        }

        foreach ([...self::ACADEMIC, 'author'] as $key) {
            $id = (int) $text($key);

            if ($id > 0 && ($key === 'author' || $this->choices($key, $filters)->has($id))) {
                $filters[$key] = $id;
            }
        }

        if ($difficulty = Difficulty::tryFrom($text('difficulty'))) {
            $filters['difficulty'] = $difficulty;
        }

        $state = QuestionState::tryFrom($text('status'));

        if ($state && in_array($state, $this->states($scope), true)) {
            $filters['status'] = $state;
        }

        return $filters;
    }

    /**
     * @param  array<string, mixed>  $filters  from filters()
     * @param  Builder<Question>|null  $within  narrows the listing to these questions
     */
    public function paginate(string $scope, array $filters, int $perPage, ?Builder $within = null): LengthAwarePaginator
    {
        return ($within ?? Question::query())
            ->with(['creator', 'openVersion', 'latestVersion', ...$this->shownRelations($scope)])
            // Archived questions appear only on their own listing.
            ->when($scope === self::ARCHIVED, fn (Builder $query) => $query->whereNotNull('archived_at'), fn (Builder $query) => $query->whereNull('archived_at'))
            ->when($scope === self::PUBLISHED, fn (Builder $query) => $query->whereNotNull('published_version_id'))
            ->when($scope === self::REVIEWS, fn (Builder $query) => $query->whereHas('versions', fn (Builder $versions) => $versions->where('status', ContentStatus::Review)))
            ->when(isset($filters['status']), fn (Builder $query) => $query->inState($filters['status']))
            ->when(array_intersect_key($filters, array_flip(['q', 'difficulty', ...self::ACADEMIC])) !== [], fn (Builder $query) => $this->whereShownVersion($query, $scope, $filters))
            ->when(isset($filters['author']), fn (Builder $query) => $query->where('created_by', $filters['author']))
            ->orderByDesc(Question::query()->getConnection()->table('question_versions')
                ->selectRaw('max(updated_at)')->whereColumn('question_versions.question_id', 'questions.id'))
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Options of one filter, narrowed by the choices above it.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, string>
     */
    public function choices(string $key, array $filters): Collection
    {
        $examination = $filters['examination'] ?? null;
        $level = $filters['level'] ?? null;
        $subject = $filters['subject'] ?? null;
        $chapter = $filters['chapter'] ?? null;

        // Subjects reachable through the chosen level or examination.
        $inScope = fn (Builder $query) => $query
            ->when($level, fn (Builder $query) => $query->whereHas('examLevels', fn (Builder $levels) => $levels->whereKey($level)))
            ->when($examination, fn (Builder $query) => $query->whereHas('examLevels', fn (Builder $levels) => $levels->where('examination_id', $examination)));

        return match ($key) {
            'examination' => Examination::orderBy('display_order')->orderBy('id')->pluck('name', 'id'),
            'level' => ExamLevel::with('examination')
                ->when($examination, fn (Builder $query) => $query->where('examination_id', $examination))
                ->orderBy('examination_id')->orderBy('display_order')->get()
                ->mapWithKeys(fn (ExamLevel $item): array => [$item->id => $examination ? $item->name : "{$item->examination->name} — {$item->name}"]),
            'subject' => Subject::query()->tap($inScope)->orderBy('name')->pluck('name', 'id'),
            'chapter' => Chapter::query()
                ->when($subject, fn (Builder $query) => $query->where('subject_id', $subject))
                ->when(! $subject && ($level || $examination), fn (Builder $query) => $query->whereHas('subject', $inScope))
                ->orderBy('subject_id')->orderBy('display_order')->pluck('name', 'id'),
            'topic' => Topic::query()
                ->when($chapter, fn (Builder $query) => $query->where('chapter_id', $chapter))
                ->when(! $chapter && $subject, fn (Builder $query) => $query->whereRelation('chapter', 'subject_id', $subject))
                ->when(! $chapter && ! $subject && ($level || $examination), fn (Builder $query) => $query->whereHas('chapter.subject', $inScope))
                ->orderBy('chapter_id')->orderBy('display_order')->pluck('name', 'id'),
            'author' => User::whereIn('id', Question::select('created_by'))->orderBy('name')->pluck('name', 'id'),
        };
    }

    /**
     * @return list<string>
     */
    private function shownRelations(string $scope): array
    {
        $version = $scope === self::PUBLISHED ? 'publishedVersion' : 'latestVersion';

        return array_map(fn (string $relation): string => "{$version}.{$relation}", ['subject', 'chapter', 'topic', 'levels.examination']);
    }

    /**
     * Text, difficulty and placement apply to the version a listing shows: the published one on
     * the published listing, otherwise the newest.
     *
     * @param  Builder<Question>  $query
     * @param  array<string, mixed>  $filters
     */
    private function whereShownVersion(Builder $query, string $scope, array $filters): void
    {
        $match = fn (Builder $versions) => $versions
            ->when(isset($filters['q']), function (Builder $versions) use ($filters): void {
                $like = '%'.addcslashes($filters['q'], '%_\\').'%';
                $versions->where(fn (Builder $text) => $text->where('question_text_ne', 'like', $like)->orWhere('question_text_en', 'like', $like));
            })
            ->when(isset($filters['examination']), fn (Builder $versions) => $versions->whereHas('levels', fn (Builder $levels) => $levels->where('examination_id', $filters['examination'])))
            ->when(isset($filters['level']), fn (Builder $versions) => $versions->whereHas('levels', fn (Builder $levels) => $levels->whereKey($filters['level'])))
            ->when(isset($filters['subject']), fn (Builder $versions) => $versions->where('subject_id', $filters['subject']))
            ->when(isset($filters['chapter']), fn (Builder $versions) => $versions->where('chapter_id', $filters['chapter']))
            ->when(isset($filters['topic']), fn (Builder $versions) => $versions->where('topic_id', $filters['topic']))
            ->when(isset($filters['difficulty']), fn (Builder $versions) => $versions->where('difficulty', $filters['difficulty']));

        if ($scope === self::PUBLISHED) {
            $query->whereHas('publishedVersion', $match);

            return;
        }

        $query->whereHas('versions', fn (Builder $versions) => $match($versions)->whereRaw(
            'question_versions.version_number = (select max(newest.version_number) from question_versions as newest where newest.question_id = question_versions.question_id)'
        ));
    }
}
