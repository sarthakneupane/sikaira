<?php

namespace App\Services\Examination;

use App\Enums\AttemptStatus;
use App\Enums\ContentStatus;
use App\Models\ExamAttempt;
use App\Models\ExamLevel;
use App\Models\MockExam;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only writer of attempts and scores. Nothing score-related is ever read from the browser.
 */
class AttemptService
{
    private const SUBMIT_GRACE_SECONDS = 30;

    /**
     * Starts an attempt, or returns the one already open for this user and exam.
     */
    public function start(User $user, MockExam $mockExam): ExamAttempt
    {
        return DB::transaction(function () use ($user, $mockExam): ExamAttempt {
            // Read again under a lock, so the exam cannot be unpublished or edited while its
            // questions are being copied into the attempt.
            $mockExam = MockExam::whereKey($mockExam->id)->lockForUpdate()->first();

            if ($mockExam?->status !== ContentStatus::Published || ! ExamLevel::visible()->whereKey($mockExam->exam_level_id)->exists()) {
                throw ValidationException::withMessages(['mock_exam' => 'This mock exam is not available.']);
            }

            // Lock the user row so two simultaneous starts cannot both insert.
            User::whereKey($user->id)->lockForUpdate()->first();

            $open = ExamAttempt::whereBelongsTo($user)->whereBelongsTo($mockExam)
                ->where('status', AttemptStatus::InProgress)->first();

            if ($open) {
                return $open;
            }

            $examQuestions = $mockExam->examQuestions()->with('version')->orderBy('display_order')->orderBy('id')->get();

            if ($examQuestions->isEmpty()) {
                throw ValidationException::withMessages(['mock_exam' => 'This mock exam has no questions yet.']);
            }

            // Each entry names its version, so publishing or archiving a question changes nothing here.
            $unavailable = $examQuestions->contains(fn ($link): bool => $link->version->status !== ContentStatus::Published);

            if ($unavailable) {
                throw ValidationException::withMessages(['mock_exam' => 'This mock exam contains a question that is not published.']);
            }

            $attempt = new ExamAttempt;
            $attempt->forceFill([
                'user_id' => $user->id,
                'mock_exam_id' => $mockExam->id,
                'started_at' => now(),
                'status' => AttemptStatus::InProgress,
                'duration_minutes' => $mockExam->duration_minutes,
                'pass_marks' => $mockExam->pass_marks,
                'total_questions' => $examQuestions->count(),
                'unanswered_questions' => $examQuestions->count(),
            ])->save();

            foreach ($examQuestions->values() as $index => $examQuestion) {
                $attempt->answers()->make()->forceFill([
                    'question_id' => $examQuestion->question_id,
                    'question_version_id' => $examQuestion->question_version_id,
                    'display_order' => $index + 1,
                    'marks' => $examQuestion->marks,
                    'negative_marks' => $mockExam->negative_marking_enabled ? $examQuestion->negative_marks : 0,
                ])->save();
            }

            return $attempt;
        });
    }

    /**
     * Scores and closes an attempt. Selections arriving after the time limit are ignored.
     *
     * @param  array<int, int|null>  $selections  question id => selected option id
     */
    public function submit(ExamAttempt $attempt, array $selections): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $selections): ExamAttempt {
            $attempt = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($attempt->status !== AttemptStatus::InProgress) {
                throw ValidationException::withMessages(['attempt' => 'This attempt has already been submitted.']);
            }

            $deadline = $attempt->started_at->copy()->addMinutes($attempt->duration_minutes)->addSeconds(self::SUBMIT_GRACE_SECONDS);

            if (now()->greaterThan($deadline)) {
                $selections = [];
            }

            $answers = $attempt->answers()
                ->with('version.options')
                ->get();

            if (array_diff(array_keys($selections), $answers->pluck('question_id')->all()) !== []) {
                throw ValidationException::withMessages(['answers' => 'An answer refers to a question outside this exam.']);
            }

            $correct = $incorrect = 0;
            $total = 0.0;

            foreach ($answers as $answer) {
                $optionId = $selections[$answer->question_id] ?? $answer->selected_option_id;

                if ($optionId === null) {
                    $answer->forceFill(['is_correct' => null, 'obtained_marks' => 0])->save();

                    continue;
                }

                $option = $answer->version->options->firstWhere('id', (int) $optionId);

                if (! $option) {
                    throw ValidationException::withMessages(['answers' => 'The selected option does not belong to the question.']);
                }

                $marks = $option->is_correct ? (float) $answer->marks : -(float) $answer->negative_marks;
                $option->is_correct ? $correct++ : $incorrect++;
                $total += $marks;

                $answer->forceFill([
                    'selected_option_id' => $option->id,
                    'is_correct' => $option->is_correct,
                    'obtained_marks' => $marks,
                    'answered_at' => $answer->answered_at ?? now(),
                ])->save();
            }

            $attempt->forceFill([
                'status' => AttemptStatus::Submitted,
                'submitted_at' => now(),
                'attempted_questions' => $correct + $incorrect,
                'correct_answers' => $correct,
                'incorrect_answers' => $incorrect,
                'unanswered_questions' => $answers->count() - $correct - $incorrect,
                'obtained_marks' => round($total, 2),
            ])->save();

            return $attempt;
        });
    }
}
