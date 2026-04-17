<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// Responsible for the full lifecycle of a tenant's isolated database:
//   1. Generating a safe database name from the tenant's slug
//   2. Creating the database in MySQL
//   3. Running tenant-specific migrations on that database
//   4. Switching the 'tenant' connection to a specific database per-request
//
// Central database (inventory_db):  tenants, users, personal_access_tokens
// Tenant databases (per shop):      categories, suppliers, products, sales, etc.

class TenantDatabaseManager
{
    // Convert a slug like "ramesh-store" → "inventory_tenant_ramesh_store"
    // Hyphens become underscores because MySQL database names cannot contain hyphens.
    public static function databaseName(string $slug): string
    {
        return 'inventory_tenant_' . str_replace('-', '_', $slug);
    }

    // Create the tenant database and run all tenant migrations on it.
    // Called once when a new tenant is registered or created by super_admin.
    public static function createAndMigrate(string $database): void
    {
        // CREATE DATABASE — requires the MySQL user to have CREATE privilege.
        // This is granted in docker/mysql/init.sql and docker/php/entrypoint.sh.
        DB::statement("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        // Point the 'tenant' connection at this new database
        self::switchTo($database);

        // Run only the migrations in database/migrations/tenant/
        // These create the shop-specific tables (categories, products, sales, etc.)
        // without any tenant_id — isolation is handled by being in a separate DB.
        Artisan::call('migrate', [
            '--database' => 'tenant',
            '--path'     => 'database/migrations/tenant',
            '--force'    => true,
        ]);
    }

    // Point the 'tenant' Eloquent connection at a specific database.
    // Called by EnsureUserHasTenant middleware on every authenticated request.
    // DB::purge() closes the existing connection so the next query reconnects
    // with the updated config (pointing to this tenant's database).
    public static function switchTo(string $database): void
    {
        config(['database.connections.tenant.database' => $database]);
        DB::purge('tenant');
    }
}
