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
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('owner', 'driver', 'rider', 'barista') NOT NULL DEFAULT 'driver'");
        } elseif ($driver === 'sqlite') {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 20)->default('driver')->change();
            });
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['owner', 'driver', 'rider', 'barista'])->default('driver')->change();
            });
        }

        Schema::table('menus', function (Blueprint $table) {
            $table->decimal('stok_produksi', 10, 2)->default(0)->after('harga');
            $table->decimal('stok_minimum', 10, 2)->default(10)->after('stok_produksi');
        });

        Schema::create('menu_productions', function (Blueprint $table) {
            $table->id();
            $table->string('kode_produksi', 40)->unique();
            $table->foreignId('barista_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('menu_id')->constrained('menus')->onDelete('cascade');
            $table->decimal('qty_hasil', 10, 2);
            $table->string('satuan', 40)->default('cup');
            $table->boolean('stok_ditambahkan')->default(false);
            $table->boolean('bahan_dipotong')->default(false);
            $table->enum('status', ['diproses', 'selesai', 'dibatalkan'])->default('diproses');
            $table->text('catatan')->nullable();
            $table->dateTime('waktu_produksi');
            $table->dateTime('waktu_selesai')->nullable();
            $table->timestamps();
        });

        Schema::create('menu_production_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained('menu_productions')->onDelete('cascade');
            $table->foreignId('bahan_baku_id')->nullable()->constrained('bahan_baku')->onDelete('set null');
            $table->string('nama_bahan');
            $table->decimal('qty_digunakan', 10, 2);
            $table->string('satuan', 50)->default('gram');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_production_materials');
        Schema::dropIfExists('menu_productions');

        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn(['stok_produksi', 'stok_minimum']);
        });

        $driver = DB::getDriverName();
        DB::table('users')->where('role', 'barista')->update(['role' => 'driver']);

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
};

