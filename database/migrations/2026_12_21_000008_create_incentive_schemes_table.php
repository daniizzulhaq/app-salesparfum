<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incentive_schemes', function (Blueprint $table) {
            $table->id();
            $table->date('effective_from')->unique();
            // Daftar {min, rate_bp, meal}: omzet sehari minimal, rate per sepuluh ribu, uang makan.
            $table->json('tiers');
            $table->unsignedInteger('fuel_amount');
            $table->unsignedInteger('product_amount');
            $table->unsignedTinyInteger('product_max');
            $table->unsignedSmallInteger('bonus_bp');
            $table->timestamps();
        });

        // Aturan awal dari file "Master Omset" milik owner.
        DB::table('incentive_schemes')->insert([
            'effective_from' => '2020-01-01',
            'tiers' => json_encode([
                ['min' => 0, 'rate_bp' => 0, 'meal' => 0],
                ['min' => 101_000, 'rate_bp' => 100, 'meal' => 5_000],
                ['min' => 251_000, 'rate_bp' => 200, 'meal' => 10_000],
                ['min' => 501_000, 'rate_bp' => 300, 'meal' => 15_000],
                ['min' => 751_000, 'rate_bp' => 400, 'meal' => 25_000],
                ['min' => 1_000_000, 'rate_bp' => 500, 'meal' => 35_000],
            ]),
            'fuel_amount' => 12_000,
            'product_amount' => 5_000,
            'product_max' => 2,
            'bonus_bp' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('incentive_schemes');
    }
};
