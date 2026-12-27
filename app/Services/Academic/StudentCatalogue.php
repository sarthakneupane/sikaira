<?php

namespace App\Services\Academic;

use App\Enums\ActiveStatus;
use App\Models\Examination;
use App\Models\ExamLevel;
use App\Models\MockExam;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Services\Examination\PracticeQuestions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

/**
 * Everything a student may browse. Anything hidden is simply not found.
 */
class StudentCatalogue
{
    public function __construct(private PracticeQuestions $practice) {}

    /**
     * Examinations with at least one level to study, and those levels.
     *
     * @return Collection<int, Examination>
     */
    public function examinations(): Collection
    {
        return Examination::visible()
            ->whereHas('levels', fn (Builder $level) => $level->where('status', ActiveStatus::Active))
            ->with(['levels' => fn ($level) => $level->visible()])
            ->orderBy('display_order')->orderBy('id')->get();
    }

    /**
     * One examination with its levels, their subjects and each subject's chapter and topic counts.
     */
    public function examination(int $id): Examination
    {
        return Examination::visible()->with(['levels' => fn ($level) => $level->visible()->with([
            'subjects' => fn ($subject) => $this->withCounts($subject->where('subjects.status', ActiveStatus::Active)),
        ])])->findOrFail($id);
    }

    /**
     * The level the student chose, unless it has since been hidden.
     */
    public function chosenLevel(User $user): ?ExamLevel
    {
        return ExamLevel::visible()->with('examination')->find($user->studentProfile?->preferred_exam_level_id);
    }

    /**
     * @return Collection<int, Subject>
     */
    public function subjects(ExamLevel $level): Collection
    {
        return $this->withCounts($level->subjects()->where('subjects.status', ActiveStatus::Active))->get();
    }

    /**
     * A subject with its active chapters and topics, in syllabus order.
     */
    public function subject(int $id): Subject
    {
        return Subject::visible()->with(['chapters' => fn ($chapter) => $chapter
            ->where('status', ActiveStatus::Active)
            ->with(['topics' => fn ($topic) => $topic->where('status', ActiveStatus::Active)]),
        ])->findOrFail($id);
    }

    public function topic(int $id): Topic
    {
        return Topic::visible()->with('chapter.subject')->findOrFail($id);
    }

    /**
     * How many questions can be practised under each topic of a subject.
     *
     * @return BaseCollection<int, int>
     */
    public function questionCounts(int $subjectId): BaseCollection
    {
        return QuestionVersion::query()
            ->whereIn('id', $this->practice->query()->select('published_version_id'))
            ->where('subject_id', $subjectId)
            ->whereNotNull('topic_id')
            ->selectRaw('topic_id, count(*) as total')
            ->groupBy('topic_id')
            ->pluck('total', 'topic_id')
            ->map(fn (mixed $total): int => (int) $total);
    }

    /**
     * Published mock examinations, the chosen level's first.
     *
     * @return Collection<int, MockExam>
     */
    public function mockExams(?int $chosenLevel = null): Collection
    {
        return MockExam::visible()->with('examLevel.examination')
            ->orderByRaw('exam_level_id = ? desc', [$chosenLevel ?? 0])
            ->orderBy('title')->orderBy('id')->get();
    }

    /**
     * Published mock examinations of one examination.
     *
     * @return Collection<int, MockExam>
     */
    public function mockExamsOf(Examination $examination): Collection
    {
        return MockExam::visible()->with('examLevel')
            ->whereHas('examLevel', fn (Builder $level) => $level->where('examination_id', $examination->id))
            ->orderBy('title')->orderBy('id')->get();
    }

    public function mockExam(int $id): MockExam
    {
        return MockExam::visible()->with('examLevel.examination')->findOrFail($id);
    }

    /**
     * Adds the number of active chapters and topics to a subject query.
     */
    private function withCounts(mixed $subjects): mixed
    {
        $active = fn (Builder $query) => $query->where('status', ActiveStatus::Active);

        return $subjects->withCount(['chapters' => $active])->addSelect([
            'topics_count' => Topic::selectRaw('count(*)')
                ->join('chapters', 'chapters.id', '=', 'topics.chapter_id')
                ->whereColumn('chapters.subject_id', 'subjects.id')
                ->where('chapters.status', ActiveStatus::Active)
                ->where('topics.status', ActiveStatus::Active),
        ]);
    }
}
