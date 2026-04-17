<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\TenantController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\EsewaController;
use App\Http\Controllers\Api\KhaltiController;
use App\Http\Controllers\Api\FonepayController;

// ─── Public Routes (no token needed) ────────────────────────────────────────
Route::post('/login',          [AuthController::class,  'login']);
Route::post('/register',       [RegisterController::class, 'register']);
Route::post('/forgot-password', [PasswordController::class, 'forgotPassword']);
Route::post('/reset-password',  [PasswordController::class, 'resetPassword']);

// ─── Group 1: All authenticated tenant users (admin + staff) ─────────────────
// 'tenant' middleware checks the user has an active tenant assigned.
// The TenantScope global scope on models automatically filters data by tenant_id.
Route::middleware(['auth:sanctum', 'tenant', 'bindings'])->group(function () {

    // Auth
    Route::post('/logout',          [AuthController::class, 'logout']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::get('/me',               [AuthController::class, 'me']);

    // Dashboard (read-only stats)
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Settings — everyone can READ their shop settings
    Route::get('/settings', [SettingController::class, 'show']);

    // Categories — everyone can read
    Route::get('/categories',        [CategoryController::class, 'index']);
    Route::get('/categories/{category}', [CategoryController::class, 'show']);

    // Suppliers — everyone can read
    Route::get('/suppliers',         [SupplierController::class, 'index']);
    Route::get('/suppliers/{supplier}', [SupplierController::class, 'show']);

    // Products — everyone can read
    Route::get('/products',          [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show']);

    // Purchases — everyone can read
    Route::get('/purchases',         [PurchaseController::class, 'index']);
    Route::get('/purchases/{purchase}', [PurchaseController::class, 'show']);

    // Sales — everyone can read AND staff can create sales
    Route::get('/sales',             [SaleController::class, 'index']);
    Route::get('/sales/{sale}',      [SaleController::class, 'show']);
    Route::post('/sales',            [SaleController::class, 'store']);

    // eSewa payment — initiate creates a pending sale; verify confirms it after redirect;
    // status is polled by the QR modal to detect payment without a page redirect
    Route::post('/esewa/initiate',        [EsewaController::class, 'initiate']);
    Route::post('/esewa/verify',          [EsewaController::class, 'verify']);
    Route::get('/esewa/status/{sale}',    [EsewaController::class, 'status']);

    // Khalti payment — same pattern as eSewa but uses server-to-server API calls
    // instead of HMAC-signed form params; amount is in paisa (NPR × 100)
    Route::post('/khalti/initiate',       [KhaltiController::class, 'initiate']);
    Route::post('/khalti/verify',         [KhaltiController::class, 'verify']);
    Route::get('/khalti/status/{sale}',   [KhaltiController::class, 'status']);

    // Fonepay — HMAC-SHA512 signed GET redirect; no external API call to initiate;
    // status is set when the return page posts back to /fonepay/verify
    Route::post('/fonepay/initiate',      [FonepayController::class, 'initiate']);
    Route::post('/fonepay/verify',        [FonepayController::class, 'verify']);
    Route::get('/fonepay/status/{sale}',  [FonepayController::class, 'status']);

    // Invoice PDF — everyone can view
    Route::get('/sales/{sale}/invoice',          [InvoiceController::class, 'show']);
    Route::get('/sales/{sale}/invoice/download', [InvoiceController::class, 'download']);

    // Reports — everyone can view
    Route::get('/reports/daily',     [ReportController::class, 'daily']);
    Route::get('/reports/monthly',   [ReportController::class, 'monthly']);
    Route::get('/reports/products',  [ReportController::class, 'products']);
    Route::get('/reports/low-stock', [ReportController::class, 'lowStock']);
    Route::get('/reports/profit',    [ReportController::class, 'profit']);
});

// ─── Group 2: Admin-only routes (within a tenant) ────────────────────────────
// 'role:admin' allows both 'admin' and 'super_admin' roles.
// Staff cannot write data — they can only read and create sales.
Route::middleware(['auth:sanctum', 'tenant', 'role:admin', 'bindings'])->group(function () {

    // Settings write
    Route::put('/settings',       [SettingController::class, 'update']);
    Route::post('/settings/logo', [SettingController::class, 'uploadLogo']);

    // Categories write
    Route::post('/categories',            [CategoryController::class, 'store']);
    Route::put('/categories/{category}',  [CategoryController::class, 'update']);
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

    // Suppliers write
    Route::post('/suppliers',            [SupplierController::class, 'store']);
    Route::put('/suppliers/{supplier}',  [SupplierController::class, 'update']);
    Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy']);

    // Products write
    Route::post('/products',             [ProductController::class, 'store']);
    Route::put('/products/{product}',    [ProductController::class, 'update']);
    Route::delete('/products/{product}', [ProductController::class, 'destroy']);
    Route::post('/products/{product}/image', [ProductController::class, 'uploadImage']);

    // Purchases write
    Route::post('/purchases',              [PurchaseController::class, 'store']);
    Route::put('/purchases/{purchase}',    [PurchaseController::class, 'update']);
    Route::delete('/purchases/{purchase}', [PurchaseController::class, 'destroy']);

    // Sales write (admin can edit/delete)
    Route::put('/sales/{sale}',    [SaleController::class, 'update']);
    Route::delete('/sales/{sale}', [SaleController::class, 'destroy']);

    // Staff management — admin manages their own team
    Route::get('/users',           [UserController::class, 'index']);
    Route::post('/users',          [UserController::class, 'store']);
    Route::put('/users/{user}',    [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
});

// ─── Group 3: Super-admin only ───────────────────────────────────────────────
// 'role:super_admin' — only the system-wide admin can hit these routes.
// No 'tenant' middleware here because super_admin has no tenant.
// Prefixed with /super to clearly separate from tenant-scoped routes.
Route::middleware(['auth:sanctum', 'role:super_admin', 'bindings'])->prefix('super')->group(function () {
    Route::apiResource('tenants', TenantController::class);
    Route::post('tenants/{tenant}/users',   [TenantController::class, 'createUser']);
    Route::get('tenants/{tenant}/stats',    [TenantController::class, 'stats']);
    Route::patch('tenants/{tenant}/toggle', [TenantController::class, 'toggleActive']);
});
