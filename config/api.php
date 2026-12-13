<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Allowed User Permissions for Partner API (Admin Allowlist)
    |--------------------------------------------------------------------------
    |
    | Only permissions listed here (and existing in the permissions table for
    | the web guard) may be assigned via Partner API user create/update
    | (`service` payload). Matches the standard Admin permission scope and
    | prevents privilege escalation to Super Admin / destructive permissions.
    |
    */
    'allowed_user_permissions' => [
        'users.view',
        'users.create',
        'users.edit',
        'roles.view',
        'roles.create',
        'roles.edit',
        'permissions.view',
        'templates.view',
        'templates.create',
        'templates.edit',
        'templates.copy',
        'settings.view',
    ],
];
