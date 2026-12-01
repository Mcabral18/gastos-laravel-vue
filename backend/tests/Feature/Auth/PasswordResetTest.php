<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'nova-senha-bem-longa';

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_reset_link_is_sent_to_registered_users(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/forgot-password', ['email' => strtoupper($user->email)])
            ->assertOk()
            ->assertJsonPath('message', __('If an account exists for that email, a password reset link has been sent.'));

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_email_gets_the_same_response_and_nothing_is_sent(): void
    {
        $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])
            ->assertOk()
            ->assertJsonPath('message', __('If an account exists for that email, a password reset link has been sent.'));

        Notification::assertNothingSent();
    }

    public function test_reset_link_points_to_the_frontend(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/forgot-password', ['email' => 'ana@example.com']);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $url = $notification->toMail($user)->actionUrl;

            return $url === config('app.frontend_url').'/reset-password/'.$notification->token.'?email=ana%40example.com';
        });
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertOk();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    public function test_token_can_only_be_used_once(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $payload = [
            'token' => $token,
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ];

        $this->postJson('/api/reset-password', $payload)->assertOk();

        $this->postJson('/api/reset-password', [...$payload, 'password' => 'outra-senha-bem-longa', 'password_confirmation' => 'outra-senha-bem-longa'])
            ->assertUnprocessable();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->travel(61)->minutes();

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertUnprocessable()->assertJsonPath('errors.email.0', __(Password::INVALID_TOKEN));
    }

    public function test_invalid_token_and_unknown_email_give_the_same_error(): void
    {
        $user = User::factory()->create();

        $invalidToken = $this->postJson('/api/reset-password', [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ]);

        $unknownEmail = $this->postJson('/api/reset-password', [
            'token' => 'invalid-token',
            'email' => 'nobody@example.com',
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ]);

        $invalidToken->assertUnprocessable();
        $unknownEmail->assertUnprocessable();
        $this->assertSame($invalidToken->json('errors'), $unknownEmail->json('errors'));
    }

    public function test_new_password_must_follow_the_password_rules(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'curta',
            'password_confirmation' => 'curta',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }
}
