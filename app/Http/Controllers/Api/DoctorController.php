<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doctor\StoreDoctorRequest;
use App\Http\Requests\Doctor\SyncSpecialtiesRequest;
use App\Http\Requests\Doctor\UpdateDoctorRequest;
use App\Http\Requests\Doctor\UpdateScheduleRequest;
use App\Http\Resources\DoctorResource;
use App\Models\Doctor;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DoctorController extends Controller
{
    use ApiResponse;

    /**
     * List all doctors with optional specialty filter and name search.
     */
    public function index(Request $request)
    {
        // Eager load relationships to avoid N+1 query issues
        $query = Doctor::with(['user', 'specialties', 'schedules']);

        if ($request->filled('specialty_id')) {
            $query->whereHas('specialties', function ($q) use ($request) {
                $q->where('specialties.id', $request->specialty_id);
            });
        }

        if ($request->filled('search')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%');
            });
        }

        $doctors = $query->get();

        return $this->successResponse(
            DoctorResource::collection($doctors),
            'Doctors retrieved successfully.'
        );
    }

    /**
     * Show a single doctor with specialties and weekly schedule.
     */
    public function show(Doctor $doctor)
    {
        $doctor->load(['user', 'specialties', 'schedules']);

        return $this->successResponse(
            new DoctorResource($doctor),
            'Doctor retrieved successfully.'
        );
    }

    /**
     * Create a new doctor account, profile, and attach specialties.
     */
    public function store(StoreDoctorRequest $request)
    {
        $doctor = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => $request->password,
            ]);

            $user->assignRole('doctor');

            $doctor = Doctor::create([
                'user_id' => $user->id,
                'slot_duration' => $request->slot_duration,
                'bio' => $request->bio,
            ]);

            $doctor->specialties()->sync($request->specialty_ids);

            return $doctor;
        });

        $doctor->load(['user', 'specialties', 'schedules']);

        return $this->successResponse(
            new DoctorResource($doctor),
            'Doctor created successfully.',
            201
        );
    }

    /**
     * Update doctor user details, profile, and optionally specialties.
     */
    public function update(UpdateDoctorRequest $request, Doctor $doctor)
    {
        DB::transaction(function () use ($request, $doctor) {
            $userData = $request->only(['name', 'email', 'phone']);
            if (! empty($userData)) {
                $doctor->user->update($userData);
            }

            $doctorData = $request->only(['slot_duration', 'bio']);
            if (! empty($doctorData)) {
                $doctor->update($doctorData);
            }

            if ($request->has('specialty_ids')) {
                $doctor->specialties()->sync($request->specialty_ids);
            }
        });

        $doctor->load(['user', 'specialties', 'schedules']);

        return $this->successResponse(
            new DoctorResource($doctor),
            'Doctor updated successfully.'
        );
    }

    /**
     * Delete a doctor and their user account.
     */
    public function destroy(Doctor $doctor)
    {
        // Deleting the user cascades and deletes the doctor record
        $doctor->user->delete();

        return $this->successResponse(null, 'Doctor deleted successfully.');
    }

    /**
     * Attach or sync specialties for a doctor.
     */
    public function syncSpecialties(SyncSpecialtiesRequest $request, Doctor $doctor)
    {
        $doctor->specialties()->sync($request->specialty_ids);
        $doctor->load(['user', 'specialties', 'schedules']);

        return $this->successResponse(
            new DoctorResource($doctor),
            'Doctor specialties updated successfully.'
        );
    }

    /**
     * Set or replace a doctor's weekly working schedule and optional slot duration.
     */
    public function updateSchedule(UpdateScheduleRequest $request, Doctor $doctor)
    {
        DB::transaction(function () use ($request, $doctor) {
            if ($request->filled('slot_duration')) {
                $doctor->update(['slot_duration' => $request->slot_duration]);
            }

            // Replace old schedule rows with the new weekly schedule
            $doctor->schedules()->delete();

            foreach ($request->schedules as $schedule) {
                $doctor->schedules()->create([
                    'day_of_week' => $schedule['day_of_week'],
                    'start_time' => $schedule['start_time'],
                    'end_time' => $schedule['end_time'],
                ]);
            }
        });

        $doctor->load(['user', 'specialties', 'schedules']);

        return $this->successResponse(
            new DoctorResource($doctor),
            'Doctor schedule updated successfully.'
        );
    }
}