<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\MedicalRecord\StoreMedicalRecordRequest;
use App\Http\Requests\MedicalRecord\UpdateMedicalRecordRequest;
use App\Http\Resources\MedicalRecordResource;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MedicalRecordController extends Controller
{
    use ApiResponse;

    /**
     * List medical records based on the authenticated user's role:
     * - Admin: all records (with optional filters)
     * - Doctor: records for their own appointments only
     * - Patient: their own records for completed appointments only
     */
    public function index(Request $request)
    {
        $user = auth('api')->user();
        $query = MedicalRecord::with(['doctor.user', 'patient', 'appointment']);

        if ($user->can('appointments.view-all')) {
            // Admin can filter by patient or doctor
            if ($request->filled('patient_id')) {
                $query->where('patient_id', $request->patient_id);
            }
            if ($request->filled('doctor_id')) {
                $query->where('doctor_id', $request->doctor_id);
            }
        } elseif ($user->doctor) {
            // Doctor sees only records they wrote for their appointments
            $query->where('doctor_id', $user->doctor->id);
        } else {
            // Patient sees only their own records after the appointment is completed
            $query->where('patient_id', $user->id)
                ->whereHas('appointment', function ($q) {
                    $q->where('status', AppointmentStatus::COMPLETED->value);
                });
        }

        $records = $query->latest()->get();

        return $this->successResponse(
            MedicalRecordResource::collection($records),
            'Medical records retrieved successfully.'
        );
    }

    /**
     * Show a single medical record (ownership & completion checked by MedicalRecordPolicy).
     */
    public function show(MedicalRecord $medicalRecord)
    {
        Gate::authorize('view', $medicalRecord);

        $medicalRecord->load(['doctor.user', 'patient']);

        return $this->successResponse(
            new MedicalRecordResource($medicalRecord),
            'Medical record retrieved successfully.'
        );
    }

    /**
     * Create a medical record for an appointment (Assigned Doctor only, after arrival).
     */
    public function store(StoreMedicalRecordRequest $request, Appointment $appointment)
    {
        Gate::authorize('create', [MedicalRecord::class, $appointment]);

        // Rule: Can only add a medical record when appointment is arrived or completed
        $allowedStatuses = [AppointmentStatus::ARRIVED, AppointmentStatus::COMPLETED];
        if (! in_array($appointment->status, $allowedStatuses, true)) {
            return $this->errorResponse(
                'Medical record can only be created after the patient has arrived.',
                422
            );
        }

        // Prevent duplicate medical record for the same appointment
        if ($appointment->medicalRecord()->exists()) {
            return $this->errorResponse(
                'A medical record already exists for this appointment.',
                409
            );
        }

        $medicalRecord = MedicalRecord::create([
            'appointment_id' => $appointment->id,
            'doctor_id' => $appointment->doctor_id,
            'patient_id' => $appointment->patient_id,
            ...$request->validated(),
        ]);

        $medicalRecord->load(['doctor.user', 'patient']);

        return $this->successResponse(
            new MedicalRecordResource($medicalRecord),
            'Medical record created successfully.',
            201
        );
    }

    /**
     * Update an existing medical record (Assigned Doctor only).
     */
    public function update(UpdateMedicalRecordRequest $request, MedicalRecord $medicalRecord)
    {
        Gate::authorize('update', $medicalRecord);

        $medicalRecord->update($request->validated());
        $medicalRecord->load(['doctor.user', 'patient']);

        return $this->successResponse(
            new MedicalRecordResource($medicalRecord),
            'Medical record updated successfully.'
        );
    }
}