<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Build the API path the SPA calls for a given verification email link.
     */
    private function apiPathFromVerificationEmail(User $user): string
    {
        $link = (new VerifyEmail)->toMail($user)->actionUrl;

        $this->assertStringStartsWith(config('app.frontend_url').'/email/verify/', $link);

        return '/api'.Str::after($link, config('app.frontend_url'));
    }

    public function test_registering_sends_a_verification_email(): void
    {
        Notification::fake();

        $this->postJson('/api/register', [
            'name' => 'Ana Silva',
            'email' => 'ana@example.com',
            'password' => 'uma-senha-bem-longa',
            'password_confirmation' => 'uma-senha-bem-longa',
        ])->assertCreated()->assertJsonPath('data.email_verified_at', null);

        Notification::assertSentTo(User::firstWhere('email', 'ana@example.com'), VerifyEmail::class);
    }

    public function test_email_can_be_verified_with_the_link_from_the_email(): void
    {
        Event::fake([Verified::class]);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user, 'web')
            ->postJson($this->apiPathFromVerificationEmail($user))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
    }

    public function test_tampered_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $path = $this->apiPathFromVerificationEmail($user);

        $this->actingAs($user, 'web')
            ->postJson(str_replace('expires=', 'expires=9', $path))
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_expired_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $path = $this->apiPathFromVerificationEmail($user);

        $this->travel(61)->minutes();

        $this->actingAs($user, 'web')->postJson($path)->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_users_cannot_verify_with_someone_elses_link(): void
    {
        $owner = User::factory()->unverified()->create();
        $intruder = User::factory()->unverified()->create();

        $this->actingAs($intruder, 'web')
            ->postJson($this->apiPathFromVerificationEmail($owner))
            ->assertForbidden();

        $this->assertFalse($owner->fresh()->hasVerifiedEmail());
        $this->assertFalse($intruder->fresh()->hasVerifiedEmail());
    }

    public function test_guests_cannot_verify_emails(): void
    {
        $user = User::factory()->unverified()->create();

        $this->postJson($this->apiPathFromVerificationEmail($user))->assertUnauthorized();
    }

    public function test_verification_email_can_be_resent(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user, 'web')
            ->postJson('/api/email/verification-notification')
            ->assertAccepted();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verified_users_do_not_get_another_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->postJson('/api/email/verification-notification')
            ->assertOk();

        Notification::assertNothingSent();
    }

    public function test_resending_is_rate_limited(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->actingAs($user, 'web')->postJson('/api/email/verification-notification')->assertAccepted();
        }

        $this->actingAs($user, 'web')
            ->postJson('/api/email/verification-notification')
            ->assertTooManyRequests();
    }
}
