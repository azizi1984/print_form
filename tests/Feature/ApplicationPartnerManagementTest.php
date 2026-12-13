<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Models\ApplicationPartner;
use App\Models\User;
use App\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApplicationPartnerManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createPartnerUser(
        string $profileId = 'ZZ00',
        string $username = 'admin_partner_test',
        array $permissions = ['ApplicationPartners', 'CreateApplicationPartner', 'EditApplicationPartner']
    ): User {
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);

        $user = User::create([
            'username' => $username,
            'password' => Hash::make('password123'),
            'profile_id' => $profileId,
            'firstname' => 'Admin',
            'lastname' => 'Tester',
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

    public function test_non_central_profile_user_cannot_access_application_partners_or_see_menu(): void
    {
        $nonCentralAdmin = $this->createPartnerUser('CUST1', 'non_central_admin');

        ApplicationPartner::create([
            'application_id' => 'AP01',
            'application_name' => 'Partner One',
            'application_code' => 'PARTNER_ONE',
            'token' => 'secret-token-001',
            'status' => Status::Active->value,
        ]);

        // Menu must not be shown on dashboard
        $this->actingAs($nonCentralAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('application-partners.index'));

        // All Application Partners routes must return 403 Forbidden
        $this->actingAs($nonCentralAdmin)
            ->get(route('application-partners.index'))
            ->assertForbidden();

        $this->actingAs($nonCentralAdmin)
            ->getJson(route('application-partners.index'))
            ->assertForbidden();

        $this->actingAs($nonCentralAdmin)
            ->get(route('application-partners.create'))
            ->assertForbidden();

        $this->actingAs($nonCentralAdmin)
            ->post(route('application-partners.store'), [
                'application_id' => 'AP09',
                'application_name' => 'Blocked Partner',
                'application_code' => 'BLOCKED',
                'token' => 'token-blocked',
                'status' => Status::Active->value,
            ])
            ->assertForbidden();

        $this->actingAs($nonCentralAdmin)
            ->get(route('application-partners.edit', 'AP01'))
            ->assertForbidden();

        $this->actingAs($nonCentralAdmin)
            ->put(route('application-partners.update', 'AP01'), [
                'application_id' => 'AP01',
                'application_name' => 'Blocked Update',
                'application_code' => 'PARTNER_ONE',
                'token' => '',
                'status' => Status::Active->value,
            ])
            ->assertForbidden();
    }

    public function test_permissions_control_menu_create_button_and_edit_button(): void
    {
        ApplicationPartner::create([
            'application_id' => 'AP01',
            'application_name' => 'Partner One',
            'application_code' => 'PARTNER_ONE',
            'token' => 'secret-token-001',
            'status' => Status::Active->value,
        ]);

        // User in ZZ00 without ApplicationPartners permission
        $noPermUser = $this->createPartnerUser('ZZ00', 'no_perm_user', []);
        $this->actingAs($noPermUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('application-partners.index'));
        $this->actingAs($noPermUser)
            ->get(route('application-partners.index'))
            ->assertForbidden();

        // User in ZZ00 with ONLY ApplicationPartners permission (no Create / Edit)
        $viewOnlyUser = $this->createPartnerUser('ZZ00', 'view_only_user', ['ApplicationPartners']);
        $this->actingAs($viewOnlyUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('application-partners.index'));

        $this->actingAs($viewOnlyUser)
            ->get(route('application-partners.index'))
            ->assertOk()
            ->assertDontSee('Create Application Partner');

        $jsonResponse = $this->actingAs($viewOnlyUser)
            ->getJson(route('application-partners.index', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk();

        $this->assertStringNotContainsString(route('application-partners.edit', 'AP01'), $jsonResponse->json('data.0.action'));

        $this->actingAs($viewOnlyUser)
            ->get(route('application-partners.create'))
            ->assertForbidden();

        $this->actingAs($viewOnlyUser)
            ->get(route('application-partners.edit', 'AP01'))
            ->assertForbidden();
    }

    public function test_admin_can_view_application_partners_index_and_fetch_datatables_json(): void
    {
        $admin = $this->createPartnerUser();

        ApplicationPartner::create([
            'application_id' => 'AP01',
            'application_name' => 'Export Customs Partner',
            'application_code' => 'EXP_CUSTOMS',
            'token' => 'secret-token-value-123456',
            'status' => Status::Active->value,
        ]);

        $this->actingAs($admin)
            ->get(route('application-partners.index'))
            ->assertOk()
            ->assertSee('Application Partners')
            ->assertSee('Create Application Partner');

        $response = $this->actingAs($admin)
            ->getJson(route('application-partners.index', ['draw' => 1, 'start' => 0, 'length' => 10]));

        $response->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonCount(1, 'data');

        $row = $response->json('data.0');
        $this->assertStringContainsString('AP01', $row['application_id']);
        $this->assertStringContainsString('Export Customs Partner', $row['application_name']);
        $this->assertStringContainsString('EXP_CUSTOMS', $row['application_code']);
        $this->assertStringNotContainsString('secret-token-value-123456', $row['token']);
    }

    public function test_admin_can_create_application_partner_and_enforces_unique_id_and_code(): void
    {
        $admin = $this->createPartnerUser();

        $this->actingAs($admin)
            ->post(route('application-partners.store'), [
                'application_id' => 'ap01',
                'application_name' => 'Partner One',
                'application_code' => 'PARTNER_ONE',
                'token' => 'generated-token-001',
                'status' => Status::Active->value,
            ])
            ->assertRedirect(route('application-partners.index'));

        $this->assertDatabaseHas('application_partners', [
            'application_id' => 'AP01',
            'application_name' => 'Partner One',
            'application_code' => 'PARTNER_ONE',
            'token' => 'generated-token-001',
            'status' => 1,
        ]);

        $createdPartner = ApplicationPartner::find('AP01');
        $this->assertNotNull($createdPartner?->created_at);
        $this->assertNotNull($createdPartner?->updated_at);

        // Duplicate application_id & application_code must fail validation
        $this->actingAs($admin)
            ->post(route('application-partners.store'), [
                'application_id' => 'AP01',
                'application_name' => 'Duplicate Partner',
                'application_code' => 'PARTNER_ONE',
                'token' => 'generated-token-002',
                'status' => Status::Active->value,
            ])
            ->assertSessionHasErrors(['application_id', 'application_code']);
    }

    public function test_admin_can_edit_and_update_application_partner(): void
    {
        $admin = $this->createPartnerUser();

        ApplicationPartner::create([
            'application_id' => 'AP01',
            'application_name' => 'Partner One',
            'application_code' => 'PARTNER_ONE',
            'token' => 'original-token-001',
            'status' => Status::Active->value,
        ]);

        ApplicationPartner::create([
            'application_id' => 'AP02',
            'application_name' => 'Partner Two',
            'application_code' => 'PARTNER_TWO',
            'token' => 'original-token-002',
            'status' => Status::Active->value,
        ]);

        $this->actingAs($admin)
            ->get(route('application-partners.edit', 'AP01'))
            ->assertOk()
            ->assertSee('Partner One')
            ->assertSee('Generate New Token');

        // Updating with another partner's ID/code must fail
        $this->actingAs($admin)
            ->put(route('application-partners.update', 'AP01'), [
                'application_id' => 'AP02',
                'application_name' => 'Partner One Updated',
                'application_code' => 'PARTNER_TWO',
                'token' => '',
                'status' => Status::Active->value,
            ])
            ->assertSessionHasErrors(['application_id', 'application_code']);

        // Updating without changing token preserves original token
        $this->actingAs($admin)
            ->put(route('application-partners.update', 'AP01'), [
                'application_id' => 'AP01',
                'application_name' => 'Partner One Updated',
                'application_code' => 'PARTNER_ONE',
                'token' => '',
                'status' => Status::InActive->value,
            ])
            ->assertRedirect(route('application-partners.index'));

        $this->assertDatabaseHas('application_partners', [
            'application_id' => 'AP01',
            'application_name' => 'Partner One Updated',
            'application_code' => 'PARTNER_ONE',
            'token' => 'original-token-001',
            'status' => 0,
        ]);
    }
}
