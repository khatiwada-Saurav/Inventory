<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // POST /api/login
    // Body: { "email": "admin@inventory.com", "password": "password123" }
    public function login(Request $request): JsonResponse
    {
        // validate() automatically returns 422 with errors if validation fails
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        // Auth::attempt() checks email + password against the database
        // It also hashes the password and compares (never store plain text!)
        if (!Auth::attempt($request->only('email', 'password'))) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $user = Auth::user();

        // Check if the user's tenant has been deactivated by a super_admin
        if ($user->tenant_id && (!$user->tenant || !$user->tenant->is_active)) {
            throw ValidationException::withMessages([
                'email' => ['Your account has been deactivated. Please contact the system administrator.'],
            ]);
        }

        // Delete any existing tokens so only one active session at a time
        $user->tokens()->delete();

        // Create a new API token — this is what the frontend stores and sends
        // in the "Authorization: Bearer <token>" header for all future requests
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token'   => $token,
            'user'    => [
                'id'          => $user->id,
                'name'        => $user->name,
                'email'       => $user->email,
                'role'        => $user->role,
                'tenant_id'   => $user->tenant_id,
                'tenant_name' => $user->tenant?->name,
                'tenant_slug' => $user->tenant?->slug,
            ],
        ]);
    }

    // POST /api/logout
    // Header: Authorization: Bearer <token>
    public function logout(Request $request): JsonResponse
    {
        // Delete only the current token (the one used to make this request)
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    // GET /api/me — returns the currently authenticated user's info
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('tenant');

        return response()->json([
            'id'          => $user->id,
            'name'        => $user->name,
            'email'       => $user->email,
            'role'        => $user->role,
            'tenant_id'   => $user->tenant_id,
            'tenant_name' => $user->tenant?->name,
            'tenant_slug' => $user->tenant?->slug,
        ]);
    }

    // POST /api/change-password
    // Body: { "current_password": "...", "new_password": "...", "new_password_confirmation": "..." }
    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password'          => 'required|string',
            'new_password'              => 'required|string|min:8|confirmed', // confirmed = must have new_password_confirmation field
        ]);

        $user = $request->user();

        // Check that the "current_password" they entered is correct
        if (!Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        // Hash::make() securely hashes the new password before saving
        $user->update(['password' => Hash::make($request->new_password)]);

        // Revoke all tokens so they must login again with the new password
        $user->tokens()->delete();

        return response()->json(['message' => 'Password changed successfully. Please log in again.']);
    }
}
