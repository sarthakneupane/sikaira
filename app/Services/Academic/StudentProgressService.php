<?php

namespace App\Services\Academic;

use App\Models\PracticeAnswer;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Services\Examination\PracticeQuestions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

/**
 * A student's own record of study: topics they marked, and what practice shows.
 * Nothing is inferred from page views.
 */
class StudentProgressService
{
    public function __construct(private PracticeQuestions $practice) {}

    public function markStudied(User $user, Topic $topic): void
    {
        $user->progress()->updateOrCreate(['topic_id' => $topic->id], ['completion_percentage' => 100, 'completed_at' => now()]);
    }

    /**
     * Removes the row, so an unmarked topic no longer holds back staff from moving or deleting it.
     */
    public function unmarkStudied(User $user, Topic $topic): void
    {
        $user->progress()->where('topic_id', $topic->id)->delete();
    }

    /**
     * @return list<int>
     */
    public function studiedTopicIds(User $user): array
    {
        return $user->progress()->whereNotNull('completed_at')->pluck('topic_id')->all();
    }

    /**
     * Each question counts once, by the latest answer to it.
     *
     * @return array{answered: int, correct: int, today: int, subjects: BaseCollection<int, array{name: string, answered: int, correct: int}>}
     */
    public function practiceSummary(User $user): array
    {
        $rows = PracticeAnswer::query()
            ->whereIn('practice_answers.id', PracticeAnswer::selectRaw('max(id)')->where('user_id', $user->id)->groupBy('question_id'))
            ->join('question_versions', 'question_versions.id', '=', 'practice_answers.question_version_id')
            ->selectRaw('question_versions.subject_id, count(*) as answered, sum(practice_answers.is_correct) as correct')
            ->groupBy('question_versions.subject_id')
            ->toBase()->get()->keyBy('subject_id');

        // Days are the student's days, not the server's.
        $midnight = now(config('sikaira.timezone'))->startOfDay()->utc();

        return [
            'answered' => (int) $rows->sum('answered'),
            'correct' => (int) $rows->sum('correct'),
            'today' => $user->practiceAnswers()->where('created_at', '>=', $midnight)->distinct()->count('question_id'),
            'subjects' => Subject::visible()->whereKey($rows->keys())->orderBy('name')->get()
                ->map(fn (Subject $subject): array => [
                    'name' => $subject->name,
                    'answered' => (int) $rows[$subject->id]->answered,
                    'correct' => (int) $rows[$subject->id]->correct,
                ]),
        ];
    }

    /**
     * The latest answers. A question that may no longer be practised comes without its wording.
     *
     * @return BaseCollection<int, array{answer: PracticeAnswer, available: bool}>
     */
    public function recentAnswers(User $user, int $limit = 10): BaseCollection
    {
        $answers = $user->practiceAnswers()->with('version')->latest('id')->limit($limit)->get();
        $available = $this->practice->query()->whereKey($answers->pluck('question_id'))->pluck('id')->flip();

        return $answers->toBase()->map(fn (PracticeAnswer $answer): array => [
            'answer' => $answer,
            'available' => $available->has($answer->question_id),
        ]);
    }

    /**
     * Studied topics that can still be opened, the latest first.
     *
     * @return Collection<int, Topic>
     */
    public function studiedTopics(User $user): Collection
    {
        return Topic::visible()->with('chapter.subject')
            ->join('student_progress', 'student_progress.topic_id', '=', 'topics.id')
            ->where('student_progress.user_id', $user->id)
            ->whereNotNull('student_progress.completed_at')
            ->orderByDesc('student_progress.completed_at')->orderByDesc('student_progress.id')
            ->select('topics.*')->get();
    }
}
