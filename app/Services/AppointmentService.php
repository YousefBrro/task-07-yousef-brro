<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AppointmentService
{
    /**
     * Generate all available time slots for a doctor on a specific date.
     */
    public function getAvailableSlots(Doctor $doctor, string $date): array
    {
        $targetDate = Carbon::parse($date)->startOfDay();

        // Past dates have no available slots
        if ($targetDate->isBefore(today())) {
            return [];
        }

        // Find the doctor's schedule for this day of the week (0 = Sunday ... 6 = Saturday)
        $schedule = $doctor->schedules()
            ->where('day_of_week', $targetDate->dayOfWeek)
            ->first();

        if (! $schedule) {
            return [];
        }

        // Get all active (blocking) appointments for this doctor on this date
        // Note: Cancelled and no_show appointments are NOT included, so their slots are free immediately
        $bookedAppointments = Appointment::where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $targetDate->toDateString())
            ->whereIn('status', AppointmentStatus::blockingStatuses())
            ->get(['start_time', 'end_time']);

        $allSlots = $this->generateScheduleSlots($schedule->start_time, $schedule->end_time, $doctor->slot_duration);
        $availableSlots = [];

        foreach ($allSlots as $slot) {
            // Skip slots that have already passed if the requested date is today
            $slotStartDateTime = Carbon::parse($targetDate->toDateString() . ' ' . $slot['start_time']);
            if ($targetDate->isToday() && $slotStartDateTime->isPast()) {
                continue;
            }

            // Check if this slot overlaps with any active booked appointment
            $isBooked = $bookedAppointments->contains(function ($booked) use ($slot) {
                $bookedStart = substr($booked->start_time, 0, 5);
                $bookedEnd = substr($booked->end_time, 0, 5);

                return $bookedStart < $slot['end_time'] && $bookedEnd > $slot['start_time'];
            });

            if (! $isBooked) {
                $availableSlots[] = $slot;
            }
        }

        return $availableSlots;
    }

    /**
     * Split a working shift into fixed-duration time slots using Carbon.
     */
    private function generateScheduleSlots(string $startTime, string $endTime, int $durationMinutes): array
    {
        $slots = [];
        $current = Carbon::createFromFormat('H:i:s', strlen($startTime) === 5 ? $startTime . ':00' : $startTime);
        $end = Carbon::createFromFormat('H:i:s', strlen($endTime) === 5 ? $endTime . ':00' : $endTime);

        while ($current->copy()->addMinutes($durationMinutes)->lte($end)) {
            $slotEnd = $current->copy()->addMinutes($durationMinutes);

            $slots[] = [
                'start_time' => $current->format('H:i'),
                'end_time' => $slotEnd->format('H:i'),
            ];

            $current = $slotEnd;
        }

        return $slots;
    }

    /**
     * Book an appointment safely using a DB transaction and row-level locking
     * to prevent race conditions (double booking at the exact same second).
     */
    public function bookAppointment(User $actor, array $data): Appointment
    {
        $isStaff = $actor->can('patients.create');

        // Determine who the patient is
        if ($isStaff) {
            if (empty($data['patient_id'])) {
                throw new BusinessRuleException('The patient_id field is required when booking as staff.', 422);
            }

            $patient = User::find($data['patient_id']);
            if (! $patient || ! $patient->hasRole('patient')) {
                throw new BusinessRuleException('Selected user is not a valid patient.', 422);
            }
        } else {
            // Regular patients can only book for themselves
            $patient = $actor;

            // Rule: Restricted patients cannot self-book from the app
            if ($patient->isRestricted()) {
                throw new BusinessRuleException(
                    'Your account is restricted from self-booking until ' .
                    $patient->restricted_until->toDateTimeString() .
                    '. Please contact reception.',
                    403
                );
            }
        }

        $date = Carbon::parse($data['appointment_date'])->toDateString();
        $requestedStart = substr($data['start_time'], 0, 5); // HH:MM

        // Rule: Cannot book in the past
        $bookingDateTime = Carbon::parse($date . ' ' . $requestedStart);
        if ($bookingDateTime->isPast()) {
            throw new BusinessRuleException('You cannot book an appointment in the past.', 422);
        }

        // Run inside a transaction with lockForUpdate to prevent double booking
        return DB::transaction(function () use ($actor, $patient, $data, $date, $requestedStart, $isStaff) {
            // Lock the doctor row so concurrent bookings for this doctor wait in line
            $doctor = Doctor::where('id', $data['doctor_id'])->lockForUpdate()->first();

            if (! $doctor) {
                throw new BusinessRuleException('Doctor not found.', 404);
            }

            // Lock the patient row to prevent simultaneous self-overlapping bookings
            User::where('id', $patient->id)->lockForUpdate()->first();

            // Rule: Doctor must belong to the selected specialty
            $hasSpecialty = $doctor->specialties()
                ->where('specialties.id', $data['specialty_id'])
                ->exists();

            if (! $hasSpecialty) {
                throw new BusinessRuleException('This doctor does not belong to the selected specialty.', 422);
            }

            // Rule: Time must be inside the doctor's schedule and match a valid slot
            $dayOfWeek = Carbon::parse($date)->dayOfWeek;
            $schedule = $doctor->schedules()
                ->where('day_of_week', $dayOfWeek)
                ->first();

            if (! $schedule) {
                throw new BusinessRuleException('The selected time is outside the doctor\'s working hours or not a valid slot.', 422);
            }

            $validSlots = $this->generateScheduleSlots($schedule->start_time, $schedule->end_time, $doctor->slot_duration);
            $matchedSlot = collect($validSlots)->firstWhere('start_time', $requestedStart);

            if (! $matchedSlot) {
                throw new BusinessRuleException('The selected time is outside the doctor\'s working hours or not a valid slot.', 422);
            }

            $startTimeFull = $matchedSlot['start_time'] . ':00';
            $endTimeFull = $matchedSlot['end_time'] . ':00';

            // Rule: Prevent double booking for the same doctor at the same time
            $doctorConflict = Appointment::where('doctor_id', $doctor->id)
                ->whereDate('appointment_date', $date)
                ->whereIn('status', AppointmentStatus::blockingStatuses())
                ->where('start_time', '<', $endTimeFull)
                ->where('end_time', '>', $startTimeFull)
                ->exists();

            if ($doctorConflict) {
                throw new BusinessRuleException('This time slot is already booked for this doctor.', 409);
            }

            // Rule: Prevent a patient from booking two appointments at the same time
            $patientConflict = Appointment::where('patient_id', $patient->id)
                ->whereDate('appointment_date', $date)
                ->whereIn('status', AppointmentStatus::blockingStatuses())
                ->where('start_time', '<', $endTimeFull)
                ->where('end_time', '>', $startTimeFull)
                ->exists();

            if ($patientConflict) {
                throw new BusinessRuleException('You already have an appointment at this time.', 409);
            }

            // Create the appointment (staff bookings start confirmed; patient bookings start pending)
            return Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'specialty_id' => $data['specialty_id'],
                'booked_by' => $actor->id,
                'appointment_date' => $date,
                'start_time' => $startTimeFull,
                'end_time' => $endTimeFull,
                'status' => $isStaff ? AppointmentStatus::CONFIRMED : AppointmentStatus::PENDING,
            ]);
        });
    }

    /**
     * Cancel an appointment (enforcing the 6-hour rule on patients only).
     */
    public function cancelAppointment(User $actor, Appointment $appointment, ?string $reason = null): Appointment
    {
        $allowedFrom = [AppointmentStatus::PENDING, AppointmentStatus::CONFIRMED];

        if (! in_array($appointment->status, $allowedFrom, true)) {
            throw new BusinessRuleException(
                "Cannot change appointment status from {$appointment->status->value} to cancelled.",
                422
            );
        }

        // Receptionist & Admin (who have view-all) can cancel anytime; patients need >= 6 hours notice
        $isStaff = $actor->can('appointments.view-all');

        if (! $isStaff) {
            $appointmentStart = Carbon::parse(
                $appointment->appointment_date->format('Y-m-d') . ' ' . $appointment->start_time
            );

            // 6 hours = 360 minutes
            if (now()->diffInMinutes($appointmentStart, false) < 360) {
                throw new BusinessRuleException(
                    'You cannot cancel an appointment less than 6 hours before the start time. Please contact reception.',
                    422
                );
            }
        }

        $appointment->update([
            'status' => AppointmentStatus::CANCELLED,
            'cancelled_by' => $actor->id,
            'cancellation_reason' => $reason,
        ]);

        return $appointment->fresh();
    }

    /**
     * Confirm a pending appointment (Receptionist / Admin).
     */
    public function confirmAppointment(Appointment $appointment): Appointment
    {
        if ($appointment->status !== AppointmentStatus::PENDING) {
            throw new BusinessRuleException(
                "Cannot change appointment status from {$appointment->status->value} to confirmed.",
                422
            );
        }

        $appointment->update(['status' => AppointmentStatus::CONFIRMED]);

        return $appointment->fresh();
    }

    /**
     * Mark that the patient has arrived at the clinic (Receptionist / Admin).
     */
    public function markArrived(Appointment $appointment): Appointment
    {
        $allowedFrom = [AppointmentStatus::PENDING, AppointmentStatus::CONFIRMED];

        if (! in_array($appointment->status, $allowedFrom, true)) {
            throw new BusinessRuleException(
                "Cannot change appointment status from {$appointment->status->value} to arrived.",
                422
            );
        }

        $appointment->update(['status' => AppointmentStatus::ARRIVED]);

        return $appointment->fresh();
    }

    /**
     * Mark patient as no-show and automatically restrict them for 14 days
     * if they have 2 or more no-shows within the last 60 days.
     */
    public function markNoShow(Appointment $appointment): array
    {
        $allowedFrom = [AppointmentStatus::PENDING, AppointmentStatus::CONFIRMED];

        if (! in_array($appointment->status, $allowedFrom, true)) {
            throw new BusinessRuleException(
                "Cannot change appointment status from {$appointment->status->value} to no_show.",
                422
            );
        }

        return DB::transaction(function () use ($appointment) {
            $appointment->update(['status' => AppointmentStatus::NO_SHOW]);

            // Count patient's no-show appointments within the last 60 days
            $noShowCount = Appointment::where('patient_id', $appointment->patient_id)
                ->where('status', AppointmentStatus::NO_SHOW)
                ->whereDate('appointment_date', '>=', now()->subDays(60)->toDateString())
                ->count();

            $patientRestricted = false;

            if ($noShowCount >= 2) {
                $appointment->patient->update([
                    'restricted_until' => now()->addDays(14),
                ]);
                $patientRestricted = true;
            }

            return [
                'appointment' => $appointment->fresh(),
                'patient_restricted' => $patientRestricted,
            ];
        });
    }

    /**
     * Mark an arrived appointment as completed (Assigned Doctor / Admin).
     */
    public function completeAppointment(Appointment $appointment): Appointment
    {
        if ($appointment->status !== AppointmentStatus::ARRIVED) {
            throw new BusinessRuleException(
                "Cannot change appointment status from {$appointment->status->value} to completed.",
                422
            );
        }

        $appointment->update(['status' => AppointmentStatus::COMPLETED]);

        return $appointment->fresh();
    }
}