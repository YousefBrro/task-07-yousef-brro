<?php

use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RolePermissionController;
use App\Http\Controllers\Api\SpecialtyController;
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
    
    // Patients Management
    Route::get('/patients', [PatientController::class, 'index'])
        ->middleware('permission:patients.create');
    Route::post('/patients', [PatientController::class, 'store'])
        ->middleware('permission:patients.create');
    Route::patch('/patients/{user}/unrestrict', [PatientController::class, 'unrestrict'])
        ->middleware('permission:patients.unrestrict');

    // Doctors & Schedules
    Route::get('/doctors', [DoctorController::class, 'index'])
        ->middleware('permission:doctors.view');
    Route::get('/doctors/{doctor}', [DoctorController::class, 'show'])
        ->middleware('permission:doctors.view');
    Route::post('/doctors', [DoctorController::class, 'store'])
        ->middleware('permission:doctors.manage');
    Route::put('/doctors/{doctor}', [DoctorController::class, 'update'])
        ->middleware('permission:doctors.manage');
    Route::delete('/doctors/{doctor}', [DoctorController::class, 'destroy'])
        ->middleware('permission:doctors.manage');
    Route::post('/doctors/{doctor}/specialties', [DoctorController::class, 'syncSpecialties'])
        ->middleware('permission:doctors.manage');
    Route::put('/doctors/{doctor}/schedule', [DoctorController::class, 'updateSchedule'])
        ->middleware('permission:schedules.manage');

    // Specialties
    Route::get('/specialties', [SpecialtyController::class, 'index'])
        ->middleware('permission:doctors.view');
    Route::get('/specialties/{specialty}', [SpecialtyController::class, 'show'])
        ->middleware('permission:doctors.view');
    Route::post('/specialties', [SpecialtyController::class, 'store'])
        ->middleware('permission:specialties.manage');
    Route::put('/specialties/{specialty}', [SpecialtyController::class, 'update'])
        ->middleware('permission:specialties.manage');
    Route::delete('/specialties/{specialty}', [SpecialtyController::class, 'destroy'])
        ->middleware('permission:specialties.manage');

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