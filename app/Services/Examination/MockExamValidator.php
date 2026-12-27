<?php

namespace App\Services\Examination;

use App\Models\Chapter;
use App\Models\ExamLevel;
use App\Models\MockExam;
use App\Models\MockExamQuestion;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Support\Collection;

/**
 * What stands between a mock exam and publication. The preview and publishing ask the same
 * question here, so they cannot disagree.
 */
class MockExamValidator
{
    /**
     * @return list<string> empty when the exam may be published
     */
    public function problems(MockExam $exam): array
    {
        $entries = $exam->examQuestions()
            ->with(['question' => fn ($question) => $question->withTrashed(), 'version.levels'])
            ->orderBy('display_order')->orderBy('id')->get()->values();

        return [...$this->settingProblems($exam, $entries), ...$this->questionProblems($exam, $entries)];
    }

    /**
     * @param  Collection<int, MockExamQuestion>  $entries
     * @return list<string>
     */
    private function settingProblems(MockExam $exam, Collection $entries): array
    {
        $problems = [];
        $total = (float) $exam->total_marks;
        $marks = round((float) $entries->sum('marks'), 2);

        if (! ExamLevel::visible()->whereKey($exam->exam_level_id)->exists()) {
            $problems[] = 'The level or its examination is inactive.';
        }

        if ($exam->duration_minutes < 1) {
            $problems[] = 'Set a duration.';
        }

        if ($total <= 0) {
            $problems[] = 'Set the total marks.';
        }

        if ($exam->pass_marks !== null && (float) $exam->pass_marks > $total) {
            $problems[] = 'The pass marks are higher than the total marks.';
        }

        if ($exam->negative_marking_enabled && $exam->negative_marking_percent === null) {
            $problems[] = 'Set the deduction for wrong answers.';
        }

        if ($exam->question_count === null) {
            $problems[] = 'Set the number of questions.';
        }

        if ($entries->isEmpty()) {
            $problems[] = 'Add questions.';

            return $problems;
        }

        if ($exam->question_count !== null && $entries->count() !== $exam->question_count) {
            $problems[] = "The exam is set for {$exam->question_count} questions but holds {$entries->count()}.";
        }

        if (abs($marks - $total) >= 0.005) {
            $problems[] = "The questions add up to {$marks} marks but the total is {$total}.";
        }

        return $problems;
    }

    /**
     * One line per kind of fault, naming the questions by their position.
     *
     * @param  Collection<int, MockExamQuestion>  $entries
     * @return list<string>
     */
    private function questionProblems(MockExam $exam, Collection $entries): array
    {
        $subjects = Subject::visible()->whereKey($entries->pluck('version.subject_id'))->pluck('id')->flip();
        $chapters = Chapter::visible()->whereKey($entries->pluck('version.chapter_id')->filter())->pluck('id')->flip();
        $topics = Topic::visible()->whereKey($entries->pluck('version.topic_id')->filter())->pluck('id')->flip();

        // A subject can leave a level after an older version of its question was pinned.
        $levelSubjects = ExamLevel::find($exam->exam_level_id)?->subjects()->pluck('subjects.id')->flip() ?? collect();

        $faults = [
            'Archived question' => fn (MockExamQuestion $entry): bool => $entry->question->archived_at !== null || $entry->question->trashed(),
            'Version is not published' => fn (MockExamQuestion $entry): bool => $entry->version->published_at === null,
            'Not set for this level' => fn (MockExamQuestion $entry): bool => ! $entry->version->levels->contains('id', $exam->exam_level_id),
            'Subject is no longer part of this level' => fn (MockExamQuestion $entry): bool => ! $levelSubjects->has($entry->version->subject_id),
            'Filed under an inactive subject, chapter or topic' => fn (MockExamQuestion $entry): bool => ! $subjects->has($entry->version->subject_id)
                || ($entry->version->chapter_id !== null && ! $chapters->has($entry->version->chapter_id))
                || ($entry->version->topic_id !== null && ! $topics->has($entry->version->topic_id)),
            'Marks must be above zero' => fn (MockExamQuestion $entry): bool => (float) $entry->marks <= 0,
            'Negative marks do not match the deduction' => fn (MockExamQuestion $entry): bool => $exam->negative_marking_enabled
                && $exam->negative_marking_percent !== null
                && abs((float) $entry->negative_marks - round((float) $entry->marks * (float) $exam->negative_marking_percent / 100, 2)) >= 0.005,
        ];

        $problems = [];

        foreach ($faults as $label => $has) {
            $numbers = $entries->filter($has)->keys()->map(fn (int $index): int => $index + 1);

            if ($numbers->isNotEmpty()) {
                $problems[] = "{$label}: ".($numbers->count() === 1 ? 'question ' : 'questions ').$numbers->join(', ').'.';
            }
        }

        return $problems;
    }
}
