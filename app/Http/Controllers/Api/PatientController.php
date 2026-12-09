<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Patient\StorePatientRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    use ApiResponse;

    /**
     * List all patients with optional search by name or phone.
     */
    public function index(Request $request)
    {
        $query = User::role('patient');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('phone', 'like', '%' . $search . '%');
            });
        }

        if ($request->boolean('restricted')) {
            $query->where('restricted_until', '>', now());
        }

        $patients = $query->orderBy('name')->get();

        return $this->successResponse(
            UserResource::collection($patients),
            'Patients retrieved successfully.'
        );
    }

    /**
     * Register a new patient account by reception or admin.
     */
    public function store(StorePatientRequest $request)
    {
        $data = $request->validated();

        // Set a default password if reception did not enter one (matches our analysis assumption)
        $data['password'] = $data['password'] ?? 'password123';

        $patient = User::create($data);
        $patient->assignRole('patient');

        return $this->successResponse(
            new UserResource($patient),
            'Patient account created successfully.',
            201
        );
    }

    /**
     * Remove the self-booking restriction from a restricted patient (Admin only).
     */
    public function unrestrict(User $user)
    {
        if (! $user->hasRole('patient')) {
            return $this->errorResponse('This user is not a patient.', 422);
        }

        if (! $user->isRestricted()) {
            return $this->errorResponse('This patient is not currently restricted.', 422);
        }

        $user->update([
            'restricted_until' => null,
        ]);

        return $this->successResponse(
            new UserResource($user),
            'Patient restriction removed successfully.'
        );
    }
}