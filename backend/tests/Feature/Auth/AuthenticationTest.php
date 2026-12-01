<?php

namespace Tests\Feature\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $response = $this->postJson('/api/login', [
            'email' => 'ana@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonPath('data.email', 'ana@example.com');
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_login_email_is_case_insensitive(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/login', [
            'email' => '  Ana@Example.COM ',
            'password' => 'password',
        ])->assertOk();

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/login', [
            'email' => 'ana@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable()->assertJsonPath('errors.email.0', __('auth.failed'));

        $this->assertGuest('web');
    }

    public function test_unknown_email_gets_the_same_error_as_a_wrong_password(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'whatever-password',
        ]);

        $response->assertUnprocessable()->assertJsonPath('errors.email.0', __('auth.failed'));
        $this->assertGuest('web');
    }

    public function test_login_is_locked_after_too_many_failed_attempts(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        for ($attempt = 0; $attempt < LoginRequest::MAX_ATTEMPTS; $attempt++) {
            $this->postJson('/api/login', [
                'email' => 'ana@example.com',
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/login', [
            'email' => 'ana@example.com',
            'password' => 'password',
        ])->assertTooManyRequests();

        $this->assertGuest('web');
    }

    public function test_login_endpoint_is_rate_limited_per_ip(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/login', [
                'email' => "user{$attempt}@example.com",
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/login', [
            'email' => 'another@example.com',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->postJson('/api/logout')
            ->assertNoContent();

        $this->assertGuest('web');
    }

    public function test_guests_cannot_logout(): void
    {
        $this->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_guests_cannot_access_the_user_endpoint(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_user_endpoint_never_exposes_sensitive_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'web')->getJson('/api/user');

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }
}
