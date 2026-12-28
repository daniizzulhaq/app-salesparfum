<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Data demo lengkap. Untuk server asli cukup: php artisan db:seed --class=OwnerSeeder */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OwnerSeeder::class,
            EmployeeSeeder::class,
            ProductSeeder::class,
            ExampleFieldReportSeeder::class,
        ]);
    }
}
