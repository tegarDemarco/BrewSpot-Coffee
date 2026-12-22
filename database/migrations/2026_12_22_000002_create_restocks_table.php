<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restocks', function (Blueprint $table) {
            $table->id();
            $table->string('kode_restock', 40)->unique();
            $table->foreignId('driver_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('rider_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('kunjungan_id')->nullable()->constrained('kunjungan')->onDelete('set null');
            $table->foreignId('lokasi_mangkal_id')->nullable()->constrained('lokasi_mangkal')->onDelete('set null');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('status', ['menunggu', 'diambil', 'diantar', 'selesai', 'dibatalkan'])->default('menunggu');
            $table->enum('prioritas', ['normal', 'mendesak'])->default('normal');
            $table->boolean('stok_dipotong')->default(false);
            $table->text('catatan_driver')->nullable();
            $table->text('catatan_rider')->nullable();
            $table->dateTime('waktu_diambil')->nullable();
            $table->dateTime('waktu_diantar')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
            $table->timestamps();
        });

        Schema::create('restock_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restock_id')->constrained('restocks')->onDelete('cascade');
            $table->enum('item_type', ['menu', 'bahan_baku'])->default('bahan_baku');
            $table->foreignId('menu_id')->nullable()->constrained('menus')->onDelete('set null');
            $table->foreignId('bahan_baku_id')->nullable()->constrained('bahan_baku')->onDelete('set null');
            $table->string('nama_item');
            $table->decimal('qty', 10, 2);
            $table->string('satuan', 50)->default('pcs');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restock_items');
        Schema::dropIfExists('restocks');
    }
};

