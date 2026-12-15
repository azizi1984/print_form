<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Standard permissions list
        $permissions = [
            // User management
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',

            // Roles & Permissions management
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',

            'permissions.view',
            'permissions.create',
            'permissions.edit',
            'permissions.delete',

            // Template management
            'templates.view',
            'templates.create',
            'templates.edit',
            'templates.delete',
            'templates.copy',

            // System settings
            'settings.view',
            'settings.edit',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Application Partners menu & action permissions (tree hierarchy)
        $appPartnersMenu = Permission::firstOrCreate(
            ['name' => 'ApplicationPartners', 'guard_name' => 'web']
        );
        Permission::updateOrCreate(
            ['name' => 'CreateApplicationPartner', 'guard_name' => 'web'],
            ['parent_id' => $appPartnersMenu->id, 'order' => 1]
        );
        Permission::updateOrCreate(
            ['name' => 'EditApplicationPartner', 'guard_name' => 'web'],
            ['parent_id' => $appPartnersMenu->id, 'order' => 2]
        );

        // Company Profile menu & action permissions (tree hierarchy)
        $companyProfileMenu = Permission::firstOrCreate(
            ['name' => 'CompanyProfile', 'guard_name' => 'web']
        );
        Permission::updateOrCreate(
            ['name' => 'CreateCompanyProfile', 'guard_name' => 'web'],
            ['parent_id' => $companyProfileMenu->id, 'order' => 1]
        );
        Permission::updateOrCreate(
            ['name' => 'EditCompanyProfile', 'guard_name' => 'web'],
            ['parent_id' => $companyProfileMenu->id, 'order' => 2]
        );
        Permission::updateOrCreate(
            ['name' => 'DeleteCompanyProfile', 'guard_name' => 'web'],
            ['parent_id' => $companyProfileMenu->id, 'order' => 3]
        );

        // User List menu & action permissions (tree hierarchy)
        $userListMenu = Permission::firstOrCreate(
            ['name' => 'UserList', 'guard_name' => 'web']
        );
        Permission::updateOrCreate(
            ['name' => 'CreateUserList', 'guard_name' => 'web'],
            ['parent_id' => $userListMenu->id, 'order' => 1]
        );
        Permission::updateOrCreate(
            ['name' => 'EditUserList', 'guard_name' => 'web'],
            ['parent_id' => $userListMenu->id, 'order' => 2]
        );
        Permission::updateOrCreate(
            ['name' => 'DeleteUserList', 'guard_name' => 'web'],
            ['parent_id' => $userListMenu->id, 'order' => 3]
        );

        // Create Roles and Assign Permissions

        // Super Admin
        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions(Permission::all());

        // Admin
        $admin = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->syncPermissions([
            'ApplicationPartners', 'CreateApplicationPartner', 'EditApplicationPartner',
            'CompanyProfile', 'CreateCompanyProfile', 'EditCompanyProfile', 'DeleteCompanyProfile',
            'UserList', 'CreateUserList', 'EditUserList', 'DeleteUserList',
            'users.view', 'users.create', 'users.edit',
            'roles.view', 'roles.create', 'roles.edit',
            'permissions.view',
            'templates.view', 'templates.create', 'templates.edit', 'templates.copy',
            'settings.view',
        ]);

        // Standard User
        $userRole = Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']);
        $userRole->syncPermissions([
            'templates.view',
        ]);
    }
}
