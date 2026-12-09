<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RolePermissionController;
use Illuminate\Support\Facades\Route;

// Authentication Routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

// Protected API Routes
Route::middleware('auth:api')->group(function () {

    // Roles & Permissions Management
    Route::get('/roles', [RolePermissionController::class, 'indexRoles'])
        ->middleware('permission:roles.view');
    Route::get('/permissions', [RolePermissionController::class, 'indexPermissions'])
        ->middleware('permission:roles.view');
    Route::get('/roles/{role}/permissions', [RolePermissionController::class, 'showRolePermissions'])
        ->middleware('permission:roles.view');

    Route::post('/roles', [RolePermissionController::class, 'storeRole'])
        ->middleware('permission:roles.manage');
    Route::put('/roles/{role}', [RolePermissionController::class, 'updateRole'])
        ->middleware('permission:roles.manage');
    Route::delete('/roles/{role}', [RolePermissionController::class, 'destroyRole'])
        ->middleware('permission:roles.manage');
    Route::post('/roles/{role}/permissions/give', [RolePermissionController::class, 'givePermissions'])
        ->middleware('permission:roles.manage');
    Route::post('/roles/{role}/permissions/revoke', [RolePermissionController::class, 'revokePermissions'])
        ->middleware('permission:roles.manage');

    Route::post('/users/{user}/assign-role', [RolePermissionController::class, 'assignRoleToUser'])
        ->middleware('permission:users.assign-role');
});