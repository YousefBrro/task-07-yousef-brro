<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\MedicalRecordController;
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
    
    // Medical Records
    Route::get('/medical-records', [MedicalRecordController::class, 'index'])
        ->middleware('permission:medical-records.view');
    Route::get('/medical-records/{medicalRecord}', [MedicalRecordController::class, 'show'])
        ->middleware('permission:medical-records.view');
    Route::post('/appointments/{appointment}/medical-record', [MedicalRecordController::class, 'store'])
        ->middleware('permission:medical-records.manage');
    Route::put('/medical-records/{medicalRecord}', [MedicalRecordController::class, 'update'])
        ->middleware('permission:medical-records.manage');

    // Appointments & Available Slots
    Route::get('/doctors/{doctor}/available-slots', [AppointmentController::class, 'availableSlots'])
        ->middleware('permission:appointments.view-slots');

    Route::get('/my-appointments', [AppointmentController::class, 'myAppointments'])
        ->middleware('permission:appointments.view-own');

    Route::get('/appointments', [AppointmentController::class, 'index'])
        ->middleware('permission:appointments.view-all');
    Route::post('/appointments', [AppointmentController::class, 'store'])
        ->middleware('permission:appointments.create');
    Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])
        ->middleware('permission:appointments.view-own|appointments.view-all');

    Route::patch('/appointments/{appointment}/confirm', [AppointmentController::class, 'confirm'])
        ->middleware('permission:appointments.confirm');
    Route::patch('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
        ->middleware('permission:appointments.cancel');
    Route::patch('/appointments/{appointment}/arrive', [AppointmentController::class, 'arrive'])
        ->middleware('permission:appointments.update-status');
    Route::patch('/appointments/{appointment}/no-show', [AppointmentController::class, 'noShow'])
        ->middleware('permission:appointments.update-status');
    Route::patch('/appointments/{appointment}/complete', [AppointmentController::class, 'complete'])
        ->middleware('permission:appointments.complete');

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