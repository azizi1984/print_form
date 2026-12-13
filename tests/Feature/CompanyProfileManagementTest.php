<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Models\Permission;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanyProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithProfile(
        string $profileId,
        string $username,
        array $permissions = ['CompanyProfile', 'CreateCompanyProfile', 'EditCompanyProfile', 'DeleteCompanyProfile']
    ): User {
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);

        $user = User::create([
            'username' => $username,
            'password' => Hash::make('password123'),
            'profile_id' => $profileId,
            'firstname' => 'Test',
            'lastname' => 'User',
            'email' => $username . '@example.com',
            'status' => Status::Active->value,
        ]);

        $user->assignRole($role);

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        }

        if (! empty($permissions)) {
            $user->givePermissionTo($permissions);
        }

        return $user;
    }

    public function test_non_central_profile_user_cannot_access_company_profiles_or_see_menu(): void
    {
        $nonCentralUser = $this->createUserWithProfile('CUST1', 'non_central_user');

        $profile = Profile::create([
            'profile_id' => 'PR001',
            'profile_tax' => '0105551234567',
            'status' => Status::Active->value,
            'remark' => 'Customer Profile',
        ]);

        // Menu must not be visible on dashboard
        $this->actingAs($nonCentralUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('company-profiles.index'));

        // All Company Profile routes must return 403 Forbidden
        $this->actingAs($nonCentralUser)
            ->get(route('company-profiles.index'))
            ->assertForbidden();

        $this->actingAs($nonCentralUser)
            ->getJson(route('company-profiles.index'))
            ->assertForbidden();

        $this->actingAs($nonCentralUser)
            ->get(route('company-profiles.create'))
            ->assertForbidden();

        $this->actingAs($nonCentralUser)
            ->post(route('company-profiles.store'), [
                'profile_id' => 'PR009',
                'profile_tax' => '0105559999999',
                'status' => Status::Active->value,
                'remark' => 'Blocked',
            ])
            ->assertForbidden();

        $this->actingAs($nonCentralUser)
            ->get(route('company-profiles.edit', $profile->id))
            ->assertForbidden();

        $this->actingAs($nonCentralUser)
            ->put(route('company-profiles.update', $profile->id), [
                'profile_id' => 'PR001',
                'profile_tax' => '0105551234567',
                'status' => Status::InActive->value,
                'remark' => 'Blocked Update',
            ])
            ->assertForbidden();

        $this->actingAs($nonCentralUser)
            ->delete(route('company-profiles.destroy', $profile->id))
            ->assertForbidden();
    }

    public function test_permissions_control_menu_create_edit_and_delete_buttons(): void
    {
        $profile = Profile::create([
            'profile_id' => 'PR001',
            'profile_tax' => '0105551234567',
            'status' => Status::Active->value,
            'remark' => 'Permission Test Profile',
        ]);

        // User in ZZ00 without CompanyProfile permission
        $noPermUser = $this->createUserWithProfile('ZZ00', 'no_perm_company_user', []);
        $this->actingAs($noPermUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('company-profiles.index'));
        $this->actingAs($noPermUser)
            ->get(route('company-profiles.index'))
            ->assertForbidden();

        // User in ZZ00 with ONLY CompanyProfile permission (no Create / Edit / Delete)
        $viewOnlyUser = $this->createUserWithProfile('ZZ00', 'view_only_company_user', ['CompanyProfile']);
        $this->actingAs($viewOnlyUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('company-profiles.index'));

        $this->actingAs($viewOnlyUser)
            ->get(route('company-profiles.index'))
            ->assertOk()
            ->assertDontSee('Create Company Profile');

        $jsonResponse = $this->actingAs($viewOnlyUser)
            ->getJson(route('company-profiles.index', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk();

        $actionHtml = (string) $jsonResponse->json('data.0.action');
        $this->assertStringNotContainsString(route('company-profiles.edit', $profile->id), $actionHtml);
        $this->assertStringNotContainsString(route('company-profiles.destroy', $profile->id), $actionHtml);

        $this->actingAs($viewOnlyUser)
            ->get(route('company-profiles.create'))
            ->assertForbidden();

        $this->actingAs($viewOnlyUser)
            ->post(route('company-profiles.store'), [
                'profile_id' => 'PR009',
                'profile_tax' => '0105559999999',
                'status' => Status::Active->value,
                'remark' => 'Blocked',
            ])
            ->assertForbidden();

        $this->actingAs($viewOnlyUser)
            ->get(route('company-profiles.edit', $profile->id))
            ->assertForbidden();

        $this->actingAs($viewOnlyUser)
            ->put(route('company-profiles.update', $profile->id), [
                'profile_id' => 'PR001',
                'profile_tax' => '0105551234567',
                'status' => Status::Active->value,
                'remark' => 'Blocked',
            ])
            ->assertForbidden();

        $this->actingAs($viewOnlyUser)
            ->delete(route('company-profiles.destroy', $profile->id))
            ->assertForbidden();
    }

    public function test_central_profile_user_can_see_menu_view_index_and_fetch_datatables_json(): void
    {
        $centralUser = $this->createUserWithProfile('ZZ00', 'central_user');

        $profile = Profile::create([
            'profile_id' => 'PR001',
            'profile_tax' => '0105551234567',
            'status' => Status::Active->value,
            'remark' => 'Main Customer',
        ]);

        $this->actingAs($centralUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('company-profiles.index'));

        $this->actingAs($centralUser)
            ->get(route('company-profiles.index'))
            ->assertOk()
            ->assertSee('Company Profile')
            ->assertSee('Create Company Profile');

        $response = $this->actingAs($centralUser)
            ->getJson(route('company-profiles.index', ['draw' => 1, 'start' => 0, 'length' => 10]));

        $response->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonCount(1, 'data');

        $row = $response->json('data.0');
        $this->assertStringContainsString('PR001', $row['profile_id']);
        $this->assertStringContainsString('0105551234567', $row['profile_tax']);
        $this->assertStringContainsString('Main Customer', $row['remark']);
        $this->assertStringContainsString(route('company-profiles.edit', $profile->id), $row['action']);
        $this->assertStringContainsString(route('company-profiles.destroy', $profile->id), $row['action']);
    }

    public function test_central_profile_user_can_create_company_profile_and_enforces_unique_profile_id(): void
    {
        $centralUser = $this->createUserWithProfile('ZZ00', 'central_creator');

        $this->actingAs($centralUser)
            ->get(route('company-profiles.create'))
            ->assertOk()
            ->assertSee('Create Company Profile');

        $this->actingAs($centralUser)
            ->post(route('company-profiles.store'), [
                'profile_id' => 'pr001',
                'profile_tax' => '0105551234567',
                'status' => Status::Active->value,
                'remark' => 'First company profile',
            ])
            ->assertRedirect(route('company-profiles.index'));

        $this->assertDatabaseHas('profiles', [
            'profile_id' => 'PR001',
            'profile_tax' => '0105551234567',
            'status' => 1,
            'remark' => 'First company profile',
        ]);

        // Missing profile_tax must fail validation
        $this->actingAs($centralUser)
            ->post(route('company-profiles.store'), [
                'profile_id' => 'PR002',
                'profile_tax' => '',
                'status' => Status::Active->value,
                'remark' => 'Missing tax',
            ])
            ->assertSessionHasErrors(['profile_tax']);

        // Duplicate profile_id must fail validation
        $this->actingAs($centralUser)
            ->post(route('company-profiles.store'), [
                'profile_id' => 'PR001',
                'profile_tax' => '0105557654321',
                'status' => Status::Active->value,
                'remark' => 'Duplicate profile',
            ])
            ->assertSessionHasErrors(['profile_id']);
    }

    public function test_central_profile_user_can_edit_and_update_company_profile(): void
    {
        $centralUser = $this->createUserWithProfile('ZZ00', 'central_editor');

        $profileOne = Profile::create([
            'profile_id' => 'PR001',
            'profile_tax' => '0105551111111',
            'status' => Status::Active->value,
            'remark' => 'Profile One',
        ]);

        Profile::create([
            'profile_id' => 'PR002',
            'profile_tax' => '0105552222222',
            'status' => Status::Active->value,
            'remark' => 'Profile Two',
        ]);

        $this->actingAs($centralUser)
            ->get(route('company-profiles.edit', $profileOne->id))
            ->assertOk()
            ->assertSee('PR001')
            ->assertSee('Profile One');

        // Updating to another existing profile_id must fail validation
        $this->actingAs($centralUser)
            ->put(route('company-profiles.update', $profileOne->id), [
                'profile_id' => 'PR002',
                'profile_tax' => '0105559999999',
                'status' => Status::InActive->value,
                'remark' => 'Conflict',
            ])
            ->assertSessionHasErrors(['profile_id']);

        // Updating with its own profile_id succeeds
        $this->actingAs($centralUser)
            ->put(route('company-profiles.update', $profileOne->id), [
                'profile_id' => 'PR001',
                'profile_tax' => '0105559999999',
                'status' => Status::InActive->value,
                'remark' => 'Updated Remark',
            ])
            ->assertRedirect(route('company-profiles.index'));

        $this->assertDatabaseHas('profiles', [
            'id' => $profileOne->id,
            'profile_id' => 'PR001',
            'profile_tax' => '0105559999999',
            'status' => 0,
            'remark' => 'Updated Remark',
        ]);
    }

    public function test_central_profile_user_can_delete_non_central_profile_but_cannot_delete_zz00(): void
    {
        $centralUser = $this->createUserWithProfile('ZZ00', 'central_deleter');

        $centralProfile = Profile::create([
            'profile_id' => 'ZZ00',
            'profile_tax' => '0105550000000',
            'status' => Status::Active->value,
            'remark' => 'Central Profile',
        ]);

        $customerProfile = Profile::create([
            'profile_id' => 'PR003',
            'profile_tax' => '0105553333333',
            'status' => Status::Active->value,
            'remark' => 'Deletable Profile',
        ]);

        // Deleting ZZ00 must be blocked
        $this->actingAs($centralUser)
            ->delete(route('company-profiles.destroy', $centralProfile->id))
            ->assertRedirect(route('company-profiles.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('profiles', [
            'id' => $centralProfile->id,
            'deleted_at' => null,
        ]);

        // Deleting non-central profile succeeds (soft delete)
        $this->actingAs($centralUser)
            ->delete(route('company-profiles.destroy', $customerProfile->id))
            ->assertRedirect(route('company-profiles.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('profiles', [
            'id' => $customerProfile->id,
        ]);
    }
}
