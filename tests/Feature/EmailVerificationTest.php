<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function unverified(RoleName $role = RoleName::Student): User
    {
        return User::factory()->unverified()->create()->assignRole($role->value);
    }

    private function link(User $user, ?string $email = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id, 'hash' => sha1($email ?? $user->email),
        ]);
    }

    public function test_registration_sends_a_link_and_creates_an_unverified_student(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Asha', 'email' => 'asha@example.com',
            'password' => 'a-long-password', 'password_confirmation' => 'a-long-password',
        ]);

        $user = User::sole();
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertSame(['student'], $user->getRoleNames()->all());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_unverified_users_are_held_at_the_notice_page(): void
    {
        $this->actingAs($this->unverified())->get('/student')->assertRedirect(route('verification.notice'));
        $this->actingAs($this->unverified())->get('/student/profile')->assertRedirect(route('verification.notice'));
        $this->actingAs($this->unverified(RoleName::Admin))->get('/admin')->assertRedirect(route('verification.notice'));
        $this->actingAs($this->unverified())->get('/verify-email')->assertOk();
    }

    public function test_a_signed_link_verifies_the_user(): void
    {
        $user = $this->unverified();

        $this->actingAs($user)->get($this->link($user))->assertRedirect(route('student.dashboard'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_tampered_or_foreign_links_are_rejected(): void
    {
        $user = $this->unverified();

        $this->actingAs($user)->get(route('verification.verify', [$user->id, sha1($user->email)]))->assertForbidden();
        $this->actingAs($user)->get($this->link($user, 'other@example.com'))->assertForbidden();
        $this->actingAs($this->unverified())->get($this->link($user))->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_the_link_can_be_resent_but_not_endlessly(): void
    {
        Notification::fake();
        $user = $this->unverified();

        foreach (range(1, 6) as $attempt) {
            $this->actingAs($user)->post('/email/verification-notification')->assertRedirect();
        }

        $this->actingAs($user)->post('/email/verification-notification')->assertTooManyRequests();
        Notification::assertSentToTimes($user, VerifyEmail::class, 6);
    }
}
