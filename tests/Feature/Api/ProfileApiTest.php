<?php

namespace Tests\Feature\Api;

use App\Enums\Status;
use App\Models\ApplicationPartner;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

        // Duplicate returns backward-compatible 200 + status 0
        $this->withToken($this->partnerToken)
            ->postJson('/api/application/profile/create', [
                'profile_id' => 'PR001',
                'profile_tax' => '1234567890123',
            ])
            ->assertOk()
            ->assertJson([
                'status' => Status::InActive->value,
                'message' => 'Profile or Tax already exists',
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
        $this->withToken($this->partnerToken)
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
            ]);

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
}
