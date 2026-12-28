<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('product_count')->default(0);
            // Kosong berarti ikut aturan insentif yang berlaku di tanggal itu.
            $table->unsignedSmallInteger('rate_bp')->nullable();
            $table->unsignedInteger('meal_amount')->nullable();
            $table->unsignedInteger('fuel_amount')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
