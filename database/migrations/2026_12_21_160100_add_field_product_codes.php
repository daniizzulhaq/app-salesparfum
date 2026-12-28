<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->string('field_code', 10)->nullable()->unique());
        Schema::table('product_variants', fn (Blueprint $table) => $table->unsignedBigInteger('cash_price')->nullable());
    }

    public function down(): void
    {
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn('cash_price'));
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['field_code']);
            $table->dropColumn('field_code');
        });
    }
};
