<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('field_reports', fn (Blueprint $table) => $table->unsignedSmallInteger('format_version')->default(2026));
    }

    public function down(): void
    {
        Schema::table('field_reports', fn (Blueprint $table) => $table->dropColumn('format_version'));
    }
};
