<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * Creates the first super admin. Messages name variables, never their values.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = config('sikaira.admin');

        $missing = array_map(
            fn (string $key): string => 'ADMIN_'.strtoupper($key),
            array_keys(array_filter($admin, fn (?string $value): bool => blank($value))),
        );

        if ($missing !== []) {
            if (User::role(RoleName::SuperAdmin->value)->exists()) {
                return;
            }

            throw new RuntimeException('No super admin exists. Set '.implode(', ', $missing).' in .env, then run this seeder again.');
        }

        Validator::make($admin, [
            'email' => ['email'],
            'password' => ['string', 'min:12'],
        ], [
            'email.email' => 'ADMIN_EMAIL is not a valid email address.',
            'password.min' => 'ADMIN_PASSWORD must be at least 12 characters.',
        ])->validate();

        $email = strtolower($admin['email']);
        $user = User::where('email', $email)->first();

        if ($user) {
            // Never promote an existing account: someone may have registered that address publicly.
            if (! $user->hasRole(RoleName::SuperAdmin->value)) {
                throw new RuntimeException('ADMIN_EMAIL belongs to an account that is not a super admin. Use a different address.');
            }

            return;
        }

        $user = new User(['name' => $admin['name'], 'email' => $email, 'password' => $admin['password']]);
        $user->email_verified_at = now();
        $user->save();
        $user->assignRole(RoleName::SuperAdmin->value);
    }
}
