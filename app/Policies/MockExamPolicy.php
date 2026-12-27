<?php

namespace App\Policies;

use App\Models\MockExam;
use App\Models\User;

class MockExamPolicy extends PermissionPolicy
{
    protected string $module = 'mock_exams';

    public function publish(User $user, MockExam $model): bool
    {
        return $user->can('mock_exams.publish');
    }
}
