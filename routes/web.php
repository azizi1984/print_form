<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\ApplicationPartnerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ExportDeclarationController;
use App\Http\Controllers\HeaderTemplateController;
use App\Http\Controllers\DetailTemplateController;
use App\Http\Controllers\FooterTemplateController;

// Default entry point: redirect to dashboard if logged in, otherwise redirect to login
Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/redirect-login', [AuthController::class, 'autoLogin'])
    ->middleware('throttle:redirect-login')
    ->name('auto-login');

Route::middleware(['auth'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/print-form', function () {
        return view('form.form');
    });

    // Roles Management (Enforced by Spatie Role/Permission Middleware)
    Route::controller(RoleController::class)->prefix('roles')->name('roles.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('role_or_permission:Super Admin|Admin|roles.view|RolesMenu|ViewRole|RoleManagement');
        Route::get('/create', 'create')->name('create')->middleware('role_or_permission:Super Admin|Admin|roles.create|CreateRole');
        Route::post('/', 'store')->name('store')->middleware('role_or_permission:Super Admin|Admin|roles.create|CreateRole');
        Route::get('/{role}', 'show')->name('show')->middleware('role_or_permission:Super Admin|Admin|roles.view|RolesMenu|ViewRole|RoleManagement');
        Route::get('/{role}/edit', 'edit')->name('edit')->middleware('role_or_permission:Super Admin|Admin|roles.edit|EditRole');
        Route::match(['put', 'patch'], '/{role}', 'update')->name('update')->middleware('role_or_permission:Super Admin|Admin|roles.edit|EditRole');
        Route::delete('/{role}', 'destroy')->name('destroy')->middleware('role_or_permission:Super Admin|Admin|roles.delete|DeleteRole');
    });

    // Permissions Management (Enforced by Spatie Role/Permission Middleware)
    Route::controller(PermissionController::class)->prefix('permissions')->name('permissions.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('role_or_permission:Super Admin|Admin|permissions.view|ViewPermission|RolesMenu');
        Route::get('/create', 'create')->name('create')->middleware('role_or_permission:Super Admin|Admin|permissions.create|CreatePermission|QuickAddSubPermission');
        Route::post('/', 'store')->name('store')->middleware('role_or_permission:Super Admin|Admin|permissions.create|CreatePermission|QuickAddSubPermission');
        Route::get('/{permission}', 'show')->name('show')->middleware('role_or_permission:Super Admin|Admin|permissions.view|ViewPermission|RolesMenu');
        Route::get('/{permission}/edit', 'edit')->name('edit')->middleware('role_or_permission:Super Admin|Admin|permissions.edit|EditPermission');
        Route::match(['put', 'patch'], '/{permission}', 'update')->name('update')->middleware('role_or_permission:Super Admin|Admin|permissions.edit|EditPermission');
        Route::delete('/{permission}', 'destroy')->name('destroy')->middleware('role_or_permission:Super Admin|Admin|permissions.delete|DeletePermission');
    });

    // Application Partners Management (Restricted to Central Profile ZZ00 + Role/Permission Middleware)
    Route::controller(ApplicationPartnerController::class)->prefix('application-partners')->name('application-partners.')->middleware('central.profile')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('role_or_permission:Super Admin|Admin|application_partners.view|ApplicationPartnersMenu|settings.view');
        Route::get('/create', 'create')->name('create')->middleware('role_or_permission:Super Admin|Admin|application_partners.create|CreateApplicationPartner|settings.edit');
        Route::post('/', 'store')->name('store')->middleware('role_or_permission:Super Admin|Admin|application_partners.create|CreateApplicationPartner|settings.edit');
        Route::get('/{applicationPartner}/edit', 'edit')->name('edit')->middleware('role_or_permission:Super Admin|Admin|application_partners.edit|EditApplicationPartner|settings.edit');
        Route::match(['put', 'patch'], '/{applicationPartner}', 'update')->name('update')->middleware('role_or_permission:Super Admin|Admin|application_partners.edit|EditApplicationPartner|settings.edit');
    });

    // Users Management (Enforced by Spatie Role/Permission Middleware)
    Route::controller(UserController::class)->prefix('users')->name('users.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('role_or_permission:Super Admin|Admin|users.view|UsersMenu|ViewUser');
        Route::get('/create', 'create')->name('create')->middleware('role_or_permission:Super Admin|Admin|users.create|CreateUser');
        Route::post('/', 'store')->name('store')->middleware('role_or_permission:Super Admin|Admin|users.create|CreateUser');
        Route::get('/{user}/edit', 'edit')->name('edit')->middleware('role_or_permission:Super Admin|Admin|users.edit|EditUser');
        Route::match(['put', 'patch'], '/{user}', 'update')->name('update')->middleware('role_or_permission:Super Admin|Admin|users.edit|EditUser');
        Route::delete('/{user}', 'destroy')->name('destroy')->middleware('role_or_permission:Super Admin|Admin|users.delete|DeleteUser');
    });

    // dashboard
    Route::get('/dashboard', function () {
        return view('index');
    })->name('dashboard');

    Route::prefix('ex-declaration')->group(function () {
        Route::controller(ExportDeclarationController::class)->group(function () {
            Route::get('/profile-template', 'index')->name('profile-template')->middleware('role_or_permission:Super Admin|Admin|User|templates.view|ExportDeclaration|ProfileTemplateMenu');
            Route::post('/profile-template', 'store')->name('profile-template.store')->middleware('role_or_permission:Super Admin|Admin|User|templates.create|ExportDeclaration|ProfileTemplateMenu');
            Route::put('/profile-template/{id}', 'update')->name('profile-template.update')->middleware('role_or_permission:Super Admin|Admin|User|templates.edit|ExportDeclaration|ProfileTemplateMenu');
            Route::delete('/profile-template/{id}', 'destroy')->name('profile-template.destroy')->middleware('role_or_permission:Super Admin|Admin|User|templates.delete|ExportDeclaration|ProfileTemplateMenu');
        });

        Route::controller(HeaderTemplateController::class)->group(function () {
            Route::get('/header-template', 'index')->name('header-template')->middleware('role_or_permission:Super Admin|Admin|User|templates.view|ExportDeclaration|HeaderTemplateMenu');
            Route::post('/header-template', 'store')->name('header-template.store')->middleware('role_or_permission:Super Admin|Admin|User|templates.create|ExportDeclaration|HeaderTemplateMenu');
            Route::get('/header-template/{id}', 'show')->name('header-template.show')->middleware('role_or_permission:Super Admin|Admin|User|templates.view|ExportDeclaration|HeaderTemplateMenu');
            Route::put('/header-template/{id}', 'update')->name('header-template.update')->middleware('role_or_permission:Super Admin|Admin|User|templates.edit|ExportDeclaration|HeaderTemplateMenu');
            Route::delete('/header-template/{id}', 'destroy')->name('header-template.destroy')->middleware('role_or_permission:Super Admin|Admin|User|templates.delete|ExportDeclaration|HeaderTemplateMenu');
            Route::post('/header-template/{id}/copy', 'copy')->name('header-template.copy')->middleware('role_or_permission:Super Admin|Admin|User|templates.copy|templates.create|ExportDeclaration|HeaderTemplateMenu');
            Route::post('/header-template/{id}/save-layout', 'saveLayout')->name('header-template.save-layout')->middleware('role_or_permission:Super Admin|Admin|User|templates.edit|ExportDeclaration|HeaderTemplateMenu');
        });

        Route::controller(DetailTemplateController::class)->group(function () {
            Route::get('/detail-template', 'index')->name('detail-template')->middleware('role_or_permission:Super Admin|Admin|User|templates.view|ExportDeclaration|DetailTemplateMenu');
            Route::post('/detail-template', 'store')->name('detail-template.store')->middleware('role_or_permission:Super Admin|Admin|User|templates.create|ExportDeclaration|DetailTemplateMenu');
            Route::get('/detail-template/{id}', 'show')->name('detail-template.show')->middleware('role_or_permission:Super Admin|Admin|User|templates.view|ExportDeclaration|DetailTemplateMenu');
            Route::put('/detail-template/{id}', 'update')->name('detail-template.update')->middleware('role_or_permission:Super Admin|Admin|User|templates.edit|ExportDeclaration|DetailTemplateMenu');
            Route::delete('/detail-template/{id}', 'destroy')->name('detail-template.destroy')->middleware('role_or_permission:Super Admin|Admin|User|templates.delete|ExportDeclaration|DetailTemplateMenu');
            Route::post('/detail-template/{id}/copy', 'copy')->name('detail-template.copy')->middleware('role_or_permission:Super Admin|Admin|User|templates.copy|templates.create|ExportDeclaration|DetailTemplateMenu');
            Route::post('/detail-template/{id}/save-layout', 'saveLayout')->name('detail-template.save-layout')->middleware('role_or_permission:Super Admin|Admin|User|templates.edit|ExportDeclaration|DetailTemplateMenu');
        });

        Route::controller(FooterTemplateController::class)->group(function () {
            Route::get('/footer-template', 'index')->name('footer-template')->middleware('role_or_permission:Super Admin|Admin|User|templates.view|ExportDeclaration|FooterTemplateMenu');
            Route::post('/footer-template', 'store')->name('footer-template.store')->middleware('role_or_permission:Super Admin|Admin|User|templates.create|ExportDeclaration|FooterTemplateMenu');
            Route::get('/footer-template/{id}', 'show')->name('footer-template.show')->middleware('role_or_permission:Super Admin|Admin|User|templates.view|ExportDeclaration|FooterTemplateMenu');
            Route::put('/footer-template/{id}', 'update')->name('footer-template.update')->middleware('role_or_permission:Super Admin|Admin|User|templates.edit|ExportDeclaration|FooterTemplateMenu');
            Route::delete('/footer-template/{id}', 'destroy')->name('footer-template.destroy')->middleware('role_or_permission:Super Admin|Admin|User|templates.delete|ExportDeclaration|FooterTemplateMenu');
            Route::post('/footer-template/{id}/copy', 'copy')->name('footer-template.copy')->middleware('role_or_permission:Super Admin|Admin|User|templates.copy|templates.create|ExportDeclaration|FooterTemplateMenu');
            Route::post('/footer-template/{id}/save-layout', 'saveLayout')->name('footer-template.save-layout')->middleware('role_or_permission:Super Admin|Admin|User|templates.edit|ExportDeclaration|FooterTemplateMenu');
        });
    });
});