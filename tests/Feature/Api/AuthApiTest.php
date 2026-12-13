<?php

namespace Tests\Feature\Api;

use App\Enums\Status;
use App\Models\ApplicationPartner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    private function createPartner(array $overrides = []): ApplicationPartner
    {
        return ApplicationPartner::create(array_merge([
            'application_id' => 'AP01',
            'application_name' => 'Alpha Partner',
            'application_code' => 'ALPHA',
            'token' => Hash::make('secret-partner-token'),
            'status' => Status::Active->value,
        ], $overrides));
    }

    public function test_partner_with_alphanumeric_id_can_login_refresh_and_logout(): void
    {
        $this->createPartner(['application_id' => 'ABCD']);

        $loginResponse = $this->postJson('/api/application/login', [
            'app_code' => 'ABCD',
            'token' => 'secret-partner-token',
        ]);

        $loginResponse->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'Login success',
                'application_name' => 'Alpha Partner',
                'token_type' => 'Bearer',
            ]);

        $token = $loginResponse->json('access_token');
        $this->assertNotEmpty($token);
        $this->assertStringContainsString('minutes', $loginResponse->json('expires_in'));

        // Can access protected route
        $this->withToken($token)
            ->getJson('/api/application/profile/getAllProfiles')
            ->assertOk();

        // Can refresh token
        $refreshResponse = $this->withToken($token)
            ->postJson('/api/application/refreshToken');

        $refreshResponse->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'Token refreshed',
                'token_type' => 'Bearer',
            ]);

        $newToken = $refreshResponse->json('access_token');
        $this->assertNotSame($token, $newToken);

        // New token can logout
        $this->withToken($newToken)
            ->postJson('/api/application/logout')
            ->assertOk()
            ->assertExactJson(['message' => 'Logged out successfully']);
    }

    public function test_partner_login_supports_legacy_plaintext_token(): void
    {
        $this->createPartner([
            'application_id' => 'LG01',
            'token' => 'plain-legacy-secret',
        ]);

        $this->postJson('/api/application/login', [
            'app_code' => 'LG01',
            'token' => 'plain-legacy-secret',
        ])->assertOk()
            ->assertJson(['status' => Status::Active->value]);
    }

    public function test_inactive_partner_cannot_login(): void
    {
        $this->createPartner([
            'application_id' => 'IN01',
            'status' => Status::InActive->value,
        ]);

        $this->postJson('/api/application/login', [
            'app_code' => 'IN01',
            'token' => 'secret-partner-token',
        ])->assertStatus(401)
            ->assertJson([
                'status' => Status::InActive->value,
                'message' => 'Invalid credentials',
            ]);
    }

    public function test_concurrent_partner_logins_do_not_revoke_other_active_tokens(): void
    {
        $this->createPartner(['application_id' => 'MC01']);

        $token1 = $this->postJson('/api/application/login', [
            'app_code' => 'MC01',
            'token' => 'secret-partner-token',
        ])->assertOk()->json('access_token');

        $token2 = $this->postJson('/api/application/login', [
            'app_code' => 'MC01',
            'token' => 'secret-partner-token',
        ])->assertOk()->json('access_token');

        $this->withToken($token1)
            ->getJson('/api/application/profile/getAllProfiles')
            ->assertOk();

        $this->withToken($token2)
            ->getJson('/api/application/profile/getAllProfiles')
            ->assertOk();
    }

    public function test_regular_user_cannot_access_partner_api_endpoints(): void
    {
        $user = User::create([
            'username' => 'regular_user',
            'password' => 'password123',
            'profile_id' => 'PR001',
            'comp_tax' => '1234567890123',
            'status' => Status::Active->value,
        ]);

        $userToken = $user->createToken('User Token')->plainTextToken;

        $this->withToken($userToken)
            ->getJson('/api/application/profile/getAllProfiles')
            ->assertStatus(401)
            ->assertJson([
                'status' => Status::InActive->value,
                'message' => 'Token Expired or Invalid (Please Login)',
            ]);
    }

    public function test_check_login_is_public_hashes_temp_token_in_db_and_auto_login_works_once(): void
    {
        $user = User::create([
            'username' => 'sso_user',
            'password' => 'secret123',
            'profile_id' => 'PR001',
            'comp_tax' => '1234567890123',
            'status' => Status::Active->value,
        ]);

        $response = $this->postJson('/api/application/checkLogin', [
            'username' => 'sso_user',
            'password' => 'secret123',
            'profile_id' => 'PR001',
        ]);

        $response->assertOk()
            ->assertJson([
                'status' => 'success',
                'message' => 'verify successful',
                'expires_in' => '5 minutes',
            ]);

        $plainToken = $response->json('access_token');
        $this->assertSame(64, strlen($plainToken));

        $user->refresh();
        $this->assertNotSame($plainToken, $user->temporary_token);
        $this->assertSame(hash('sha256', $plainToken), $user->temporary_token);

        // First redirect-login succeeds
        $this->post('/redirect-login', ['token' => $plainToken])
            ->assertRedirect('dashboard');

        $this->assertAuthenticatedAs($user);

        // Token is cleared after one-time use
        $user->refresh();
        $this->assertNull($user->temporary_token);
        $this->assertNull($user->temporary_token_expires_at);
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        $this->createPartner(['application_id' => 'RL01']);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/application/login', [
                'app_code' => 'RL01',
                'token' => 'wrong-token',
            ])->assertStatus(401);
        }

        $this->postJson('/api/application/login', [
            'app_code' => 'RL01',
            'token' => 'wrong-token',
        ])->assertStatus(429);
    }
}
