<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DoctorRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'doctor',
            'guard_name' => 'api',
        ]);

        $role->syncPermissions([
            'doctors.view',
            'appointments.view-slots',
            'appointments.view-own',
            'appointments.complete',
            'medical-records.manage',
            'medical-records.view',
        ]);
    }
}