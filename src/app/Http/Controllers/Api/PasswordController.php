<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

// Public endpoints — no auth required.
// Uses Laravel's built-in password_reset_tokens table.

class PasswordController extends Controller
{
    // POST /api/forgot-password
    // Accepts an email, generates a reset token, and sends a custom email.
    // Always returns 200 to prevent email enumeration attacks.
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        // Only send if the user exists — but always respond with the same message
        if ($user) {
            $token    = Password::broker()->createToken($user);
            $resetUrl = env('FRONTEND_URL', 'http://localhost:3000')
                      . '/reset-password?token=' . $token
                      . '&email=' . urlencode($user->email);

            Mail::to($user->email)->send(new PasswordResetMail(
                recipientName: $user->name,
                email:         $user->email,
                resetUrl:      $resetUrl,
            ));
        }

        return response()->json([
            'message' => 'If that email address exists in our system, we\'ve sent a password reset link.',
        ]);
    }

    // POST /api/reset-password
    // Validates the token and resets the password.
    // Revokes all existing tokens so other sessions are logged out.
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token'                 => 'required|string',
            'email'                 => 'required|email',
            'password'              => 'required|string|min:8|confirmed',
        ]);

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->password          = Hash::make($password);
                $user->remember_token    = Str::random(60);
                $user->save();

                // Revoke all Sanctum tokens — forces re-login on all devices
                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json(['message' => 'Your password has been reset. Please sign in with your new password.']);
        }

        // Password::INVALID_TOKEN or Password::INVALID_USER
        return response()->json(['message' => 'This password reset link is invalid or has expired.'], 422);
    }
}
