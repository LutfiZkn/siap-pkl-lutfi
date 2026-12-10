<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'superadmin'],
            ['name' => 'Super Admin',
             'email' => 'superadmin@siappkl.test',
             'password' => Hash::make('admin123456'),
             'role' => 'super_admin',
             'is_active' => true,]
        );
    }
}
