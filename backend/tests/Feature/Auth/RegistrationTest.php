<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{name: string, email: string, password: string, password_confirmation: string}
     */
    private function validPayload(): array
    {
        return [
            'name' => 'Ana Silva',
            'email' => 'ana@example.com',
            'password' => 'uma-senha-bem-longa',
            'password_confirmation' => 'uma-senha-bem-longa',
        ];
    }

    public function test_new_users_can_register_and_are_logged_in(): void
    {
        $response = $this->postJson('/api/register', $this->validPayload());

        $response->assertCreated()->assertJsonPath('data.email', 'ana@example.com');

        $user = User::firstWhere('email', 'ana@example.com');
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_passwords_are_stored_as_argon2id_hashes(): void
    {
        $this->postJson('/api/register', $this->validPayload())->assertCreated();

        $storedPassword = User::firstWhere('email', 'ana@example.com')->password;

        $this->assertNotSame('uma-senha-bem-longa', $storedPassword);
        $this->assertSame('argon2id', Hash::info($storedPassword)['algoName']);
        $this->assertTrue(Hash::check('uma-senha-bem-longa', $storedPassword));
    }

    public function test_password_must_have_at_least_12_characters(): void
    {
        $payload = [...$this->validPayload(), 'password' => 'curta123', 'password_confirmation' => 'curta123'];

        $this->postJson('/api/register', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertGuest('web');
    }

    public function test_password_confirmation_must_match(): void
    {
        $payload = [...$this->validPayload(), 'password_confirmation' => 'outra-senha-diferente'];

        $this->postJson('/api/register', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_email_cannot_be_registered_twice_with_different_casing(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $payload = [...$this->validPayload(), 'email' => 'ANA@Example.com'];

        $this->postJson('/api/register', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertSame(1, User::count());
    }

    public function test_users_cannot_set_protected_fields_when_registering(): void
    {
        $payload = [...$this->validPayload(), 'email_verified_at' => now()->toDateTimeString()];

        $this->postJson('/api/register', $payload)->assertCreated();

        $this->assertNull(User::firstWhere('email', 'ana@example.com')->email_verified_at);
    }

    public function test_registration_is_rate_limited_per_ip(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/register', [])->assertUnprocessable();
        }

        $this->postJson('/api/register', $this->validPayload())->assertTooManyRequests();

        $this->assertSame(0, User::count());
    }
}
