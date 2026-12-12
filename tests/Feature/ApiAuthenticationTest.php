<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Models\ApplicationPartner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_can_login_with_hashed_token_and_receive_bearer_token(): void
    {
        $plainSecret = 'super-secret-partner-token';

        ApplicationPartner::create([
            'application_id' => 'APP001',
            'application_name' => 'External Customs System',
            'application_code' => 'ECS',
            'token' => Hash::make($plainSecret),
        ]);

        $response = $this->postJson('/api/application/login', [
            'app_code' => 'APP001',
            'token' => $plainSecret,
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'message',
                'application_name',
                'access_token',
                'token_type',
                'expires_in',
            ]);
    }

    public function test_partner_login_rejects_invalid_credentials_with_401(): void
    {
        ApplicationPartner::create([
            'application_id' => 'APP001',
            'application_name' => 'External Customs System',
            'application_code' => 'ECS',
            'token' => Hash::make('correct-secret'),
        ]);

        $this->postJson('/api/application/login', [
            'app_code' => 'APP001',
            'token' => 'wrong-secret',
        ])->assertStatus(401);

        $this->postJson('/api/application/login', [
            'app_code' => 'UNKNOWN_APP',
            'token' => 'any-token',
        ])->assertStatus(401);
    }

    public function test_check_login_issues_expiring_temporary_token_and_auto_login_enforces_expiry(): void
    {
        $user = User::create([
            'username' => 'sso_user',
            'password' => Hash::make('password123'),
            'profile_id' => 'CUST1',
            'firstname' => 'SSO',
            'lastname' => 'User',
            'email' => 'sso@example.com',
            'status' => Status::Active->value,
        ]);

        $response = $this->postJson('/api/application/checkLogin', [
            'username' => 'sso_user',
            'password' => 'password123',
            'profile_id' => 'CUST1',
        ]);

        $response->assertOk()
            ->assertJson(['status' => 'success']);

        $token = $response->json('access_token');
        $user->refresh();

        $this->assertNotNull($user->temporary_token);
        $this->assertNotNull($user->temporary_token_expires_at);

        // Simulate expired token
        $user->temporary_token_expires_at = now()->subMinute();
        $user->save();

        $this->post('/redirect-login', ['token' => $token])
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->assertNull($user->fresh()->temporary_token);
    }

    public function test_debug_api_routes_are_removed(): void
    {
        $this->postJson('/api/application/freeToken', ['value' => 'test'])
            ->assertStatus(404);
    }
}
