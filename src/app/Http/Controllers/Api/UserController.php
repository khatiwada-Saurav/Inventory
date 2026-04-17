<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\UserInvitationMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

// Tenant admin manages staff within their own tenant.
// Only accessible with 'role:admin' middleware (set in routes/api.php).
//
// Note: User model does NOT use BelongsToTenant global scope because
// super_admin has no tenant_id. So we manually scope by tenant_id here.

class UserController extends Controller
{
    // GET /api/users — list all staff in the current tenant
    public function index(Request $request): JsonResponse
    {
        $users = User::where('tenant_id', $request->user()->tenant_id)
                     ->select('id', 'name', 'email', 'role', 'created_at')
                     ->orderBy('name')
                     ->get();

        return response()->json($users);
    }

    // POST /api/users — create a staff member in the current tenant
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role'     => 'required|in:admin,staff',
        ]);

        // Admin can only create users within their own tenant
        $user = User::create([
            'tenant_id' => $request->user()->tenant_id,
            'role'      => $request->role,
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => Hash::make($request->password),
        ]);

        // Send invitation email with login credentials
        Mail::to($user->email)->send(new UserInvitationMail(
            recipientName:     $user->name,
            shopName:          $request->user()->tenant->name,
            email:             $user->email,
            temporaryPassword: $request->password,
            role:              $user->role,
            loginUrl:          env('FRONTEND_URL', 'http://localhost:3000') . '/login',
        ));

        return response()->json(
            $user->only('id', 'name', 'email', 'role', 'created_at'),
            201
        );
    }

    // PUT /api/users/{user} — update a staff member's name, role
    public function update(Request $request, User $user): JsonResponse
    {
        // Ensure admin can only update users within their own tenant
        if ($user->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'role' => 'required|in:admin,staff',
        ]);

        $user->update($request->only('name', 'role'));

        return response()->json($user->only('id', 'name', 'email', 'role', 'created_at'));
    }

    // DELETE /api/users/{user}
    public function destroy(Request $request, User $user): JsonResponse
    {
        // Ensure admin can only delete users within their own tenant
        if ($user->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        // Prevent admin from deleting themselves
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        $user->delete();

        return response()->json(['message' => 'User removed successfully.']);
    }
}
