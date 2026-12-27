<?php

namespace App\Services\Examination;

use App\Models\PracticeAnswer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Checks and records practice answers. Practice never creates a mock examination attempt.
 */
class PracticeService
{
    /**
     * @param  Question  $question  from PracticeQuestions::find()
     * @param  int  $versionId  the version the student was shown
     *
     * @throws ValidationException when the question has changed since, or the option is not one of its own
     */
    public function answer(User $user, Question $question, int $versionId, int $optionId): PracticeAnswer
    {
        if ($versionId !== $question->published_version_id) {
            throw ValidationException::withMessages(['option_id' => 'This question has changed. Please read it again.']);
        }

        $option = $question->publishedVersion->options->firstWhere('id', $optionId);

        if (! $option) {
            throw ValidationException::withMessages(['option_id' => 'Choose one of the answers shown.']);
        }

        return $user->practiceAnswers()->create([
            'question_id' => $question->id,
            'question_version_id' => $versionId,
            'selected_option_id' => $option->id,
            'is_correct' => $option->is_correct,
        ]);
    }
}
