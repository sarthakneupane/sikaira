<?php

namespace App\Services\Academic;

use App\Models\Chapter;
use App\Models\Examination;
use App\Models\ExamLevel;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Multi-step writes for the academic hierarchy: slugs, ordering, level links and safe deletion.
 */
class AcademicService
{
    /** Column that scopes a record's name, slug and order. */
    private const PARENTS = [ExamLevel::class => 'examination_id', Chapter::class => 'subject_id', Topic::class => 'chapter_id'];

    private const ORDERED = [Examination::class, ExamLevel::class, Chapter::class, Topic::class];

    /** Relations that make a record undeletable, with the words used to say so. */
    private const BLOCKERS = [
        Examination::class => ['levels' => 'level'],
        ExamLevel::class => ['subjects' => 'subject', 'mockExams' => 'mock examination', 'questionVersions' => 'question'],
        Subject::class => ['chapters' => 'chapter', 'questionVersions' => 'question', 'learningMaterials' => 'learning material'],
        Chapter::class => ['topics' => 'topic', 'questionVersions' => 'question', 'learningMaterials' => 'learning material'],
        Topic::class => ['questionVersions' => 'question', 'learningMaterials' => 'learning material', 'progress' => 'student progress record'],
    ];

    /** Content that stores the parent's parent too, so moving the record would make it disagree. */
    private const PINS = [
        ExamLevel::class => ['mockExams'],
        Chapter::class => ['questionVersions', 'learningMaterials'],
        Topic::class => ['questionVersions', 'learningMaterials', 'progress'],
    ];

    /**
     * @param  array<string, mixed>  $data  validated input
     */
    public function save(Model $model, array $data): Model
    {
        return DB::transaction(function () use ($model, $data): Model {
            $levels = $data['levels'] ?? null;
            unset($data['levels']);

            if (($data['display_order'] ?? null) === null) {
                unset($data['display_order']);
            }

            $model->fill($data);
            $parent = self::PARENTS[$model::class] ?? null;
            $moved = $parent !== null && $model->exists && $model->isDirty($parent);

            if (! $model->exists || $moved) {
                $model->slug = $this->slug($model);

                if (in_array($model::class, self::ORDERED, true) && ! array_key_exists('display_order', $data)) {
                    $model->display_order = (int) $this->siblings($model)->max('display_order') + 1;
                }
            }

            $model->save();

            if ($model instanceof Subject && $levels !== null) {
                $this->syncLevels($model, $levels);
            }

            return $model;
        });
    }

    /**
     * Deletes an unused record. Returns why it cannot be deleted, or null once it is gone.
     */
    public function delete(Model $model): ?string
    {
        return DB::transaction(function () use ($model): ?string {
            $found = [];

            foreach (self::BLOCKERS[$model::class] as $relation => $noun) {
                $count = $this->references($model, $relation);

                if ($count > 0) {
                    $found[] = $count.' '.Str::plural($noun, $count);
                }
            }

            if ($found !== []) {
                return 'Cannot delete: it still has '.implode(', ', $found).'. Set it to inactive instead.';
            }

            if ($model instanceof Subject) {
                $model->examLevels()->detach();
            }

            $model->delete();

            return null;
        });
    }

    /**
     * Whether the record's parent may no longer change.
     */
    public function isPinned(Model $model): bool
    {
        foreach (self::PINS[$model::class] ?? [] as $relation) {
            if ($this->references($model, $relation) > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Swaps a record with its neighbour and renumbers its siblings.
     */
    public function move(Model $model, string $direction): void
    {
        DB::transaction(function () use ($model, $direction): void {
            $siblings = $this->siblings($model)->orderBy('display_order')->orderBy('id')->lockForUpdate()->get();
            $ids = $this->swap($siblings->modelKeys(), $model->getKey(), $direction);

            foreach ($siblings as $sibling) {
                $sibling->update(['display_order' => array_search($sibling->getKey(), $ids, true) + 1]);
            }
        });
    }

    /**
     * Subject order belongs to the level it is taught in.
     */
    public function moveSubject(ExamLevel $level, Subject $subject, string $direction): void
    {
        DB::transaction(function () use ($level, $subject, $direction): void {
            $ids = $this->swap($level->subjects()->lockForUpdate()->get()->modelKeys(), $subject->getKey(), $direction);

            foreach ($ids as $position => $id) {
                $level->subjects()->updateExistingPivot($id, ['display_order' => $position + 1]);
            }
        });
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function swap(array $ids, int $id, string $direction): array
    {
        $from = array_search($id, $ids, true);
        $to = $from === false ? false : $from + ($direction === 'up' ? -1 : 1);

        if ($to !== false && isset($ids[$to])) {
            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
        }

        return $ids;
    }

    private function references(Model $model, string $relation): int
    {
        $query = $model->{$relation}();

        // A question with several versions is still one question.
        if ($relation === 'questionVersions') {
            return $query->distinct()->count('question_versions.question_id');
        }

        if (in_array(SoftDeletes::class, class_uses_recursive($query->getRelated()), true)) {
            $query->withTrashed();
        }

        return $query->count();
    }

    /**
     * @return Builder<Model>
     */
    private function siblings(Model $model): Builder
    {
        $parent = self::PARENTS[$model::class] ?? null;

        return $model->newQuery()->when($parent, fn (Builder $query) => $query->where($parent, $model->getAttribute($parent)));
    }

    /**
     * Non-Latin names may transliterate to nothing or collide, hence the fallback and suffix.
     */
    private function slug(Model $model): string
    {
        $base = Str::limit(Str::slug($model->getAttribute('name')), 200, '') ?: Str::lower(class_basename($model));
        $slug = $base;

        for ($suffix = 2; $this->siblings($model)->where('slug', $slug)->whereKeyNot($model->getKey() ?? 0)->exists(); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }

    /**
     * Keeps the position of existing links and appends new ones at the end of their level.
     *
     * @param  list<int|string>  $levels
     */
    private function syncLevels(Subject $subject, array $levels): void
    {
        $current = $subject->examLevels()->pluck('exam_levels.id')->all();
        $levels = array_map(intval(...), $levels);

        $removed = array_diff($current, $levels);

        $inUse = $removed !== [] && QuestionVersion::current()->where('subject_id', $subject->id)
            ->whereHas('levels', fn (Builder $query) => $query->whereKey($removed))->exists();

        if ($inUse) {
            throw ValidationException::withMessages(['levels' => 'Questions of this subject are still filed under a level you removed.']);
        }

        $subject->examLevels()->detach($removed ?: [0]);

        foreach (array_diff($levels, $current) as $id) {
            $last = (int) DB::table('exam_level_subject')->where('exam_level_id', $id)->max('display_order');
            $subject->examLevels()->attach($id, ['display_order' => $last + 1]);
        }
    }
}
