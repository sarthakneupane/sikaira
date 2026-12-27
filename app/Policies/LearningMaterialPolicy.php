<?php

namespace App\Policies;

use App\Models\LearningMaterial;
use App\Models\User;

class LearningMaterialPolicy extends PermissionPolicy
{
    protected string $module = 'materials';

    public function publish(User $user, LearningMaterial $model): bool
    {
        return $user->can('materials.publish');
    }
}
