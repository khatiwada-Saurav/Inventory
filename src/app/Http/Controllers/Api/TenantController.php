<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\UserInvitationMail;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantDatabaseManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class TenantController extends Controller
{
    // GET /api/super/tenants
    public function index(): JsonResponse
    {
        return response()->json(Tenant::withCount('users')->orderBy('name')->get());
    }

    // POST /api/super/tenants — create tenant + admin user + their isolated database
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'tenant_name'    => 'required|string|max:255',
            'admin_name'     => 'required|string|max:255',
            'admin_email'    => 'required|email|unique:users,email',
            'admin_password' => 'required|string|min:8',
        ]);

        $slug   = Str::slug($request->tenant_name);
        $base   = $slug;
        $count  = 1;
        while (Tenant::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $count++;
        }

        $dbName = TenantDatabaseManager::databaseName($slug);

        // Step 1: Create tenant + admin user in central DB (atomic)
        $result = DB::transaction(function () use ($request, $slug, $dbName) {
            $tenant = Tenant::create([
                'name'      => $request->tenant_name,
                'slug'      => $slug,
                'database'  => $dbName,
                'is_active' => true,
            ]);

            $user = User::create([
                'tenant_id' => $tenant->id,
                'role'      => 'admin',
                'name'      => $request->admin_name,
                'email'     => $request->admin_email,
                'password'  => Hash::make($request->admin_password),
            ]);

            return ['tenant' => $tenant, 'user' => $user];
        });

        // Step 2: Create isolated database + run tenant migrations
        TenantDatabaseManager::createAndMigrate($dbName);

        // Step 3: Seed default settings in the new tenant database
        // (tenant connection is now pointing at $dbName after createAndMigrate)
        Setting::create([
            'shop_name'        => $result['tenant']->name,
            'default_vat_rate' => 13.00,
            'currency_symbol'  => 'Rs.',
            'invoice_prefix'   => 'INV',
            'purchase_prefix'  => 'PO',
        ]);

        // Step 4: Send invitation email
        Mail::to($result['user']->email)->send(new UserInvitationMail(
            recipientName:     $result['user']->name,
            shopName:          $result['tenant']->name,
            email:             $result['user']->email,
            temporaryPassword: $request->admin_password,
            role:              'admin',
            loginUrl:          env('FRONTEND_URL', 'http://localhost:3000') . '/login',
        ));

        return response()->json(['tenant' => $result['tenant'], 'user' => $result['user']], 201);
    }

    // GET /api/super/tenants/{tenant}
    public function show(Tenant $tenant): JsonResponse
    {
        return response()->json($tenant->load('users'));
    }

    // PUT /api/super/tenants/{tenant}
    public function update(Request $request, Tenant $tenant): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:255']);
        $tenant->update(['name' => $request->name]);
        return response()->json($tenant);
    }

    // DELETE /api/super/tenants/{tenant}
    // Drops the tenant's isolated database entirely, then removes the central DB records.
    public function destroy(Tenant $tenant): JsonResponse
    {
        if ($tenant->database) {
            DB::statement("DROP DATABASE IF EXISTS `{$tenant->database}`");
        }
        $tenant->delete(); // cascades to users in central DB

        return response()->json(['message' => "Tenant '{$tenant->name}' and all their data deleted."]);
    }

    // POST /api/super/tenants/{tenant}/users — add a user to an existing tenant
    public function createUser(Request $request, Tenant $tenant): JsonResponse
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role'     => 'required|in:admin,staff',
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'role'      => $request->role,
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => Hash::make($request->password),
        ]);

        Mail::to($user->email)->send(new UserInvitationMail(
            recipientName:     $user->name,
            shopName:          $tenant->name,
            email:             $user->email,
            temporaryPassword: $request->password,
            role:              $user->role,
            loginUrl:          env('FRONTEND_URL', 'http://localhost:3000') . '/login',
        ));

        return response()->json($user, 201);
    }

    // GET /api/super/tenants/{tenant}/stats
    public function stats(Tenant $tenant): JsonResponse
    {
        // Switch to the tenant's database to query their data
        TenantDatabaseManager::switchTo($tenant->database);

        return response()->json([
            'tenant'        => $tenant->name,
            'products'      => \App\Models\Product::count(),
            'sales'         => \App\Models\Sale::count(),
            'purchases'     => \App\Models\Purchase::count(),
            'total_revenue' => round(\App\Models\Sale::sum('total_amount'), 2),
        ]);
    }

    // PATCH /api/super/tenants/{tenant}/toggle
    public function toggleActive(Tenant $tenant): JsonResponse
    {
        $tenant->update(['is_active' => !$tenant->is_active]);
        $status = $tenant->is_active ? 'activated' : 'deactivated';

        return response()->json([
            'message'   => "Tenant '{$tenant->name}' has been {$status}.",
            'is_active' => $tenant->is_active,
        ]);
    }
}
