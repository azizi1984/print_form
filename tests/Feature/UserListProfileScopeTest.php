<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserListProfileScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['UserList', 'CreateUserList', 'EditUserList', 'DeleteUserList'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions(['UserList', 'CreateUserList', 'EditUserList', 'DeleteUserList']);

        Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']);
    }

    private function createUser(string $profileId, string $username, string $role = 'User'): User
    {
        $user = User::create([
            'username' => $username,
            'password' => Hash::make('secret123'),
            'profile_id' => $profileId,
            'firstname' => 'User',
            'lastname' => $username,
            'email' => $username . '@example.com',
            'status' => Status::Active->value,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_non_zz00_user_sees_only_users_in_same_profile_id(): void
    {
        $adminCust1 = $this->createUser('CUST1', 'admin_cust1', 'Admin');
        $this->createUser('CUST1', 'member_cust1', 'User');
        $this->createUser('CUST2', 'member_cust2', 'User');
        $this->createUser('ZZ00', 'central_admin', 'Admin');

        $response = $this->actingAs($adminCust1)
            ->getJson(route('users.index', ['draw' => 1, 'start' => 0, 'length' => 50]));

        $response->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 2);

        $rows = $response->json('data');
        $this->assertCount(2, $rows);

        $serialized = json_encode($rows);
        $this->assertStringContainsString('admin_cust1', $serialized);
        $this->assertStringContainsString('member_cust1', $serialized);
        $this->assertStringNotContainsString('member_cust2', $serialized);
        $this->assertStringNotContainsString('central_admin', $serialized);

        // Searching for another profile_id or username outside CUST1 must return 0 results
        $searchResponse = $this->actingAs($adminCust1)
            ->getJson(route('users.index', [
                'draw' => 2,
                'start' => 0,
                'length' => 50,
                'search' => ['value' => 'member_cust2'],
            ]));

        $searchResponse->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 0)
            ->assertJsonCount(0, 'data');
    }

    public function test_zz00_user_can_see_all_users_across_all_profiles(): void
    {
        $centralAdmin = $this->createUser('ZZ00', 'central_admin', 'Admin');
        $this->createUser('CUST1', 'member_cust1', 'User');
        $this->createUser('CUST2', 'member_cust2', 'User');

        $response = $this->actingAs($centralAdmin)
            ->getJson(route('users.index', ['draw' => 1, 'start' => 0, 'length' => 50]));

        $response->assertOk()
            ->assertJsonPath('recordsTotal', 3)
            ->assertJsonPath('recordsFiltered', 3);

        $rows = $response->json('data');
        $this->assertCount(3, $rows);

        $serialized = json_encode($rows);
        $this->assertStringContainsString('central_admin', $serialized);
        $this->assertStringContainsString('member_cust1', $serialized);
        $this->assertStringContainsString('member_cust2', $serialized);
    }

    public function test_non_zz00_user_cannot_edit_update_or_delete_user_from_other_profile(): void
    {
        $adminCust1 = $this->createUser('CUST1', 'admin_cust1', 'Admin');
        $memberCust2 = $this->createUser('CUST2', 'member_cust2', 'User');

        $this->actingAs($adminCust1)
            ->get(route('users.edit', $memberCust2->id))
            ->assertStatus(403);

        $this->actingAs($adminCust1)
            ->put(route('users.update', $memberCust2->id), [
                'firstname' => 'Hacked',
                'lastname' => 'User',
                'profile_id' => 'CUST2',
                'username' => 'member_cust2',
                'status' => Status::Active->value,
            ])
            ->assertStatus(403);

        $this->actingAs($adminCust1)
            ->delete(route('users.destroy', $memberCust2->id))
            ->assertStatus(403);
    }

    public function test_user_list_permissions_control_routes_and_action_buttons(): void
    {
        $viewerOnly = $this->createUser('CUST1', 'viewer_cust1', 'User');
        $targetUser = $this->createUser('CUST1', 'target_cust1', 'User');

        // Without UserList permission, cannot access /users
        $this->actingAs($viewerOnly)
            ->get(route('users.index'))
            ->assertStatus(403);

        // With only UserList permission: can view list, cannot see Create/Edit/Delete buttons or access those routes
        $viewerOnly->givePermissionTo('UserList');

        $indexHtml = $this->actingAs($viewerOnly)
            ->get(route('users.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString(route('users.create'), $indexHtml);

        $ajaxResponse = $this->actingAs($viewerOnly)
            ->getJson(route('users.index', ['draw' => 1, 'start' => 0, 'length' => 50]))
            ->assertOk();

        $serializedActions = json_encode(array_column($ajaxResponse->json('data'), 'action'));
        $this->assertStringNotContainsString('btn-action-edit', $serializedActions);
        $this->assertStringNotContainsString('btn-action-delete', $serializedActions);

        $this->actingAs($viewerOnly)->get(route('users.create'))->assertStatus(403);
        $this->actingAs($viewerOnly)->get(route('users.edit', $targetUser->id))->assertStatus(403);
        $this->actingAs($viewerOnly)->delete(route('users.destroy', $targetUser->id))->assertStatus(403);

        // Grant CreateUserList, EditUserList, DeleteUserList and verify visibility & access
        $viewerOnly->givePermissionTo(['CreateUserList', 'EditUserList', 'DeleteUserList']);

        $indexWithCreate = $this->actingAs($viewerOnly)
            ->get(route('users.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString(route('users.create'), $indexWithCreate);

        $ajaxWithActions = $this->actingAs($viewerOnly)
            ->getJson(route('users.index', ['draw' => 2, 'start' => 0, 'length' => 50]))
            ->assertOk();

        $serializedActionsFull = json_encode(array_column($ajaxWithActions->json('data'), 'action'));
        $this->assertStringContainsString('btn-action-edit', $serializedActionsFull);
        $this->assertStringContainsString('btn-action-delete', $serializedActionsFull);

        $this->actingAs($viewerOnly)->get(route('users.create'))->assertOk();
        $this->actingAs($viewerOnly)->get(route('users.edit', $targetUser->id))->assertOk();
        $this->actingAs($viewerOnly)->delete(route('users.destroy', $targetUser->id))->assertRedirect(route('users.index'));
    }
}
