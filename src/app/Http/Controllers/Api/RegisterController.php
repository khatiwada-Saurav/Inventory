<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantDatabaseManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Public endpoint — no auth required.
// Self-service registration: creates a tenant, admin user, and their isolated database.

class RegisterController extends Controller
{
    // POST /api/register
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'shop_name'             => 'required|string|max:255',
            'name'                  => 'required|string|max:255',
            'email'                 => 'required|email|unique:users,email',
            'password'              => 'required|string|min:8|confirmed',
        ]);

        $slug  = Str::slug($request->shop_name);
        $base  = $slug;
        $count = 1;
        while (Tenant::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $count++;
        }

        $dbName = TenantDatabaseManager::databaseName($slug);

        // Step 1: Create tenant + admin user in central DB (atomic)
        $result = DB::transaction(function () use ($request, $slug, $dbName) {
            $tenant = Tenant::create([
                'name'      => $request->shop_name,
                'slug'      => $slug,
                'database'  => $dbName,
                'is_active' => true,
            ]);

            $user = User::create([
                'tenant_id' => $tenant->id,
                'role'      => 'admin',
                'name'      => $request->name,
                'email'     => $request->email,
                'password'  => Hash::make($request->password),
            ]);

            // Issue auth token immediately so the user is logged in after registration
            $token = $user->createToken('auth_token')->plainTextToken;

            return ['tenant' => $tenant, 'user' => $user, 'token' => $token];
        });

        // Step 2: Create isolated database + run tenant migrations
        TenantDatabaseManager::createAndMigrate($dbName);

        // Step 3: Seed default settings in the new tenant database
        Setting::create([
            'shop_name'        => $result['tenant']->name,
            'default_vat_rate' => 13.00,
            'currency_symbol'  => 'Rs.',
            'invoice_prefix'   => 'INV',
            'purchase_prefix'  => 'PO',
        ]);

        return response()->json([
            'message' => 'Account created successfully. Welcome to InventoryPro!',
            'token'   => $result['token'],
            'user'    => [
                'id'          => $result['user']->id,
                'name'        => $result['user']->name,
                'email'       => $result['user']->email,
                'role'        => $result['user']->role,
                'tenant_id'   => $result['tenant']->id,
                'tenant_name' => $result['tenant']->name,
                'tenant_slug' => $result['tenant']->slug,
            ],
        ], 201);
    }
}
