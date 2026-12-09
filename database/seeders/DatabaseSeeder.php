<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            AdminRoleSeeder::class,
            ReceptionistRoleSeeder::class,
            DoctorRoleSeeder::class,
            PatientRoleSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}