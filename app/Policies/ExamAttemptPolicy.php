<?php

namespace App\Policies;

use App\Enums\AttemptStatus;
use App\Models\ExamAttempt;
use App\Models\User;

class ExamAttemptPolicy
{
    public function view(User $user, ExamAttempt $attempt): bool
    {
        return $attempt->user_id === $user->id || $user->can('analytics.view');
    }

    public function submit(User $user, ExamAttempt $attempt): bool
    {
        return $attempt->user_id === $user->id
            && $attempt->status === AttemptStatus::InProgress
            && $user->can('exams.attempt');
    }
}
