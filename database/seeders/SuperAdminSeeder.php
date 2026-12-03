<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $username = env('SUPER_ADMIN_USERNAME');
        $name = env('SUPER_ADMIN_NAME');
        $email = env('SUPER_ADMIN_EMAIL');
        $password = env('SUPER_ADMIN_PASSWORD');

        if (!$username || !$name || !$email || !$password) {
            throw new RuntimeException('Konfigurasi Super admin di .env belum lengkap.');
        }

        User::firstOrCreate(
            ['username' => $username],
            ['name' => $name,
             'email' => $email,
             'password' => Hash::make($password),
             'role' => 'super_admin',]
        );
    }
}
