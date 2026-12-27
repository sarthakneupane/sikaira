<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class UserRoleManagementTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_super_admin_assigns_and_removes_roles_with_a_record(): void
    {
        $superAdmin = $this->userWith(RoleName::SuperAdmin);
        $user = $this->userWith(RoleName::Student);

        $this->actingAs($superAdmin)->post("/admin/users/{$user->id}/roles", ['role' => 'reviewer'])->assertRedirect();
        $this->assertTrue($user->fresh()->hasRole('reviewer'));

        $this->actingAs($superAdmin)->delete("/admin/users/{$user->id}/roles/reviewer")->assertRedirect();
        $this->assertFalse($user->fresh()->hasRole('reviewer'));

        $this->assertDatabaseHas('role_change_logs', ['actor_id' => $superAdmin->id, 'user_id' => $user->id, 'action' => 'assigned']);
        $this->assertDatabaseHas('role_change_logs', ['actor_id' => $superAdmin->id, 'user_id' => $user->id, 'action' => 'removed']);
    }

    public function test_admins_can_view_but_not_change_roles(): void
    {
        $admin = $this->userWith(RoleName::Admin);
        $user = $this->userWith(RoleName::Student);

        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($user->email);
        $this->actingAs($admin)->get('/admin/permissions')->assertOk()->assertSee('permissions.assign');
        $this->actingAs($admin)->get("/admin/users/{$user->id}")->assertOk()->assertDontSee('Assign role');

        $this->actingAs($admin)->post("/admin/users/{$user->id}/roles", ['role' => 'admin'])->assertForbidden();
        $this->actingAs($admin)->delete("/admin/users/{$user->id}/roles/student")->assertForbidden();
        $this->assertSame(['student'], $user->fresh()->getRoleNames()->all());
    }

    public function test_nobody_can_promote_themselves(): void
    {
        foreach ([RoleName::Admin, RoleName::SuperAdmin] as $role) {
            $user = $this->userWith($role);

            $this->actingAs($user)->post("/admin/users/{$user->id}/roles", ['role' => 'content_manager'])->assertForbidden();
            $this->assertFalse($user->fresh()->hasRole('content_manager'));
        }
    }

    public function test_other_staff_and_students_cannot_see_users(): void
    {
        foreach ([RoleName::Reviewer, RoleName::ContentManager, RoleName::Student] as $role) {
            $this->actingAs($this->userWith($role))->get('/admin/users')->assertForbidden();
        }
    }

    public function test_the_last_super_admin_cannot_be_removed(): void
    {
        $last = $this->userWith(RoleName::SuperAdmin);
        // Someone holding the permission directly is the only way to reach this case through the app.
        $delegate = $this->userWith(RoleName::Admin)->givePermissionTo('permissions.assign');

        $this->actingAs($delegate)->delete("/admin/users/{$last->id}/roles/super_admin")->assertSessionHasErrors('role');
        $this->assertTrue($last->fresh()->hasRole('super_admin'));
    }

    public function test_one_of_two_super_admins_can_be_removed(): void
    {
        $first = $this->userWith(RoleName::SuperAdmin);
        $second = $this->userWith(RoleName::SuperAdmin);

        $this->actingAs($first)->delete("/admin/users/{$second->id}/roles/super_admin")->assertSessionHasNoErrors();

        $this->assertFalse($second->fresh()->hasRole('super_admin'));
    }

    public function test_the_last_super_admin_cannot_be_deleted(): void
    {
        $last = $this->userWith(RoleName::SuperAdmin);

        $this->expectException(LogicException::class);

        $last->delete();
    }
}
