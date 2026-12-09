<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class ReceptionistRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'receptionist',
            'guard_name' => 'api',
        ]);

        // Receptionist can manage bookings and arrivals, but cannot view or edit medical records
        $role->syncPermissions([
            'doctors.view',
            'appointments.view-slots',
            'patients.create',
            'appointments.create',
            'appointments.view-all',
            'appointments.confirm',
            'appointments.cancel',
            'appointments.update-status',
        ]);
    }
}