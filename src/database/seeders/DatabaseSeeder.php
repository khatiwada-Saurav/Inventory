<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SuperAdminSeeder::class, // superadmin@inventory.com / superpassword123 (no tenant)
            TenantSeeder::class,     // 2 demo shops: admin@ramesh.com + admin@sita.com / password123
        ]);
    }
}
