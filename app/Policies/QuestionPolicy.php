<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class QuestionPolicy extends PermissionPolicy
{
    protected string $module = 'questions';

    /**
     * "edit" covers any question; "edit_own" only those the user created.
     */
    public function update(User $user, Model $model): bool
    {
        return $user->can('questions.edit')
            || ($user->can('questions.edit_own') && (int) $model->getAttribute('created_by') === $user->id);
    }

    public function submit(User $user, Question $model): bool
    {
        return $user->can('questions.submit') && $this->update($user, $model);
    }

    public function review(User $user, Question $model): bool
    {
        return $user->can('questions.review');
    }

    public function publish(User $user, Question $model): bool
    {
        return $user->can('questions.publish');
    }
}
