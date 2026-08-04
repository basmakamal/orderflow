<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_returns_a_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Basma',
            'email' => 'basma@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertCreated()->assertJsonStructure(['token']);

        $user = User::where('email', 'basma@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('secret-password', $user->password));
    }

    public function test_registration_rejects_duplicate_emails(): void
    {
        User::factory()->create(['email' => 'basma@example.com']);

        $this->postJson('/api/auth/register', [
            'name' => 'Basma',
            'email' => 'basma@example.com',
            'password' => 'secret-password',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_login_returns_a_token_for_valid_credentials(): void
    {
        User::factory()->create([
            'email' => 'basma@example.com',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'basma@example.com',
            'password' => 'secret-password',
        ])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_login_rejects_bad_credentials(): void
    {
        User::factory()->create(['email' => 'basma@example.com']);

        $this->postJson('/api/auth/login', [
            'email' => 'basma@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    public function test_login_validates_input(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }
}
