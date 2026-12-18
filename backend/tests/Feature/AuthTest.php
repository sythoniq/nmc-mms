<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Verifies the hand-rolled JWT authentication endpoints (`/api/user/*`) and
 * role-based user administration routes.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_login_and_fetch_current_user(): void
    {
        $registerResponse = $this->postJson('/api/user/register', [
            'user_email' => 'operator@nmc.go.ke',
            'user_password' => 'SecretPass123',
        ]);

        $registerResponse->assertStatus(200)
            ->assertJsonPath('user_email', 'operator@nmc.go.ke')
            ->assertJsonPath('user_role', 'personnel')
            ->assertJsonMissingPath('user_hash');

        $loginResponse = $this->postJson('/api/user/login', [
            'user_email' => 'operator@nmc.go.ke',
            'user_password' => 'SecretPass123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['token', 'user']);

        $token = $loginResponse->json('token');

        $meResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/user/me');

        $meResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.user_email', 'operator@nmc.go.ke')
            ->assertJsonMissingPath('user.user_hash');
    }

    public function test_invalid_login_and_missing_token_are_rejected(): void
    {
        User::create([
            'user_email' => 'tech@nmc.go.ke',
            'user_hash' => Hash::make('CorrectPass123'),
            'user_role' => 'technician',
        ]);

        $this->postJson('/api/user/login', [
            'user_email' => 'tech@nmc.go.ke',
            'user_password' => 'WrongPass123',
        ])->assertStatus(401);

        $this->getJson('/api/user/me')->assertStatus(401);

        $this->withHeader('Authorization', 'Bearer invalid.jwt.token')
            ->getJson('/api/user/me')
            ->assertStatus(401);
    }

    public function test_admin_can_list_users_and_update_roles_while_personnel_is_forbidden(): void
    {
        $admin = User::factory()->create(['user_role' => 'admin']);
        $tech = User::factory()->create(['user_role' => 'technician']);
        $personnel = User::factory()->create(['user_role' => 'personnel']);

        $personnelToken = $this->issueToken($personnel);
        $this->withHeader('Authorization', 'Bearer ' . $personnelToken)
            ->getJson('/api/users')
            ->assertStatus(403);

        $adminToken = $this->issueToken($admin);
        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->getJson('/api/users?role=technician')
            ->assertStatus(200)
            ->assertJsonCount(1, 'users');

        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson("/api/users/{$tech->user_id}/role", ['user_role' => 'manager'])
            ->assertStatus(200)
            ->assertJsonPath('user.user_role', 'manager');
    }

    private function issueToken(User $user): string
    {
        return \Firebase\JWT\JWT::encode([
            'sub' => $user->user_email,
            'role' => $user->user_role,
            'iat' => time(),
            'exp' => time() + 1800,
        ], (string) config('jwt.secret'), 'HS256');
    }
}
