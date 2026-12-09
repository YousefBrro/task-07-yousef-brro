<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MedicalRecordPolicy
{
    /**
     * Determine whether the user can view a medical record.
     */
    public function view(User $user, MedicalRecord $medicalRecord): Response
    {
        // Receptionists do not have medical-records.view, so they are always blocked
        if (! $user->can('medical-records.view')) {
            return Response::deny('You are not authorized to access or modify this medical record.');
        }

        // Admin (has both medical-records.view and appointments.view-all) can view any record
        if ($user->can('appointments.view-all')) {
            return Response::allow();
        }

        // Doctor can view records for their own appointments only
        if ($user->doctor && $user->doctor->id === $medicalRecord->doctor_id) {
            return Response::allow();
        }

        // Patient can view their own record ONLY after the appointment is completed
        if ($user->id === $medicalRecord->patient_id) {
            $medicalRecord->loadMissing('appointment');

            if ($medicalRecord->appointment?->status === AppointmentStatus::COMPLETED) {
                return Response::allow();
            }

            return Response::deny('You can only view your medical record after the appointment is completed.');
        }

        return Response::deny('You are not authorized to access or modify this medical record.');
    }

    /**
     * Determine whether the doctor can create a medical record for a given appointment.
     */
    public function create(User $user, Appointment $appointment): Response
    {
        if (
            $user->can('medical-records.manage') &&
            $user->doctor &&
            $user->doctor->id === $appointment->doctor_id
        ) {
            return Response::allow();
        }

        return Response::deny('You are not authorized to access or modify this medical record.');
    }

    /**
     * Determine whether the doctor can update an existing medical record.
     */
    public function update(User $user, MedicalRecord $medicalRecord): Response
    {
        if (
            $user->can('medical-records.manage') &&
            $user->doctor &&
            $user->doctor->id === $medicalRecord->doctor_id
        ) {
            return Response::allow();
        }

        return Response::deny('You are not authorized to access or modify this medical record.');
    }
}