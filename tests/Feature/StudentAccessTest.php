<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\ExamAttempt;
use App\Models\QuestionMedia;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Every student route, read from the router, so a new one cannot be added without protection.
 */
class StudentAccessTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    private ?ExamAttempt $attempt = null;

    private ?QuestionMedia $media = null;

    public function test_every_student_route_is_behind_the_student_guards(): void
    {
        $open = ['student.dashboard', 'student.profile.edit', 'student.profile.update', 'student.profile.password', 'student.attempts.image'];

        foreach ($this->studentRoutes() as $route) {
            $middleware = $route->gatherMiddleware();

            foreach (['auth', 'auth.session', 'verified', 'role:student'] as $guard) {
                $this->assertContains($guard, $middleware, "{$route->getName()} lacks {$guard}.");
            }

            if (! in_array($route->getName(), $open, true)) {
                $this->assertNotEmpty(preg_grep('/^permission:/', $middleware), "{$route->getName()} lacks a permission.");
            }
        }
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        foreach ($this->studentRoutes() as $route) {
            $this->visit($route)->assertRedirect(route('login'));
        }
    }

    public function test_staff_are_refused_on_every_student_route(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(RoleName::SuperAdmin->value));

        foreach ($this->studentRoutes() as $route) {
            $this->visit($route)->assertForbidden();
        }
    }

    public function test_unverified_students_are_held_on_every_student_route(): void
    {
        $this->actingAs(User::factory()->unverified()->create()->assignRole(RoleName::Student->value));

        foreach ($this->studentRoutes() as $route) {
            $this->visit($route)->assertRedirect(route('verification.notice'));
        }
    }

    /**
     * @return Collection<int, Route>
     */
    private function studentRoutes(): Collection
    {
        $routes = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with((string) $route->getName(), 'student.'))->values();

        $this->assertGreaterThan(20, $routes->count());

        return $routes;
    }

    /**
     * Route models are looked up before the role is checked, so those must exist.
     */
    private function visit(Route $route): TestResponse
    {
        $this->attempt ??= ExamAttempt::factory()->create();
        $this->media ??= QuestionMedia::create(['path' => 'question-media/a.png', 'mime_type' => 'image/png', 'size' => 1, 'width' => 1, 'height' => 1, 'uploaded_by' => $this->attempt->user_id]);

        $ids = ['{attempt}' => $this->attempt->id, '{media}' => $this->media->id];

        return $this->call($route->methods()[0], '/'.preg_replace('/\{[^}]+\}/', '1', strtr($route->uri(), $ids)));
    }
}
