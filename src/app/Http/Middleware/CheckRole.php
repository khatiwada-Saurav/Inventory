<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Role-based access control middleware.
//
// Usage in routes:
//   ->middleware('role:admin')         — only admin or super_admin
//   ->middleware('role:super_admin')   — only super_admin
//
// How to use in routes/api.php:
//   Route::middleware(['auth:sanctum', 'tenant', 'role:admin'])->group(...)

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!in_array($request->user()->role, $roles)) {
            return response()->json([
                'message' => 'Forbidden. You do not have permission to access this resource.',
            ], 403);
        }

        return $next($request);
    }
}
