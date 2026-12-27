<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\Concerns\DevelopmentOnly;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * One account per staff role and a few students, all fictional and on the reserved
 * example.com domain. An account that already exists is never changed or given a role.
 */
class DevelopmentUserSeeder extends Seeder
{
    use DevelopmentOnly;

    /** @var list<array{string, string, RoleName, string, bool}> name, email, role, created, verified */
    public const ACCOUNTS = [
        ['Demo Super Admin', 'superadmin@example.com', RoleName::SuperAdmin, '2026-08-01', true],
        ['Demo Admin', 'admin@example.com', RoleName::Admin, '2026-08-01', true],
        ['Demo Content Manager', 'content@example.com', RoleName::ContentManager, '2026-08-03', true],
        ['Demo Question Manager', 'questions@example.com', RoleName::QuestionManager, '2026-08-03', true],
        ['Demo Reviewer', 'reviewer@example.com', RoleName::Reviewer, '2026-08-04', true],
        ['सीता अधिकारी', 'sita.student@example.com', RoleName::Student, '2026-08-20', true],
        ['रमेश थापा', 'ramesh.student@example.com', RoleName::Student, '2026-09-02', true],
        ['अनिता श्रेष्ठ', 'anita.student@example.com', RoleName::Student, '2026-09-15', true],
        ['विकास चौधरी', 'bikash.student@example.com', RoleName::Student, '2026-10-01', true],
        ['प्रमिला राई', 'pramila.student@example.com', RoleName::Student, '2026-10-22', true],
        ['दीपक यादव', 'deepak.student@example.com', RoleName::Student, '2026-11-05', true],
        ['सुनिता गुरुङ', 'sunita.student@example.com', RoleName::Student, '2026-11-28', true],
        ['निरोज तामाङ', 'niroj.student@example.com', RoleName::Student, '2026-12-18', false],
    ];

    public function run(): void
    {
        $this->assertDevelopment();

        $password = (string) config('sikaira.demo_password');

        if (strlen($password) < 12) {
            throw new RuntimeException('DEV_SEED_PASSWORD must be at least 12 characters.');
        }

        foreach (self::ACCOUNTS as [$name, $email, $role, $created, $verified]) {
            if (User::where('email', $email)->exists()) {
                continue;
            }

            DB::transaction(function () use ($name, $email, $role, $created, $verified, $password): void {
                $at = Carbon::parse($created.' 10:00:00');
                $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
                $user->forceFill(['created_at' => $at, 'updated_at' => $at, 'email_verified_at' => $verified ? $at : null])->save();
                $user->assignRole($role->value);
            });
        }
    }
}
