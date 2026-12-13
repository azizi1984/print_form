<?php

namespace Tests\Feature\Api;

use App\Enums\Status;
use App\Models\ApplicationPartner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    private string $partnerToken;

    protected function setUp(): void
    {
        parent::setUp();

        $partner = ApplicationPartner::create([
            'application_id' => 'US01',
            'application_name' => 'User Partner',
            'application_code' => 'US',
            'token' => Hash::make('partner-secret'),
            'status' => Status::Active->value,
        ]);

        $this->partnerToken = $partner->createToken('Test Partner')->plainTextToken;

        Permission::firstOrCreate(['name' => 'templates.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'templates.create', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'settings.edit', 'guard_name' => 'web']);
    }

    public function test_can_create_list_update_and_delete_user_with_allowed_permissions(): void
    {
        $this->withToken($this->partnerToken)
            ->postJson('/api/application/user/create', [
                'username' => 'john_doe',
                'password' => 'secret123',
                'comp_tax' => '1234567890123',
                'profile_id' => 'PR001',
                'firstname' => 'John',
                'lastname' => 'Doe',
                'email' => 'john@example.com',
                'service' => ['templates.view', 'templates.create'],
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'create success',
            ]);

        $user = User::where('username', 'john_doe')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertTrue($user->hasPermissionTo('templates.view'));
        $this->assertTrue($user->hasPermissionTo('templates.create'));

        // Get all users (backward compatible)
        $listResponse = $this->withToken($this->partnerToken)
            ->getJson('/api/application/user/getAllUsers')
            ->assertOk()
            ->assertJson(['status' => Status::Active->value, 'message' => 'get success']);
        $this->assertArrayNotHasKey('pagination', $listResponse->json());

        // Opt-in pagination
        $this->withToken($this->partnerToken)
            ->getJson('/api/application/user/getAllUsers?per_page=5')
            ->assertOk()
            ->assertJsonStructure(['status', 'message', 'user', 'pagination']);

        // Set temporary token & Sanctum token then deactivate via update
        $user->temporary_token = hash('sha256', 'some-temp-token');
        $user->temporary_token_expires_at = now()->addMinutes(5);
        $user->save();
        $user->createToken('Old User Token');

        $this->withToken($this->partnerToken)
            ->putJson('/api/application/user/update', [
                'username' => 'john_doe',
                'profile_id' => 'PR001',
                'status' => Status::InActive->value,
                'service' => ['templates.view'],
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'update success',
            ]);

        $user->refresh();
        $this->assertSame(Status::InActive->value, $user->status);
        $this->assertNull($user->temporary_token);
        $this->assertNull($user->temporary_token_expires_at);
        $this->assertCount(0, $user->tokens);
        $this->assertFalse($user->hasPermissionTo('templates.create'));

        // Delete
        $this->withToken($this->partnerToken)
            ->deleteJson('/api/application/user/delete', [
                'username' => 'john_doe',
                'profile_id' => 'PR001',
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'delete success',
            ]);

        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_user_api_rejects_disallowed_or_nonexistent_permissions_with_422(): void
    {
        // Disallowed permission (outside Admin allowlist)
        $this->withToken($this->partnerToken)
            ->postJson('/api/application/user/create', [
                'username' => 'escalate_user',
                'password' => 'secret123',
                'comp_tax' => '1234567890123',
                'profile_id' => 'PR001',
                'service' => ['settings.edit'],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['service']);

        // Non-existent permission
        $this->withToken($this->partnerToken)
            ->postJson('/api/application/user/create', [
                'username' => 'ghost_perm_user',
                'password' => 'secret123',
                'comp_tax' => '1234567890123',
                'profile_id' => 'PR001',
                'service' => ['not.a.real.permission'],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['service']);
    }
}
