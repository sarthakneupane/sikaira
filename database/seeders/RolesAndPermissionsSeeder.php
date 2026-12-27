<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * The single source of truth for roles and permissions. Safe to run repeatedly:
 * it restores every role to exactly the permissions listed here.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    private const PERMISSIONS = [
        'dashboard' => ['view'],
        'users' => ['view', 'create', 'edit', 'delete'],
        'roles' => ['view', 'create', 'edit', 'delete'],
        'permissions' => ['view', 'assign'],
        'examinations' => ['view', 'create', 'edit', 'delete'],
        'exam_levels' => ['view', 'create', 'edit', 'delete'],
        'subjects' => ['view', 'create', 'edit', 'delete'],
        'chapters' => ['view', 'create', 'edit', 'delete'],
        'topics' => ['view', 'create', 'edit', 'delete'],
        'materials' => ['view', 'create', 'edit', 'delete', 'publish'],
        'questions' => ['view', 'create', 'edit', 'edit_own', 'delete', 'submit', 'review', 'publish'],
        'mock_exams' => ['view', 'create', 'edit', 'delete', 'publish'],
        'analytics' => ['view', 'export'],
        'settings' => ['view', 'edit'],
        // Student-facing permissions.
        'learning' => ['view'],
        'practice' => ['attempt'],
        'exams' => ['attempt'],
        'results' => ['view'],
        'bookmarks' => ['manage'],
    ];

    /** @var list<string> */
    private const SUPER_ADMIN_ONLY = [
        'users.delete', 'roles.create', 'roles.edit', 'roles.delete', 'permissions.assign', 'settings.edit',
    ];

    /** @var list<string> */
    private const STUDENT = [
        'learning.view', 'practice.attempt', 'exams.attempt', 'results.view', 'bookmarks.manage',
    ];

    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $all = [];

        foreach (self::PERMISSIONS as $module => $actions) {
            foreach ($actions as $action) {
                $all[] = Permission::findOrCreate("{$module}.{$action}", 'web')->name;
            }
        }

        $academic = ['examinations', 'exam_levels', 'subjects', 'chapters', 'topics'];
        $academicView = array_map(fn (string $module): string => "{$module}.view", $academic);

        $matrix = [
            RoleName::SuperAdmin->value => $all,
            RoleName::Admin->value => array_values(array_diff($all, self::SUPER_ADMIN_ONLY, self::STUDENT)),
            RoleName::ContentManager->value => [
                'dashboard.view',
                ...$this->actionsFor([...$academic, 'materials']),
                'questions.view', 'questions.create', 'questions.edit_own', 'questions.submit',
            ],
            RoleName::QuestionManager->value => [
                'dashboard.view', ...$academicView,
                'questions.view', 'questions.create', 'questions.edit', 'questions.delete', 'questions.submit',
            ],
            RoleName::Reviewer->value => [
                'dashboard.view', ...$academicView,
                'questions.view', 'questions.review', 'questions.publish',
            ],
            RoleName::Student->value => self::STUDENT,
        ];

        foreach ($matrix as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }

        $registrar->forgetCachedPermissions();
    }

    /**
     * @param  list<string>  $modules
     * @return list<string>
     */
    private function actionsFor(array $modules): array
    {
        $permissions = [];

        foreach ($modules as $module) {
            foreach (self::PERMISSIONS[$module] as $action) {
                $permissions[] = "{$module}.{$action}";
            }
        }

        return $permissions;
    }
}
