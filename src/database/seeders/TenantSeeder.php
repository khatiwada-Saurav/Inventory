<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantDatabaseManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Creates 2 demo tenants, each with:
//   - A tenant record in the central DB
//   - An admin user in the central DB
//   - An isolated tenant database with all tables migrated
//   - Default settings in the tenant database
//
// Demo credentials:
//   admin@ramesh.com  / password123
//   admin@sita.com    / password123

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $this->createTenant(
            name:     'Ramesh General Store',
            slug:     'ramesh-store',
            email:    'admin@ramesh.com',
            username: 'Ramesh Admin',
        );

        $this->createTenant(
            name:     'Sita Electronics',
            slug:     'sita-electronics',
            email:    'admin@sita.com',
            username: 'Sita Admin',
        );
    }

    private function createTenant(string $name, string $slug, string $email, string $username): void
    {
        $dbName = TenantDatabaseManager::databaseName($slug);

        // Create or update the tenant record in the central DB
        $tenant = Tenant::updateOrCreate(
            ['slug' => $slug],
            ['name' => $name, 'database' => $dbName, 'is_active' => true]
        );

        // Create or update the admin user in the central DB
        User::updateOrCreate(
            ['email' => $email],
            [
                'tenant_id' => $tenant->id,
                'role'      => 'admin',
                'name'      => $username,
                'password'  => Hash::make('password123'),
            ]
        );

        // Create the tenant's isolated database and run its migrations
        // (idempotent: CREATE DATABASE IF NOT EXISTS, migrations track their state)
        TenantDatabaseManager::createAndMigrate($dbName);

        // Seed default settings into the tenant's own database
        // (the tenant connection is now pointing at $dbName after createAndMigrate)
        Setting::firstOrCreate([], [
            'shop_name'        => $name,
            'default_vat_rate' => 13.00,
            'currency_symbol'  => 'Rs.',
            'invoice_prefix'   => 'INV',
            'purchase_prefix'  => 'PO',
        ]);
    }
}
