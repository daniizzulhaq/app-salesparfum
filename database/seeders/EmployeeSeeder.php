<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['username' => 'sales'], ['name' => 'Sales Contoh', 'phone' => null, 'password' => 'password', 'role' => 'karyawan']);
    }
}
