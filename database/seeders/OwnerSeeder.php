<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Satu-satunya seeder yang perlu dijalankan di server asli. Segera ganti password-nya setelah login. */
class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['username' => 'owner'], [
            'name' => 'Admin CASINDO',
            'password' => 'password',
            'role' => UserRole::SuperAdmin,
        ]);
    }
}
