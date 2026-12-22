<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restocks', function (Blueprint $table) {
            $table->decimal('driver_latitude', 10, 7)->nullable()->after('lokasi_mangkal_id');
            $table->decimal('driver_longitude', 10, 7)->nullable()->after('driver_latitude');
        });
    }

    public function down(): void
    {
        Schema::table('restocks', function (Blueprint $table) {
            $table->dropColumn(['driver_latitude', 'driver_longitude']);
        });
    }
};

