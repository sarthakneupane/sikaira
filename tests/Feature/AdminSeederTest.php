<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'a-long-password';

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    private function configure(?string $email = 'Root@Example.com', ?string $password = self::PASSWORD): void
    {
        config(['sikaira.admin' => ['name' => 'Root', 'email' => $email, 'password' => $password]]);
    }

    public function test_it_creates_one_verified_super_admin_with_a_hashed_password(): void
    {
        $this->configure();

        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $admin = User::sole();
        $this->assertSame('root@example.com', $admin->email);
        $this->assertNotSame(self::PASSWORD, $admin->password);
        $this->assertTrue(Hash::check(self::PASSWORD, $admin->password));
        $this->assertTrue($admin->hasRole(RoleName::SuperAdmin->value));
        $this->assertTrue($admin->hasVerifiedEmail());
    }

    public function test_missing_credentials_fail_and_name_only_the_variables(): void
    {
        $this->configure(email: null);

        try {
            $this->seed(AdminSeeder::class);
            $this->fail('Seeding succeeded without credentials.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('ADMIN_EMAIL', $exception->getMessage());
            $this->assertStringNotContainsString(self::PASSWORD, $exception->getMessage());
        }
    }

    public function test_missing_credentials_are_fine_once_a_super_admin_exists(): void
    {
        User::factory()->create()->assignRole(RoleName::SuperAdmin->value);
        $this->configure(email: null, password: null);

        $this->seed(AdminSeeder::class);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_it_never_promotes_an_existing_account(): void
    {
        $student = User::factory()->create()->assignRole(RoleName::Student->value);
        $this->configure(email: $student->email);

        $this->expectException(RuntimeException::class);

        try {
            $this->seed(AdminSeeder::class);
        } finally {
            $this->assertSame(['student'], $student->fresh()->getRoleNames()->all());
        }
    }
}
