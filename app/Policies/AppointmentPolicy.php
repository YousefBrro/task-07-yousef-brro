<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AppointmentPolicy
{
    /**
     * Determine whether the user can view a specific appointment.
     */
    public function view(User $user, Appointment $appointment): Response
    {
        // Admin and Receptionist (who have view-all) can view any appointment
        if ($user->can('appointments.view-all')) {
            return Response::allow();
        }

        // Doctor can view only their own appointments
        if ($user->doctor && $user->doctor->id === $appointment->doctor_id) {
            return Response::allow();
        }

        // Patient can view only their own appointments
        if ($user->id === $appointment->patient_id) {
            return Response::allow();
        }

        return Response::deny('You are not authorized to view this appointment.');
    }

    /**
     * Determine whether the user can cancel a specific appointment.
     */
    public function cancel(User $user, Appointment $appointment): Response
    {
        if (! $user->can('appointments.cancel')) {
            return Response::deny('You are not authorized to cancel appointments.');
        }

        // Admin and Receptionist can cancel any appointment
        if ($user->can('appointments.view-all')) {
            return Response::allow();
        }

        // Patient can cancel only their own appointment (6-hour rule checked in service)
        if ($user->id === $appointment->patient_id) {
            return Response::allow();
        }

        return Response::deny('You are not authorized to cancel this appointment.');
    }

    /**
     * Determine whether the user can mark an appointment as completed.
     */
    public function complete(User $user, Appointment $appointment): Response
    {
        if (! $user->can('appointments.complete')) {
            return Response::deny('You are not authorized to complete appointments.');
        }

        // Admin (who has view-all + complete) can complete any appointment
        if ($user->can('appointments.view-all')) {
            return Response::allow();
        }

        // Only the assigned doctor can complete their own appointment
        if ($user->doctor && $user->doctor->id === $appointment->doctor_id) {
            return Response::allow();
        }

        return Response::deny('You are not authorized to complete this appointment.');
    }
}