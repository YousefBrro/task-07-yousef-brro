<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class PatientRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'patient',
            'guard_name' => 'api',
        ]);

        $role->syncPermissions([
            'doctors.view',
            'appointments.view-slots',
            'appointments.create',
            'appointments.view-own',
            'appointments.cancel',
            'medical-records.view',
        ]);
    }
}