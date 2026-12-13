<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\UserController;

Route::post('application/login', [AuthController::class, 'login'])->middleware('throttle:api-login');
Route::post('application/checkLogin', [AuthController::class, 'checkLogin'])->middleware('throttle:api-check-login');

Route::middleware(['auth:sanctum', 'partner.api'])->group(function () {
    // Auth
    Route::post('application/refreshToken', [AuthController::class, 'refreshToken']);
    Route::post('application/logout', [AuthController::class, 'logout']);

    // Profile
    Route::post('application/profile/create', [ProfileController::class, 'store']);
    Route::put('application/profile/update', [ProfileController::class, 'update']);
    Route::delete('application/profile/delete', [ProfileController::class, 'destroy']);
    Route::get('application/profile/getAllProfiles', [ProfileController::class, 'getAllProfiles']);

    // User
    Route::post('application/user/create', [UserController::class, 'store']);
    Route::put('application/user/update', [UserController::class, 'update']);
    Route::delete('application/user/delete', [UserController::class, 'destroy']);
    Route::get('application/user/getAllUsers', [UserController::class, 'getAllUsers']);
});
