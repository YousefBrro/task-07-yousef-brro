<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Appointment\CancelAppointmentRequest;
use App\Http\Requests\Appointment\StoreAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\AppointmentService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AppointmentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private AppointmentService $appointmentService
    ) {}

    /**
     * Get available time slots for a specific doctor on a given date.
     */
    public function availableSlots(Request $request, Doctor $doctor)
    {
        $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $slots = $this->appointmentService->getAvailableSlots($doctor, $request->date);

        return $this->successResponse([
            'doctor_id' => $doctor->id,
            'doctor_name' => $doctor->user->name,
            'date' => $request->date,
            'slot_duration' => $doctor->slot_duration,
            'available_slots' => $slots,
        ], 'Available time slots retrieved successfully.');
    }

    /**
     * List all clinic appointments with optional filters (Admin & Receptionist).
     */
    public function index(Request $request)
    {
        $query = Appointment::with(['patient', 'doctor.user', 'specialty']);

        if ($request->filled('date')) {
            $query->whereDate('appointment_date', $request->date);
        }

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        if ($request->filled('patient_id')) {
            $query->where('patient_id', $request->patient_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $appointments = $query
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->get();

        return $this->successResponse(
            AppointmentResource::collection($appointments),
            'Appointments retrieved successfully.'
        );
    }

    /**
     * List the authenticated user's own appointments (Doctor or Patient).
     * Supports ?type=upcoming or ?type=past and ?status=...
     */
    public function myAppointments(Request $request)
    {
        $user = auth('api')->user();
        $query = Appointment::with(['patient', 'doctor.user', 'specialty']);

        if ($user->doctor) {
            $query->where('doctor_id', $user->doctor->id);
        } else {
            $query->where('patient_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->type === 'upcoming') {
            $nowTime = now()->format('H:i:s');
            $query->where(function ($q) use ($nowTime) {
                $q->whereDate('appointment_date', '>', today())
                  ->orWhere(function ($q2) use ($nowTime) {
                      $q2->whereDate('appointment_date', today())
                         ->whereTime('start_time', '>=', $nowTime);
                  });
            });
        } elseif ($request->type === 'past') {
            $nowTime = now()->format('H:i:s');
            $query->where(function ($q) use ($nowTime) {
                $q->whereDate('appointment_date', '<', today())
                  ->orWhere(function ($q2) use ($nowTime) {
                      $q2->whereDate('appointment_date', today())
                         ->whereTime('start_time', '<', $nowTime);
                  });
            });
        }

        $appointments = $query
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->get();

        return $this->successResponse(
            AppointmentResource::collection($appointments),
            'Your appointments retrieved successfully.'
        );
    }

    /**
     * Show a single appointment (enforcing ownership via AppointmentPolicy).
     */
    public function show(Appointment $appointment)
    {
        Gate::authorize('view', $appointment);

        $relations = ['patient', 'doctor.user', 'specialty'];

        // Only load medical record if the user is allowed to view it (never for receptionists)
        $user = auth('api')->user();
        if ($user->can('medical-records.view')) {
            $isPatientViewingIncomplete = $user->id === $appointment->patient_id
                && ! $user->can('appointments.view-all')
                && $appointment->status !== AppointmentStatus::COMPLETED;

            if (! $isPatientViewingIncomplete) {
                $relations[] = 'medicalRecord';
            }
        }

        $appointment->load($relations);

        return $this->successResponse(
            new AppointmentResource($appointment),
            'Appointment retrieved successfully.'
        );
    }

    /**
     * Book a new appointment safely.
     */
    public function store(StoreAppointmentRequest $request)
    {
        $appointment = $this->appointmentService->bookAppointment(
            auth('api')->user(),
            $request->validated()
        );

        $appointment->load(['patient', 'doctor.user', 'specialty']);

        return $this->successResponse(
            new AppointmentResource($appointment),
            'Appointment booked successfully.',
            201
        );
    }

    /**
     * Confirm a pending appointment (Receptionist / Admin).
     */
    public function confirm(Appointment $appointment)
    {
        $appointment = $this->appointmentService->confirmAppointment($appointment);
        $appointment->load(['patient', 'doctor.user', 'specialty']);

        return $this->successResponse(
            new AppointmentResource($appointment),
            'Appointment confirmed successfully.'
        );
    }

    /**
     * Cancel an appointment (Policy checks ownership, Service checks 6-hour rule).
     */
    public function cancel(CancelAppointmentRequest $request, Appointment $appointment)
    {
        Gate::authorize('cancel', $appointment);

        $appointment = $this->appointmentService->cancelAppointment(
            auth('api')->user(),
            $appointment,
            $request->cancellation_reason
        );

        $appointment->load(['patient', 'doctor.user', 'specialty']);

        return $this->successResponse(
            new AppointmentResource($appointment),
            'Appointment cancelled successfully.'
        );
    }

    /**
     * Mark patient as arrived at the clinic (Receptionist / Admin).
     */
    public function arrive(Appointment $appointment)
    {
        $appointment = $this->appointmentService->markArrived($appointment);
        $appointment->load(['patient', 'doctor.user', 'specialty']);

        return $this->successResponse(
            new AppointmentResource($appointment),
            'Patient marked as arrived.'
        );
    }

    /**
     * Mark patient as no-show and apply 14-day restriction if they hit 2 no-shows in 60 days.
     */
    public function noShow(Appointment $appointment)
    {
        $result = $this->appointmentService->markNoShow($appointment);
        $result['appointment']->load(['patient', 'doctor.user', 'specialty']);

        $message = $result['patient_restricted']
            ? 'Appointment marked as no-show. Patient has been restricted for 14 days.'
            : 'Appointment marked as no-show.';

        return $this->successResponse(
            new AppointmentResource($result['appointment']),
            $message
        );
    }

    /**
     * Mark an arrived appointment as completed (Assigned Doctor / Admin).
     */
    public function complete(Appointment $appointment)
    {
        Gate::authorize('complete', $appointment);

        $appointment = $this->appointmentService->completeAppointment($appointment);
        $appointment->load(['patient', 'doctor.user', 'specialty']);

        return $this->successResponse(
            new AppointmentResource($appointment),
            'Appointment marked as completed.'
        );
    }
}