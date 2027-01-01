<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('remarks', 500)->nullable();
            $table->string('coordinates', 1000)->nullable();
        });
        Schema::create('store_workbooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->date('stock_date');
            $table->json('opening_stock');
            $table->json('months');
            $table->timestamps();
            $table->unique(['store_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_workbooks');
        Schema::table('stores', fn (Blueprint $table) => $table->dropColumn(['remarks', 'coordinates']));
    }
};
