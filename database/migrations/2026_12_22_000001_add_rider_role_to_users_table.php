<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('owner', 'driver', 'rider') NOT NULL DEFAULT 'driver'");
        } elseif ($driver === 'sqlite') {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 20)->default('driver')->change();
            });
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['owner', 'driver', 'rider'])->default('driver')->change();
            });
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        DB::table('users')->where('role', 'rider')->update(['role' => 'driver']);

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('owner', 'driver') NOT NULL DEFAULT 'driver'");
        } elseif ($driver === 'sqlite') {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 20)->default('driver')->change();
            });
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['owner', 'driver'])->default('driver')->change();
            });
        }
    }
};

