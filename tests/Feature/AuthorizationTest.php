<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_PAGES = [
        '/admin', '/admin/examinations', '/admin/exam-levels', '/admin/subjects', '/admin/chapters',
        '/admin/topics', '/admin/learning-materials', '/admin/questions', '/admin/mock-exams',
    ];

    private const STUDENT_PAGES = [
        '/student', '/student/examination', '/student/subjects', '/student/learning-materials', '/student/practice',
        '/student/mock-exams', '/student/results', '/student/bookmarks', '/student/profile',
    ];

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function userWith(RoleName $role): User
    {
        return User::factory()->create()->assignRole($role->value);
    }

    public function test_students_cannot_open_any_admin_page(): void
    {
        $student = $this->userWith(RoleName::Student);

        foreach (self::ADMIN_PAGES as $url) {
            $this->actingAs($student)->get($url)->assertForbidden();
        }

        foreach (self::STUDENT_PAGES as $url) {
            $this->actingAs($student)->get($url)->assertOk();
        }
    }

    public function test_staff_cannot_open_student_pages(): void
    {
        $admin = $this->userWith(RoleName::SuperAdmin);

        foreach (self::STUDENT_PAGES as $url) {
            $this->actingAs($admin)->get($url)->assertForbidden();
        }

        foreach (self::ADMIN_PAGES as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_a_user_without_a_role_is_denied_everywhere(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->get('/student')->assertForbidden();
    }

    /**
     * @return array<string, array{RoleName, string, string}>
     */
    public static function restrictedSections(): array
    {
        return [
            'content manager' => [RoleName::ContentManager, '/admin/learning-materials', '/admin/mock-exams'],
            'question manager' => [RoleName::QuestionManager, '/admin/questions', '/admin/learning-materials'],
            'reviewer' => [RoleName::Reviewer, '/admin/questions', '/admin/mock-exams'],
        ];
    }

    #[DataProvider('restrictedSections')]
    public function test_staff_roles_only_reach_their_own_sections(RoleName $role, string $allowed, string $denied): void
    {
        $user = $this->userWith($role);

        $this->actingAs($user)->get($allowed)->assertOk()->assertDontSee('href="'.url($denied).'"', false);
        $this->actingAs($user)->get($denied)->assertForbidden();
    }

    public function test_only_super_admin_holds_sensitive_permissions(): void
    {
        foreach (['permissions.assign', 'roles.edit', 'users.delete', 'settings.edit'] as $permission) {
            $holders = Role::whereHas('permissions', fn ($query) => $query->where('name', $permission))
                ->pluck('name')->all();

            $this->assertSame([RoleName::SuperAdmin->value], $holders, $permission);
        }
    }

    public function test_publishing_questions_is_separate_from_writing_them(): void
    {
        $this->assertFalse($this->userWith(RoleName::QuestionManager)->can('questions.publish'));
        $this->assertTrue($this->userWith(RoleName::Reviewer)->can('questions.publish'));
    }

    public function test_roles_can_only_be_assigned_to_others_by_a_super_admin(): void
    {
        $superAdmin = $this->userWith(RoleName::SuperAdmin);
        $admin = $this->userWith(RoleName::Admin);
        $student = $this->userWith(RoleName::Student);

        $this->assertTrue($superAdmin->can('assignRoles', $student));
        $this->assertFalse($superAdmin->can('assignRoles', $superAdmin));
        $this->assertFalse($admin->can('assignRoles', $student));
    }

    public function test_profile_update_cannot_change_roles_or_email(): void
    {
        $student = $this->userWith(RoleName::Student);
        $email = $student->email;

        $this->actingAs($student)->put('/student/profile', [
            'name' => 'New Name',
            'phone' => '9800000000',
            'email' => 'other@example.com',
            'roles' => ['super_admin'],
        ])->assertRedirect(route('student.profile.edit'));

        $student->refresh();
        $this->assertSame('New Name', $student->name);
        $this->assertSame($email, $student->email);
        $this->assertSame('9800000000', $student->studentProfile->phone);
        $this->assertSame(['student'], $student->getRoleNames()->all());
    }

    public function test_seeders_are_safe_to_run_twice(): void
    {
        config(['sikaira.admin' => ['name' => 'Root', 'email' => 'root@example.com', 'password' => 'a-long-password']]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('roles', 6);
        $this->assertDatabaseCount('examinations', 1);
        $this->assertDatabaseCount('exam_levels', 3);
        $this->assertDatabaseCount('users', 1);
        $this->assertTrue(User::firstOrFail()->hasRole(RoleName::SuperAdmin->value));
    }
}
