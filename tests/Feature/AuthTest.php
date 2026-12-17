<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receives_sanctum_token_and_wallet(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Chinedu Okafor',
            'email' => 'chinedu@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'role' => 'admin', // Should be ignored; public registration must always assign "user"
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'chinedu@example.com')
            ->assertJsonPath('data.user.role', 'user')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['user' => ['id', 'name', 'email', 'role'], 'token'],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'chinedu@example.com',
            'role' => 'user',
        ]);

        $user = User::where('email', 'chinedu@example.com')->firstOrFail();
        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 0,
        ]);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        User::factory()->withWallet()->create([
            'email' => 'investor@example.com',
            'password' => 'StrongPassword1!',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'investor@example.com',
            'password' => 'StrongPassword1!',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'investor@example.com')
            ->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_login_with_wrong_password_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'investor@example.com',
            'password' => 'StrongPassword1!',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'investor@example.com',
            'password' => 'WrongPassword999!',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('data.token');
    }

    public function test_authenticated_user_can_fetch_profile_and_logout(): void
    {
        $user = User::factory()->withWallet(15000)->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.wallet_balance', 15000);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
