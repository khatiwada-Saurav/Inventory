<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Creates the system-wide super admin account.
// super_admin has NO tenant — they manage all tenants from outside.
// They can hit /api/super/tenants/* to create/manage shops.

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'superadmin@inventory.com'],
            [
                'tenant_id' => null,          // no tenant — manages the whole system
                'role'      => 'super_admin',
                'name'      => 'Super Admin',
                'password'  => Hash::make('superpassword123'),
            ]
        );
    }
}
