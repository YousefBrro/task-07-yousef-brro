<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * Register a new patient account and return a JWT token.
     */
    public function register(RegisterRequest $request)
    {
        $user = User::create($request->validated());

        // Every self-registered user gets the patient role
        $user->assignRole('patient');

        $token = auth('api')->login($user);

        return $this->successResponse([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user' => new UserResource($user),
        ], 'Patient registered successfully.', 201);
    }

    /**
     * Authenticate user and return a JWT token.
     */
    public function login(LoginRequest $request)
    {
        $credentials = $request->only('email', 'password');

        if (! $token = auth('api')->attempt($credentials)) {
            return $this->errorResponse('Invalid email or password.', 401);
        }

        return $this->successResponse([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user' => new UserResource(auth('api')->user()),
        ], 'Logged in successfully.');
    }

    /**
     * Get the currently authenticated user with roles and permissions.
     */
    public function me()
    {
        return $this->successResponse(
            new UserResource(auth('api')->user()),
            'User profile retrieved successfully.'
        );
    }

    /**
     * Log the user out and invalidate the JWT token.
     */
    public function logout()
    {
        auth('api')->logout();

        return $this->successResponse(null, 'Logged out successfully.');
    }
}