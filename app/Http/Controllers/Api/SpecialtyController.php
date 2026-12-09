<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Specialty\StoreSpecialtyRequest;
use App\Http\Requests\Specialty\UpdateSpecialtyRequest;
use App\Http\Resources\SpecialtyResource;
use App\Models\Specialty;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class SpecialtyController extends Controller
{
    use ApiResponse;

    /**
     * List all dental specialties with optional search.
     */
    public function index(Request $request)
    {
        $query = Specialty::withCount('doctors');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $specialties = $query->orderBy('name')->get();

        return $this->successResponse(
            SpecialtyResource::collection($specialties),
            'Specialties retrieved successfully.'
        );
    }

    /**
     * Create a new specialty.
     */
    public function store(StoreSpecialtyRequest $request)
    {
        $specialty = Specialty::create($request->validated());

        return $this->successResponse(
            new SpecialtyResource($specialty),
            'Specialty created successfully.',
            201
        );
    }

    /**
     * Show a single specialty.
     */
    public function show(Specialty $specialty)
    {
        $specialty->loadCount('doctors');

        return $this->successResponse(
            new SpecialtyResource($specialty),
            'Specialty retrieved successfully.'
        );
    }

    /**
     * Update an existing specialty.
     */
    public function update(UpdateSpecialtyRequest $request, Specialty $specialty)
    {
        $specialty->update($request->validated());

        return $this->successResponse(
            new SpecialtyResource($specialty),
            'Specialty updated successfully.'
        );
    }

    /**
     * Delete a specialty.
     */
    public function destroy(Specialty $specialty)
    {
        $specialty->delete();

        return $this->successResponse(null, 'Specialty deleted successfully.');
    }
}