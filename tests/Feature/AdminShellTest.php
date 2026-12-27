<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Examination;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AdminShellTest extends TestCase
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

    private function link(string $route, array $parameters = []): string
    {
        return 'href="'.e(route($route, $parameters)).'"';
    }

    public function test_the_shell_shows_only_permitted_modules_and_items(): void
    {
        $this->actingAs($this->userWith(RoleName::ContentManager))->get('/admin')
            ->assertOk()
            ->assertSee($this->link('admin.academic.index'), false)
            ->assertSee($this->link('admin.questions.index'), false)
            ->assertDontSee($this->link('admin.users.index'), false)
            ->assertDontSee('User Management')
            ->assertDontSee('Platform');
    }

    public function test_the_contextual_sidebar_and_breadcrumbs_follow_the_current_module(): void
    {
        $this->actingAs($this->userWith(RoleName::SuperAdmin))->get('/admin/subjects')
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSeeInOrder(['<aside', 'Academic Management', 'Levels', 'Topics', '</aside>'], false)
            ->assertSeeInOrder(['<aside', $this->link('admin.subjects.index').'  aria-current="page"', '</aside>'], false);
    }

    public function test_new_placeholder_pages_are_protected_by_permission(): void
    {
        $writer = $this->userWith(RoleName::QuestionManager);

        $this->actingAs($writer)->get('/admin/questions/create')->assertOk();
        $this->actingAs($writer)->get('/admin/questions/reviews')->assertForbidden();
        $this->actingAs($writer)->get('/admin/settings')->assertForbidden();
        $this->actingAs($writer)->get('/admin/results')->assertForbidden();
    }

    public function test_the_user_list_can_be_split_into_students_and_administrators(): void
    {
        $admin = $this->userWith(RoleName::Admin);
        $student = $this->userWith(RoleName::Student);

        $this->actingAs($admin)->get('/admin/users?type=students')->assertSee($student->email)->assertDontSee('<td>'.$admin->email, false);
        $this->actingAs($admin)->get('/admin/users?type=administrators')->assertSee('<td>'.$admin->email, false)->assertDontSee($student->email);
    }

    public function test_dashboard_counts_come_from_the_database(): void
    {
        Examination::factory()->count(2)->create();
        Examination::factory()->create(['status' => 'inactive']);

        $response = $this->actingAs($this->userWith(RoleName::Admin))->get('/admin');

        $stats = collect($response->viewData('stats'))->pluck(1, 0);
        $this->assertSame(3, $stats['Examinations']);
        $this->assertSame(2, $stats['Active examinations']);
        $this->assertSame(0, $stats['Pending reviews']);
    }

    public function test_the_component_reference_renders_every_component(): void
    {
        $this->actingAs($this->userWith(RoleName::Admin))->get('/admin/ui')
            ->assertOk()
            ->assertSee('role="tablist"', false)
            ->assertSee('<dialog', false)
            ->assertSee('role="tooltip"', false);
    }

    public function test_pagination_renders_pages_and_the_range(): void
    {
        $paginator = new LengthAwarePaginator(range(1, 10), 45, 10, 2, ['path' => '/items']);

        $html = Blade::render('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator]);

        $this->assertStringContainsString('aria-current="page">2<', $html);
        $this->assertStringContainsString('11–20 of 45', $html);
    }
}
