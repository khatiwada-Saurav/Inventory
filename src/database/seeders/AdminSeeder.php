<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Creates the single admin account for the shop owner
        // updateOrCreate = if admin already exists, don't create duplicate
        User::updateOrCreate(
            ['email' => 'admin@inventory.com'],
            [
                'name'     => 'Admin',
                'email'    => 'admin@inventory.com',
                'password' => Hash::make('password123'), // Change this after first login!
            ]
        );
    }
}
