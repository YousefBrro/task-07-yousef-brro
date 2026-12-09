<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class AdminRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'api',
        ]);

        // Admin gets all permissions except editing clinical medical records
        $role->syncPermissions([
            'roles.view',
            'roles.manage',
            'users.assign-role',
            'specialties.manage',
            'doctors.manage',
            'schedules.manage',
            'doctors.view',
            'patients.create',
            'patients.unrestrict',
            'appointments.view-slots',
            'appointments.create',
            'appointments.view-own',
            'appointments.view-all',
            'appointments.confirm',
            'appointments.cancel',
            'appointments.update-status',
            'appointments.complete',
            'medical-records.view',
        ]);
    }
}