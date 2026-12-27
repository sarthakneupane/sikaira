<?php

namespace App\Services\Examination;

use App\Models\Question;
use Illuminate\Database\Eloquent\Builder;

/**
 * Picks random questions to satisfy several "so many from here" rules at once. Rules may
 * overlap: no question is used twice, and an earlier rule gives a question up to a later
 * one when it can take another instead.
 */
class QuestionDistribution
{
    private const PLACEMENT = ['subject_id', 'chapter_id', 'topic_id', 'difficulty'];

    /**
     * @param  Builder<Question>  $eligible  the questions that may be picked
     * @param  list<array<string, mixed>>  $rules  each with a count and any of the placement keys
     * @return array{picks: array<int, list<int>>, available: array<int, int>} question ids
     *                                                                         picked and matching, by rule
     */
    public function pick(Builder $eligible, array $rules): array
    {
        $candidates = array_map(fn (array $rule): array => $this->matching($eligible, $rule), $rules);
        $owner = [];

        foreach ($rules as $index => $rule) {
            for ($filled = 0; $filled < $rule['count']; $filled++) {
                $visited = [];

                // Once a rule cannot take one more, it never can.
                if (! $this->claim($index, $candidates, $owner, $visited)) {
                    break;
                }
            }
        }

        $picks = array_fill(0, count($rules), []);

        foreach ($owner as $questionId => $index) {
            $picks[$index][] = $questionId;
        }

        return [
            // Which question ended up where depends on the search, so mix each group again.
            'picks' => array_map(fn (array $ids): array => collect($ids)->shuffle()->all(), $picks),
            'available' => array_map(count(...), $candidates),
        ];
    }

    /**
     * @param  Builder<Question>  $eligible
     * @param  array<string, mixed>  $rule
     * @return list<int> in random order
     */
    private function matching(Builder $eligible, array $rule): array
    {
        $placement = array_filter(array_intersect_key($rule, array_flip(self::PLACEMENT)));

        return (clone $eligible)
            ->when($placement !== [], fn (Builder $query) => $query->whereHas('publishedVersion', function (Builder $version) use ($placement): void {
                foreach ($placement as $column => $value) {
                    $version->where($column, $value);
                }
            }))
            ->pluck('id')->shuffle()->all();
    }

    /**
     * Gives the rule one more question, moving other rules along if that frees one.
     *
     * @param  array<int, list<int>>  $candidates
     * @param  array<int, int>  $owner  rule index by question id
     * @param  array<int, true>  $visited
     */
    private function claim(int $rule, array $candidates, array &$owner, array &$visited): bool
    {
        // A free question first, so rules are only disturbed when they have to be.
        foreach ($candidates[$rule] as $questionId) {
            if (! isset($owner[$questionId]) && ! isset($visited[$questionId])) {
                $owner[$questionId] = $rule;

                return true;
            }
        }

        foreach ($candidates[$rule] as $questionId) {
            if (isset($visited[$questionId]) || $owner[$questionId] === $rule) {
                continue;
            }

            $visited[$questionId] = true;

            if ($this->claim($owner[$questionId], $candidates, $owner, $visited)) {
                $owner[$questionId] = $rule;

                return true;
            }
        }

        return false;
    }
}
