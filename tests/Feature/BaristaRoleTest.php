<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\BahanBaku;
use App\Models\Kunjungan;
use App\Models\LokasiMangkal;
use App\Models\Menu;
use App\Models\MenuProduction;
use App\Models\Restock;
use App\Models\RestockItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BaristaRoleTest extends TestCase
{
    use RefreshDatabase;

    private function makeFixture(): array
    {
        $owner = User::factory()->create(['name' => 'Pemilik', 'role' => 'owner', 'is_active' => true]);
        $driver = User::factory()->create(['name' => 'Budi Santoso', 'role' => 'driver', 'is_active' => true, 'phone' => '081234567890']);
        $rider = User::factory()->create(['name' => 'Andi Pratama', 'role' => 'rider', 'is_active' => true, 'phone' => '083456789012']);
        $barista = User::factory()->create(['name' => 'Raka Wijaya', 'role' => 'barista', 'is_active' => true, 'phone' => '084567890123']);

        $lokasi = LokasiMangkal::create([
            'nama_lokasi' => 'Alun-Alun Wonosobo',
            'alamat' => 'Jl. Pemuda, Wonosobo',
            'latitude' => -7.3587052,
            'longitude' => 109.9030423,
            'is_active' => true,
        ]);

        $menu = Menu::create([
            'nama_menu' => 'Kopi Susu',
            'deskripsi' => 'Kopi susu creamy',
            'harga' => 12000,
            'kategori' => 'kopi',
            'stok_produksi' => 15,
            'stok_minimum' => 10,
            'is_active' => true,
        ]);

        $bahan = BahanBaku::create([
            'nama_bahan' => 'Biji Kopi Arabica',
            'stok' => 10.0,
            'stok_minimum' => 2.0,
            'satuan' => 'kg',
            'harga_satuan' => 150000,
        ]);

        $kunjungan = Kunjungan::create([
            'driver_id' => $driver->id,
            'lokasi_mangkal_id' => $lokasi->id,
            'waktu_mulai' => now(),
            'status' => 'aktif',
        ]);

        return compact('owner', 'driver', 'rider', 'barista', 'lokasi', 'menu', 'bahan', 'kunjungan');
    }

    public function test_barista_login_redirects_to_barista_dashboard_and_enforces_role_guards(): void
    {
        $fx = $this->makeFixture();

        $loginRes = $this->post(route('login.post'), [
            'email' => $fx['barista']->email,
            'password' => 'password',
        ]);

        $loginRes->assertRedirect(route('barista.dashboard'));

        $this->actingAs($fx['barista'])->get(route('barista.dashboard'))
            ->assertOk()
            ->assertSee('Produksi Produk', false);
        $this->actingAs($fx['barista'])->get(route('barista.stok'))->assertOk();
        $this->actingAs($fx['barista'])->get(route('owner.dashboard'))->assertForbidden();
        $this->actingAs($fx['barista'])->get(route('driver.dashboard'))->assertForbidden();
        $this->actingAs($fx['barista'])->get(route('rider.dashboard'))->assertForbidden();
        $this->actingAs($fx['owner'])->get(route('barista.dashboard'))->assertForbidden();
        $this->actingAs($fx['driver'])->get(route('barista.dashboard'))->assertForbidden();
        $this->actingAs($fx['rider'])->get(route('barista.dashboard'))->assertForbidden();
    }

    public function test_owner_can_manage_barista_accounts_and_view_production_monitoring(): void
    {
        $fx = $this->makeFixture();

        $this->actingAs($fx['owner'])->get(route('owner.barista.index'))
            ->assertOk()
            ->assertSee('Raka Wijaya', false);

        $storeRes = $this->actingAs($fx['owner'])->post(route('owner.barista.store'), [
            'name' => 'Sari Barista',
            'email' => 'sari@brewspot.id',
            'phone' => '085566778800',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $storeRes->assertRedirect(route('owner.barista.index'));
        $created = User::where('email', 'sari@brewspot.id')->firstOrFail();
        $this->assertSame('barista', $created->role);
        $this->assertTrue($created->is_active);

        $this->actingAs($fx['owner'])->patch(route('owner.barista.toggle-status', $created))
            ->assertRedirect();
        $this->assertFalse($created->fresh()->is_active);

        $this->actingAs($fx['owner'])->get(route('owner.produksi.index'))->assertOk();
        $this->actingAs($fx['owner'])->get(route('owner.restock.create'))->assertOk();
    }

    public function test_barista_production_lifecycle_updates_menu_stock_materials_and_is_idempotent(): void
    {
        $fx = $this->makeFixture();

        $this->actingAs($fx['barista'])->get(route('barista.produksi.create'))->assertOk();

        // 1. Start batch as diproses -> stock & materials unchanged yet
        $createRes = $this->actingAs($fx['barista'])->post(route('barista.produksi.store'), [
            'menu_id' => $fx['menu']->id,
            'qty_hasil' => 20,
            'satuan' => 'cup',
            'status' => 'diproses',
            'catatan' => 'Batch siang',
            'materials' => [
                ['bahan_baku_id' => $fx['bahan']->id, 'qty_digunakan' => 1.5],
            ],
        ]);

        $prod = MenuProduction::firstOrFail();
        $createRes->assertRedirect(route('barista.produksi.show', $prod));
        $this->assertSame('diproses', $prod->status);
        $this->assertEquals(15.0, (float) $fx['menu']->fresh()->stok_produksi);
        $this->assertEquals(10.0, (float) $fx['bahan']->fresh()->stok);

        // 2. Complete batch -> stok_produksi +20 (35), bahan -1.5 (8.5), owners & riders notified
        $this->actingAs($fx['barista'])->post(route('barista.produksi.selesai', $prod))
            ->assertRedirect();

        $prod->refresh();
        $this->assertSame('selesai', $prod->status);
        $this->assertTrue($prod->stok_ditambahkan);
        $this->assertTrue($prod->bahan_dipotong);
        $this->assertEquals(35.0, (float) $fx['menu']->fresh()->stok_produksi);
        $this->assertEquals(8.5, (float) $fx['bahan']->fresh()->stok);

        $this->assertTrue(
            AppNotification::where('user_id', $fx['owner']->id)
                ->where('title', 'Produksi Produk Selesai')
                ->exists()
        );
        $this->assertTrue(
            AppNotification::where('user_id', $fx['rider']->id)
                ->where('title', 'Stok Produk Baru Tersedia')
                ->exists()
        );

        // 3. Calling completeProduction() again does not double-add or double-deduct
        $prod->completeProduction();
        $this->assertEquals(35.0, (float) $fx['menu']->fresh()->stok_produksi);
        $this->assertEquals(8.5, (float) $fx['bahan']->fresh()->stok);

        // 4. Direct completion on store() also works atomically and warns when bahan falls low
        $this->actingAs($fx['barista'])->post(route('barista.produksi.store'), [
            'menu_id' => $fx['menu']->id,
            'qty_hasil' => 10,
            'satuan' => 'cup',
            'status' => 'selesai',
            'materials' => [
                ['bahan_baku_id' => $fx['bahan']->id, 'qty_digunakan' => 7.0],
            ],
        ])->assertRedirect();

        $this->assertEquals(45.0, (float) $fx['menu']->fresh()->stok_produksi);
        $this->assertEquals(1.5, (float) $fx['bahan']->fresh()->stok);
        $this->assertTrue(
            AppNotification::where('user_id', $fx['owner']->id)
                ->where('title', 'Stok Bahan Baku Menipis')
                ->exists()
        );
    }

    public function test_rider_restock_completion_deducts_menu_production_stock_and_notifies_barista_when_low(): void
    {
        $fx = $this->makeFixture();

        $restock = Restock::create([
            'driver_id' => $fx['driver']->id,
            'rider_id' => $fx['rider']->id,
            'lokasi_mangkal_id' => $fx['lokasi']->id,
            'created_by' => $fx['driver']->id,
            'status' => 'diantar',
            'prioritas' => 'mendesak',
        ]);

        RestockItem::create([
            'restock_id' => $restock->id,
            'item_type' => 'menu',
            'menu_id' => $fx['menu']->id,
            'nama_item' => $fx['menu']->nama_menu,
            'qty' => 8, // 15 - 8 = 7 <= stok_minimum (10)
            'satuan' => 'cup',
        ]);

        $this->actingAs($fx['rider'])->post(route('rider.restock.selesai', $restock))
            ->assertRedirect();

        $restock->refresh();
        $this->assertSame('selesai', $restock->status);
        $this->assertTrue($restock->stok_dipotong);
        $this->assertEquals(7, (int) $fx['menu']->fresh()->stok_produksi);

        $this->assertTrue(
            AppNotification::where('user_id', $fx['barista']->id)
                ->where('title', 'Stok Produk Menipis - Perlu Produksi')
                ->exists()
        );
        $this->assertTrue(
            AppNotification::where('user_id', $fx['owner']->id)
                ->where('title', 'Stok Produk Produksi Menipis')
                ->exists()
        );
    }

    public function test_brew_ai_renders_barista_context(): void
    {
        config([
            'services.openrouter.api_key' => 'test-key',
            'services.openrouter.base_url' => 'https://openrouter.ai/api/v1',
            'services.openrouter.default_model' => 'openrouter/free',
        ]);

        $fx = $this->makeFixture();

        MenuProduction::create([
            'barista_id' => $fx['barista']->id,
            'menu_id' => $fx['menu']->id,
            'qty_hasil' => 12,
            'satuan' => 'cup',
            'status' => 'diproses',
            'waktu_produksi' => now(),
        ]);

        $this->actingAs($fx['barista'])->get(route('barista.dashboard'))
            ->assertOk()
            ->assertSee('Brew.AI', false)
            ->assertSee('Menu apa yang stok produksinya menipis?', false);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'model' => 'openrouter/free',
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'Ada 1 batch sedang diproses.']]],
            ], 200),
        ]);

        $this->actingAs($fx['barista'])->postJson(route('chatbot.message'), [
            'message' => 'Status produksi hari ini?',
        ])->assertOk()->assertJson(['success' => true]);

        Http::assertSent(function ($request) {
            $sys = $request->data()['messages'][0]['content'] ?? '';

            return str_contains($sys, 'Barista (Produksi Produk)')
                && str_contains($sys, 'Batch Sedang Diproses (1)');
        });
    }
}

