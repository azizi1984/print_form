<?php

namespace Tests\Feature\Api;

use App\Enums\Status;
use App\Models\ApplicationPartner;
use App\Models\HeaderTemplate;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    private string $partnerToken;

    protected function setUp(): void
    {
        parent::setUp();

        $partner = ApplicationPartner::create([
            'application_id' => 'PF01',
            'application_name' => 'Profile Partner',
            'application_code' => 'PF',
            'token' => Hash::make('partner-secret'),
            'status' => Status::Active->value,
        ]);

        $this->partnerToken = $partner->createToken('Test Partner')->plainTextToken;
    }

    public function test_can_create_list_update_tax_and_delete_profile(): void
    {
        // Create
        $this->withToken($this->partnerToken)
            ->postJson('/api/application/profile/create', [
                'profile_id' => 'PR001',
                'profile_tax' => '1234567890123',
                'profile_remark' => 'Initial remark',
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'create success',
            ]);

        // Duplicate profile_id returns backward-compatible 200 + status 0
        $this->withToken($this->partnerToken)
            ->postJson('/api/application/profile/create', [
                'profile_id' => 'PR001',
                'profile_tax' => '1234567890123',
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::InActive->value,
                'message' => 'Profile already exists',
            ]);

        // Get all (backward compatible, no pagination key)
        $listResponse = $this->withToken($this->partnerToken)
            ->getJson('/api/application/profile/getAllProfiles')
            ->assertOk()
            ->assertJson(['status' => Status::Active->value, 'message' => 'get success']);

        $this->assertArrayNotHasKey('pagination', $listResponse->json());
        $this->assertCount(1, $listResponse->json('profile'));

        // Get with opt-in pagination
        $this->withToken($this->partnerToken)
            ->getJson('/api/application/profile/getAllProfiles?per_page=10')
            ->assertOk()
            ->assertJsonStructure(['status', 'message', 'profile', 'pagination' => ['current_page', 'per_page', 'total', 'last_page']]);

        // Update profile_tax (previously broken bug)
        $updateResponse = $this->withToken($this->partnerToken)
            ->putJson('/api/application/profile/update', [
                'profile_id' => 'PR001',
                'profile_tax' => '9999999999999',
                'profile_remark' => 'Updated remark',
                'status' => 0,
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'update success',
                'profile' => [
                    'profile_id' => 'PR001',
                    'profile_tax' => '9999999999999',
                    'profile_remark' => 'Updated remark',
                    'status' => 0,
                ],
            ]);

        $this->assertArrayNotHasKey('deleted_at', $updateResponse->json('profile'));

        $this->assertDatabaseHas('profiles', [
            'profile_id' => 'PR001',
            'profile_tax' => '9999999999999',
            'remark' => 'Updated remark',
            'status' => 0,
        ]);

        // Delete
        $this->withToken($this->partnerToken)
            ->deleteJson('/api/application/profile/delete', [
                'profile_id' => 'PR001',
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'delete success',
            ]);

        $this->assertSoftDeleted('profiles', ['profile_id' => 'PR001']);
    }

    public function test_profile_validation_enforces_schema_limits_and_required_delete_id(): void
    {
        $this->withToken($this->partnerToken)
            ->postJson('/api/application/profile/create', [
                'profile_id' => 'TOOLONG123',
                'profile_tax' => '12345678901234567890',
                'status' => 9,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['profile_id', 'profile_tax', 'status']);

        $this->withToken($this->partnerToken)
            ->deleteJson('/api/application/profile/delete', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['profile_id']);
    }

    public function test_profile_delete_supports_query_string(): void
    {
        Profile::create([
            'profile_id' => 'PR002',
            'profile_tax' => '1111111111111',
            'status' => Status::Active->value,
            'remark' => '',
        ]);

        $this->withToken($this->partnerToken)
            ->deleteJson('/api/application/profile/delete?profile_id=PR002')
            ->assertOk()
            ->assertJson(['status' => Status::Active->value, 'message' => 'delete success']);

        $this->assertSoftDeleted('profiles', ['profile_id' => 'PR002']);
    }

    public function test_cannot_delete_or_deactivate_central_profile(): void
    {
        Profile::create([
            'profile_id' => 'ZZ00',
            'profile_tax' => '0000000000000',
            'status' => Status::Active->value,
            'remark' => 'Central Profile',
        ]);

        // Cannot delete central profile (case-insensitive)
        $this->withToken($this->partnerToken)
            ->deleteJson('/api/application/profile/delete', [
                'profile_id' => 'zz00',
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::InActive->value,
                'message' => 'Cannot delete central profile (ZZ00)',
            ]);

        $this->assertDatabaseHas('profiles', [
            'profile_id' => 'ZZ00',
            'deleted_at' => null,
        ]);

        // Cannot deactivate central profile via update
        $this->withToken($this->partnerToken)
            ->putJson('/api/application/profile/update', [
                'profile_id' => 'ZZ00',
                'profile_tax' => '0000000000000',
                'profile_remark' => 'Attempt deactivate',
                'status' => Status::InActive->value,
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::InActive->value,
                'message' => 'Cannot deactivate central profile (ZZ00)',
            ]);

        $this->assertDatabaseHas('profiles', [
            'profile_id' => 'ZZ00',
            'status' => Status::Active->value,
        ]);

        // Can still update central profile while keeping it active
        $this->withToken($this->partnerToken)
            ->putJson('/api/application/profile/update', [
                'profile_id' => 'ZZ00',
                'profile_tax' => '0000000000001',
                'profile_remark' => 'Updated central remark',
                'status' => Status::Active->value,
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'update success',
            ]);

        $this->assertDatabaseHas('profiles', [
            'profile_id' => 'ZZ00',
            'profile_tax' => '0000000000001',
            'remark' => 'Updated central remark',
            'status' => Status::Active->value,
        ]);
    }

    public function test_update_with_null_status_preserves_existing_status_without_error(): void
    {
        Profile::create([
            'profile_id' => 'PR003',
            'profile_tax' => '2222222222222',
            'status' => Status::Active->value,
            'remark' => 'Before',
        ]);

        $this->withToken($this->partnerToken)
            ->putJson('/api/application/profile/update', [
                'profile_id' => 'PR003',
                'profile_tax' => '2222222222222',
                'profile_remark' => 'After null status',
                'status' => null,
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'update success',
            ]);

        $this->assertDatabaseHas('profiles', [
            'profile_id' => 'PR003',
            'remark' => 'After null status',
            'status' => Status::Active->value,
        ]);
    }

    public function test_can_recreate_soft_deleted_profile_and_indexes_exist(): void
    {
        $this->assertTrue(Schema::hasIndex('profiles', 'profiles_profile_id_deleted_at_index'));
        $this->assertTrue(Schema::hasIndex('profiles', 'profiles_profile_tax_deleted_at_index'));

        $profile = Profile::create([
            'profile_id' => 'PR004',
            'profile_tax' => '3333333333333',
            'status' => Status::Active->value,
            'remark' => 'Old',
        ]);
        $profile->delete();

        $this->withToken($this->partnerToken)
            ->postJson('/api/application/profile/create', [
                'profile_id' => 'PR004',
                'profile_tax' => '3333333333333',
                'profile_remark' => 'Recreated',
                'status' => Status::Active->value,
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'create success',
            ]);
    }

    public function test_input_normalization_duplicate_tax_allowed_and_partial_update(): void
    {
        // Normalization: lowercase + spaces trimmed, empty remark stored as null
        $createResponse = $this->withToken($this->partnerToken)
            ->postJson('/api/application/profile/create', [
                'profile_id' => ' dca1 ',
                'profile_tax' => ' 0115535000191 ',
                'profile_remark' => '   ',
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'create success',
                'profile' => [
                    'profile_id' => 'DCA1',
                    'profile_tax' => '0115535000191',
                    'profile_remark' => null,
                    'status' => 1,
                ],
            ]);

        $this->assertArrayNotHasKey('deleted_at', $createResponse->json('profile'));
        $this->assertDatabaseHas('profiles', [
            'profile_id' => 'DCA1',
            'profile_tax' => '0115535000191',
            'remark' => null,
        ]);

        // Same profile_tax is allowed for a different profile_id (matches Web rule)
        $this->withToken($this->partnerToken)
            ->postJson('/api/application/profile/create', [
                'profile_id' => 'dca2',
                'profile_tax' => '0115535000191',
                'profile_remark' => ' Branch 2 ',
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'create success',
                'profile' => [
                    'profile_id' => 'DCA2',
                    'profile_tax' => '0115535000191',
                    'profile_remark' => 'Branch 2',
                ],
            ]);

        // Invalid non-13-digit profile_tax fails validation
        $this->withToken($this->partnerToken)
            ->postJson('/api/application/profile/create', [
                'profile_id' => 'DCA3',
                'profile_tax' => 'ABC1234567890',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['profile_tax']);

        // Partial update without profile_tax succeeds
        $this->withToken($this->partnerToken)
            ->putJson('/api/application/profile/update', [
                'profile_id' => ' dca1 ',
                'profile_remark' => ' Updated only remark ',
                'status' => 0,
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'update success',
                'profile' => [
                    'profile_id' => 'DCA1',
                    'profile_tax' => '0115535000191',
                    'profile_remark' => 'Updated only remark',
                    'status' => 0,
                ],
            ]);

        // Not-found update returns accurate message
        $this->withToken($this->partnerToken)
            ->putJson('/api/application/profile/update', [
                'profile_id' => 'NONE1',
                'profile_remark' => 'Missing',
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::InActive->value,
                'message' => 'Cannot update profile. Please check profile id',
            ]);
    }

    public function test_cannot_delete_profile_with_dependent_users_or_templates_and_deactivating_revokes_tokens(): void
    {
        Profile::create([
            'profile_id' => 'DEP1',
            'profile_tax' => '4444444444444',
            'status' => Status::Active->value,
            'remark' => 'Has user',
        ]);

        $user = User::create([
            'username' => 'depuser',
            'password' => Hash::make('secret123'),
            'profile_id' => 'DEP1',
            'status' => Status::Active->value,
            'temporary_token' => 'temp-token-123',
            'temporary_token_expires_at' => now()->addHour(),
        ]);
        $user->createToken('user-device');

        // Cannot delete when user exists
        $this->withToken($this->partnerToken)
            ->deleteJson('/api/application/profile/delete', [
                'profile_id' => 'dep1',
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::InActive->value,
                'message' => 'Cannot delete profile because it has associated users or templates',
            ]);

        $this->assertDatabaseHas('profiles', [
            'profile_id' => 'DEP1',
            'deleted_at' => null,
        ]);

        // Deactivating profile revokes user tokens and clears temporary_token
        $this->withToken($this->partnerToken)
            ->putJson('/api/application/profile/update', [
                'profile_id' => 'DEP1',
                'status' => Status::InActive->value,
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::Active->value,
                'message' => 'update success',
            ]);

        $user->refresh();
        $this->assertNull($user->temporary_token);
        $this->assertNull($user->temporary_token_expires_at);
        $this->assertCount(0, $user->tokens);

        // Cannot delete when template exists
        Profile::create([
            'profile_id' => 'DEP2',
            'profile_tax' => '5555555555555',
            'status' => Status::Active->value,
            'remark' => 'Has template',
        ]);

        HeaderTemplate::create([
            'profile_id' => 'DEP2',
            'header_template_name' => 'Header 1',
            'status' => Status::Active->value,
        ]);

        $this->withToken($this->partnerToken)
            ->deleteJson('/api/application/profile/delete', [
                'profile_id' => 'DEP2',
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::InActive->value,
                'message' => 'Cannot delete profile because it has associated users or templates',
            ]);
    }
}
