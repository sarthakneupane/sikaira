<?php

namespace App\Services\Examination;

use App\Enums\ActiveStatus;
use App\Enums\Difficulty;
use App\Models\Chapter;
use App\Models\ExamLevel;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one rule for which questions a student may practise. An inactive parent hides its questions.
 */
class PracticeQuestions
{
    /** Filter name to the version column it narrows. */
    private const COLUMNS = ['subject' => 'subject_id', 'chapter' => 'chapter_id', 'topic' => 'topic_id', 'difficulty' => 'difficulty'];

    /**
     * @return Builder<Question>
     */
    public function query(): Builder
    {
        return Question::available()->whereHas('publishedVersion', function (Builder $version): void {
            $version->whereHas('subject', fn (Builder $subject) => $subject->visible())
                ->whereHas('levels', fn (Builder $level) => $level->visible())
                ->where(fn (Builder $query) => $query->whereNull('chapter_id')
                    ->orWhereHas('chapter', fn (Builder $chapter) => $chapter->where('status', ActiveStatus::Active)))
                ->where(fn (Builder $query) => $query->whereNull('topic_id')
                    ->orWhereHas('topic', fn (Builder $topic) => $topic->where('status', ActiveStatus::Active)));
        });
    }

    /**
     * A question that may be practised now, with its live version. Anything else is not found.
     */
    public function find(int $id): Question
    {
        return $this->query()->with('publishedVersion.options', 'publishedVersion.subject', 'publishedVersion.topic')->findOrFail($id);
    }

    /**
     * @param  array<string, int|string>  $filters  as accepted by filters()
     * @return Builder<Question>
     */
    public function filtered(array $filters): Builder
    {
        return $this->query()->whereHas('publishedVersion', function (Builder $version) use ($filters): void {
            foreach (self::COLUMNS as $filter => $column) {
                if (isset($filters[$filter])) {
                    $version->where($column, $filters[$filter]);
                }
            }

            if (isset($filters['level'])) {
                $version->whereHas('levels', fn (Builder $level) => $level->whereKey($filters['level']));
            }

            if (isset($filters['examination'])) {
                $version->whereHas('levels', fn (Builder $level) => $level->visible()->where('examination_id', $filters['examination']));
            }
        });
    }

    /**
     * Reads filters from a request. Each list depends on the choices before it, and a value that
     * is not in its list is dropped, so a filter can never reach a hidden record.
     *
     * @param  array<string, mixed>  $input
     * @return array{filters: array<string, int|string>, choices: array<string, array<int|string, string>>}
     */
    public function filters(array $input): array
    {
        $filters = [];
        $choices = [];
        $accept = function (string $name, array $options) use ($input, &$filters, &$choices): void {
            $choices[$name] = $options;
            $value = $input[$name] ?? null;

            if (is_scalar($value) && $value !== '' && array_key_exists((string) $value, $options)) {
                $filters[$name] = is_numeric($value) ? (int) $value : (string) $value;
            }
        };

        $levels = ExamLevel::visible()->with('examination')->orderBy('examination_id')->orderBy('display_order')->orderBy('id')->get();
        $accept('examination', $levels->pluck('examination.name', 'examination_id')->all());

        if (isset($filters['examination'])) {
            $levels = $levels->where('examination_id', $filters['examination']);
        }

        $accept('level', $levels->mapWithKeys(fn (ExamLevel $level): array => [
            $level->id => isset($filters['examination']) ? $level->name : "{$level->examination->name} · {$level->name}",
        ])->all());

        $levelIds = isset($filters['level']) ? [$filters['level']] : $levels->pluck('id')->all();
        $accept('subject', Subject::visible()->whereHas('examLevels', fn (Builder $level) => $level->whereKey($levelIds))
            ->orderBy('name')->pluck('name', 'id')->all());

        $accept('chapter', isset($filters['subject'])
            ? Chapter::visible()->where('subject_id', $filters['subject'])->orderBy('display_order')->orderBy('id')->pluck('name', 'id')->all()
            : []);

        $accept('topic', isset($filters['chapter'])
            ? Topic::visible()->where('chapter_id', $filters['chapter'])->orderBy('display_order')->orderBy('id')->pluck('name', 'id')->all()
            : []);

        $accept('difficulty', array_column(array_map(
            fn (Difficulty $difficulty): array => [$difficulty->value, $difficulty->name],
            Difficulty::cases(),
        ), 1, 0));

        return ['filters' => $filters, 'choices' => $choices];
    }
}
