<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Clear cached roles and permissions before seeding
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Roles & Permissions Management
            'roles.view',
            'roles.manage',
            'users.assign-role',

            // Clinic Management
            'specialties.manage',
            'doctors.manage',
            'schedules.manage',
            'doctors.view',

            // Patients Management
            'patients.create',
            'patients.unrestrict',

            // Appointments
            'appointments.view-slots',
            'appointments.create',
            'appointments.view-own',
            'appointments.view-all',
            'appointments.confirm',
            'appointments.cancel',
            'appointments.update-status',
            'appointments.complete',

            // Medical Records
            'medical-records.manage',
            'medical-records.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'api',
            ]);
        }
    }
}