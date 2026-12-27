<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_registration_creates_a_student_and_ignores_submitted_roles(): void
    {
        $response = $this->post('/register', [
            'name' => 'Asha',
            'email' => 'asha@example.com',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
            'role' => 'super_admin',
            'roles' => ['super_admin'],
        ]);

        $response->assertRedirect(route('student.dashboard'));
        $user = User::firstWhere('email', 'asha@example.com');
        $this->assertSame(['student'], $user->getRoleNames()->all());
        $this->assertNotNull($user->studentProfile);
        $this->assertAuthenticatedAs($user);
    }

    public function test_student_logs_in_to_the_student_dashboard(): void
    {
        $student = User::factory()->create()->assignRole(RoleName::Student->value);

        $this->post('/login', ['email' => $student->email, 'password' => 'password'])
            ->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($student);
    }

    public function test_admin_logs_in_to_the_admin_dashboard(): void
    {
        $admin = User::factory()->create()->assignRole(RoleName::Admin->value);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_wrong_password_is_rejected_and_throttled(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/student')->assertRedirect(route('login'));
    }

    public function test_logged_in_user_is_redirected_away_from_login(): void
    {
        $admin = User::factory()->create()->assignRole(RoleName::Admin->value);

        $this->actingAs($admin)->get('/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_guest_pages_render_and_logout_works(): void
    {
        foreach (['/login', '/register', '/forgot-password', '/reset-password/token'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
