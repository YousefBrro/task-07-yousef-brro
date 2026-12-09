<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        // 1. Admin Account
        $admin = User::firstOrCreate(
            ['email' => 'admin@clinic.com'],
            [
                'name' => 'Clinic Admin',
                'phone' => '0991000001',
                'password' => $password,
            ]
        );
        $admin->assignRole('admin');

        // 2. Receptionist Account
        $receptionist = User::firstOrCreate(
            ['email' => 'reception@clinic.com'],
            [
                'name' => 'Sara Receptionist',
                'phone' => '0991000002',
                'password' => $password,
            ]
        );
        $receptionist->assignRole('receptionist');

        // 3. Dental Specialties
        $orthodontics = Specialty::firstOrCreate(
            ['name' => 'Orthodontics'],
            ['description' => 'Braces and teeth alignment treatments.']
        );
        $cosmetic = Specialty::firstOrCreate(
            ['name' => 'Cosmetic Dentistry'],
            ['description' => 'Teeth whitening, veneers, and smile design.']
        );
        $surgery = Specialty::firstOrCreate(
            ['name' => 'Oral Surgery'],
            ['description' => 'Wisdom tooth extraction and jaw surgery.']
        );
        Specialty::firstOrCreate(
            ['name' => 'Endodontics'],
            ['description' => 'Root canal treatments.']
        );

        // 4. Doctor 1 (Has 2 specialties, 30-min slots, works Sun / Tue / Thu)
        $doctorUser1 = User::firstOrCreate(
            ['email' => 'doctor1@clinic.com'],
            [
                'name' => 'Dr. Ahmad Hassan',
                'phone' => '0991000003',
                'password' => $password,
            ]
        );
        $doctorUser1->assignRole('doctor');

        $doctor1 = Doctor::firstOrCreate(
            ['user_id' => $doctorUser1->id],
            [
                'slot_duration' => 30,
                'bio' => 'Orthodontics and cosmetic dentistry specialist.',
            ]
        );
        $doctor1->specialties()->sync([$orthodontics->id, $cosmetic->id]);

        // Weekly schedule for Doctor 1: Sunday (0), Tuesday (2), Thursday (4)
        foreach ([0, 2, 4] as $day) {
            DoctorSchedule::firstOrCreate(
                ['doctor_id' => $doctor1->id, 'day_of_week' => $day],
                ['start_time' => '10:00:00', 'end_time' => '16:00:00']
            );
        }

        // 5. Doctor 2 (Has 1 specialty, 45-min slots, works Mon / Wed)
        $doctorUser2 = User::firstOrCreate(
            ['email' => 'doctor2@clinic.com'],
            [
                'name' => 'Dr. Lina Khaled',
                'phone' => '0991000004',
                'password' => $password,
            ]
        );
        $doctorUser2->assignRole('doctor');

        $doctor2 = Doctor::firstOrCreate(
            ['user_id' => $doctorUser2->id],
            [
                'slot_duration' => 45,
                'bio' => 'Oral and maxillofacial surgery specialist.',
            ]
        );
        $doctor2->specialties()->sync([$surgery->id]);

        // Weekly schedule for Doctor 2: Monday (1), Wednesday (3)
        foreach ([1, 3] as $day) {
            DoctorSchedule::firstOrCreate(
                ['doctor_id' => $doctor2->id, 'day_of_week' => $day],
                ['start_time' => '09:00:00', 'end_time' => '15:00:00']
            );
        }

        // 6. Three Patients (Patient 3 is restricted for 14 days)
        $patient1 = User::firstOrCreate(
            ['email' => 'patient1@clinic.com'],
            [
                'name' => 'Omar Ali',
                'phone' => '0991000005',
                'password' => $password,
            ]
        );
        $patient1->assignRole('patient');

        $patient2 = User::firstOrCreate(
            ['email' => 'patient2@clinic.com'],
            [
                'name' => 'Maya Rami',
                'phone' => '0991000006',
                'password' => $password,
            ]
        );
        $patient2->assignRole('patient');

        $patient3 = User::firstOrCreate(
            ['email' => 'restricted@clinic.com'],
            [
                'name' => 'Kareem Restricted',
                'phone' => '0991000007',
                'password' => $password,
                'restricted_until' => now()->addDays(14),
            ]
        );
        $patient3->assignRole('patient');
    }
}
