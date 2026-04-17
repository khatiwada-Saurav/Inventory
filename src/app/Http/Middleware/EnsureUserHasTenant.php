<?php

namespace App\Http\Middleware;

use App\Services\TenantDatabaseManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Runs on all protected tenant routes.
// Does two things:
//   1. Validates the user's tenant (exists + is active)
//   2. Switches the 'tenant' DB connection to point at the tenant's own database
//      so every Eloquent query on data models (Category, Product, Sale, etc.)
//      automatically hits the correct isolated database for this tenant.

class EnsureUserHasTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // super_admin has no tenant — they operate at the system level
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if (!$user->tenant_id) {
            return response()->json([
                'message'    => 'No tenant assigned to your account. Contact your administrator.',
                'error_type' => 'no_tenant',
            ], 403);
        }

        $tenant = $user->tenant;

        if (!$tenant || !$tenant->is_active) {
            return response()->json([
                'message'    => 'Your account has been deactivated. Contact the system administrator.',
                'error_type' => 'tenant_inactive',
            ], 403);
        }

        // Point the 'tenant' connection at this tenant's isolated database.
        // All models with $connection = 'tenant' will now query this database.
        TenantDatabaseManager::switchTo($tenant->database);

        return $next($request);
    }
}
