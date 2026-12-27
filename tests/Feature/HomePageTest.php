<?php

namespace Tests\Feature;

use App\Models\Examination;
use App\Models\ExamLevel;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_guest_is_offered_to_log_in_or_register(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('login'))
            ->assertSee(route('register'));
    }

    public function test_only_active_examinations_and_levels_are_listed(): void
    {
        $examination = Examination::factory()->create(['name' => 'Shown examination']);
        ExamLevel::factory()->for($examination)->create(['name' => 'Shown level']);
        ExamLevel::factory()->for($examination)->create(['name' => 'Hidden level', 'status' => 'inactive']);
        Examination::factory()->create(['name' => 'Hidden examination', 'status' => 'inactive']);

        $this->get('/')
            ->assertSeeInOrder(['Shown examination', 'Shown level'])
            ->assertDontSee('Hidden level')
            ->assertDontSee('Hidden examination');
    }

    public function test_a_signed_in_user_is_linked_to_their_dashboard(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $student = User::factory()->create()->assignRole('student');

        $this->actingAs($student)->get('/')
            ->assertSee(route('student.dashboard'))
            ->assertDontSee(route('register'));
    }
}
