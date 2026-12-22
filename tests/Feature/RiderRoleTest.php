<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\BahanBaku;
use App\Models\Kunjungan;
use App\Models\LokasiMangkal;
use App\Models\Menu;
use App\Models\Restock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RiderRoleTest extends TestCase
{
    use RefreshDatabase;

    private function makeFixture(): array
    {
        $owner = User::factory()->create(['name' => 'Pemilik', 'role' => 'owner', 'is_active' => true]);
        $driver = User::factory()->create(['name' => 'Budi Santoso', 'role' => 'driver', 'is_active' => true, 'phone' => '081234567890']);
        $rider = User::factory()->create(['name' => 'Andi Pratama', 'role' => 'rider', 'is_active' => true, 'phone' => '083456789012']);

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
            'is_active' => true,
        ]);

        $bahan = BahanBaku::create([
            'nama_bahan' => 'Susu Full Cream',
            'stok' => 5.0,
            'stok_minimum' => 3.0,
            'satuan' => 'liter',
            'harga_satuan' => 18000,
        ]);

        $kunjungan = Kunjungan::create([
            'driver_id' => $driver->id,
            'lokasi_mangkal_id' => $lokasi->id,
            'waktu_mulai' => now(),
            'status' => 'aktif',
        ]);

        return compact('owner', 'driver', 'rider', 'lokasi', 'menu', 'bahan', 'kunjungan');
    }

    public function test_rider_login_redirects_to_rider_dashboard_and_enforces_role_guards(): void
    {
        $fx = $this->makeFixture();

        $loginRes = $this->post(route('login.post'), [
            'email' => $fx['rider']->email,
            'password' => 'password',
        ]);

        $loginRes->assertRedirect(route('rider.dashboard'));

        $this->actingAs($fx['rider'])->get(route('rider.dashboard'))->assertOk()->assertSee('Antrian Restock', false);
        $this->actingAs($fx['rider'])->get(route('owner.dashboard'))->assertForbidden();
        $this->actingAs($fx['rider'])->get(route('driver.dashboard'))->assertForbidden();
        $this->actingAs($fx['driver'])->get(route('rider.dashboard'))->assertForbidden();
        $this->actingAs($fx['owner'])->get(route('rider.dashboard'))->assertForbidden();
    }

    public function test_owner_can_manage_rider_accounts(): void
    {
        $fx = $this->makeFixture();

        $this->actingAs($fx['owner'])->get(route('owner.rider.index'))
            ->assertOk()
            ->assertSee('Andi Pratama', false);

        $storeRes = $this->actingAs($fx['owner'])->post(route('owner.rider.store'), [
            'name' => 'Rizky Rider',
            'email' => 'rizky@brewspot.id',
            'phone' => '085566778899',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $storeRes->assertRedirect(route('owner.rider.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'rizky@brewspot.id',
            'role' => 'rider',
            'is_active' => true,
        ]);

        $newRider = User::where('email', 'rizky@brewspot.id')->firstOrFail();

        $this->actingAs($fx['owner'])->patch(route('owner.rider.toggle-status', $newRider))
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $newRider->id, 'is_active' => false]);
    }

    public function test_full_restock_lifecycle_deducts_stock_once_and_sends_notifications(): void
    {
        $fx = $this->makeFixture();

        // 1. Driver views request form (OpenStreetMap + active route + real-time GPS) and submits restock
        $this->actingAs($fx['driver'])->get(route('driver.restock.create'))
            ->assertOk()
            ->assertSee('driverRestockMap', false)
            ->assertSee('navigator.geolocation.watchPosition', false)
            ->assertSee('BrewSpotOSM.attachControls', false);

        $storeRes = $this->actingAs($fx['driver'])->post(route('driver.restock.store'), [
            'driver_latitude' => -7.3591234,
            'driver_longitude' => 109.9035678,
            'prioritas' => 'mendesak',
            'catatan_driver' => 'Tolong segera antar ke sisi barat alun-alun',
            'items' => [
                ['item_type' => 'bahan_baku', 'item_id' => $fx['bahan']->id, 'qty' => 2.5, 'satuan' => 'liter'],
                ['item_type' => 'menu', 'item_id' => $fx['menu']->id, 'qty' => 15, 'satuan' => 'cup'],
            ],
        ]);

        $restock = Restock::firstOrFail();
        $storeRes->assertRedirect(route('driver.restock.show', $restock));
        $this->assertSame('menunggu', $restock->status);
        $this->assertSame($fx['lokasi']->id, $restock->lokasi_mangkal_id);
        $this->assertEqualsWithDelta(-7.3591234, $restock->driver_latitude, 0.0001);
        $this->assertEqualsWithDelta(109.9035678, $restock->driver_longitude, 0.0001);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $fx['rider']->id,
            'title' => 'Permintaan Restock Baru',
        ]);

        // 2. Rider picks up the task
        $this->actingAs($fx['rider'])->post(route('rider.restock.ambil', $restock))->assertRedirect();
        $restock->refresh();
        $this->assertSame('diambil', $restock->status);
        $this->assertSame($fx['rider']->id, $restock->rider_id);

        // 3. Rider starts delivery
        $this->actingAs($fx['rider'])->post(route('rider.restock.antar', $restock))->assertRedirect();
        $restock->refresh();
        $this->assertSame('diantar', $restock->status);

        // 4. Rider completes delivery -> bahan baku stock 5.0 - 2.5 = 2.5 (<= minimum 3.0 -> low-stock alert!)
        $this->actingAs($fx['rider'])->post(route('rider.restock.selesai', $restock), [
            'catatan_rider' => 'Diserahkan langsung ke Budi',
        ])->assertRedirect(route('rider.restock.show', $restock));

        $restock->refresh();
        $fx['bahan']->refresh();

        $this->assertSame('selesai', $restock->status);
        $this->assertTrue($restock->stok_dipotong);
        $this->assertEquals(2.5, $fx['bahan']->stok);

        // Idempotency check: calling markCompleted again must not double-deduct stock
        $restock->markCompleted();
        $fx['bahan']->refresh();
        $this->assertEquals(2.5, $fx['bahan']->stok);

        $this->assertTrue(AppNotification::where('user_id', $fx['owner']->id)
            ->where('title', 'Stok Bahan Baku Menipis')
            ->exists());
    }

    public function test_rider_peta_riwayat_and_owner_restock_dispatch_work(): void
    {
        $fx = $this->makeFixture();

        $dispatchRes = $this->actingAs($fx['owner'])->post(route('owner.restock.store'), [
            'driver_id' => $fx['driver']->id,
            'rider_id' => $fx['rider']->id,
            'prioritas' => 'normal',
            'catatan_driver' => 'Penugasan dari owner',
            'items' => [
                ['item_type' => 'menu', 'item_id' => $fx['menu']->id, 'qty' => 10, 'satuan' => 'cup'],
            ],
        ]);

        $restock = Restock::firstOrFail();
        $dispatchRes->assertRedirect(route('owner.restock.show', $restock));
        $this->assertSame('diambil', $restock->status);

        $this->actingAs($fx['rider'])->get(route('rider.peta'))
            ->assertOk()
            ->assertSee('riderFieldMap', false)
            ->assertSee('Alun-Alun Wonosobo', false)
            ->assertSee($restock->kode_restock, false);

        $this->actingAs($fx['rider'])->get(route('rider.riwayat'))->assertOk();
    }

    public function test_out_of_area_ip_coordinates_fall_back_to_wonosobo_location(): void
    {
        $fx = $this->makeFixture();

        // Simulate coarse out-of-country IP geolocation (e.g. China 35.39, 114.06)
        $this->actingAs($fx['driver'])->post(route('driver.restock.store'), [
            'lokasi_mangkal_id' => $fx['lokasi']->id,
            'driver_latitude' => 35.394627,
            'driver_longitude' => 114.065132,
            'prioritas' => 'mendesak',
            'items' => [
                ['item_type' => 'bahan_baku', 'item_id' => $fx['bahan']->id, 'qty' => 2, 'satuan' => 'liter'],
            ],
        ])->assertRedirect();

        $restock = Restock::latest('id')->firstOrFail();
        $this->assertEqualsWithDelta((float) $fx['lokasi']->latitude, (float) $restock->driver_latitude, 0.0001);
        $this->assertEqualsWithDelta((float) $fx['lokasi']->longitude, (float) $restock->driver_longitude, 0.0001);

        // Even if an older record has out-of-bounds coordinates, rider views ignore them and stay in Wonosobo
        $restock->update([
            'driver_latitude' => 35.394627,
            'driver_longitude' => 114.065132,
        ]);

        $this->actingAs($fx['rider'])->get(route('rider.restock.show', $restock))
            ->assertOk()
            ->assertSee('const hasDriverGps = false;', false);
    }

    public function test_brew_ai_renders_rider_context(): void
    {
        config([
            'services.openrouter.api_key' => 'test-key',
            'services.openrouter.base_url' => 'https://openrouter.ai/api/v1',
            'services.openrouter.default_model' => 'openrouter/free',
        ]);

        $fx = $this->makeFixture();

        Restock::create([
            'driver_id' => $fx['driver']->id,
            'lokasi_mangkal_id' => $fx['lokasi']->id,
            'created_by' => $fx['driver']->id,
            'status' => 'menunggu',
            'prioritas' => 'mendesak',
        ]);

        $this->actingAs($fx['rider'])->get(route('rider.dashboard'))
            ->assertOk()
            ->assertSee('Brew.AI', false)
            ->assertSee('Ada permintaan restock yang menunggu?', false);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'model' => 'openrouter/free',
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'Ada 1 restock menunggu.']]],
            ], 200),
        ]);

        $this->actingAs($fx['rider'])->postJson(route('chatbot.message'), [
            'message' => 'Ada restock menunggu?',
        ])->assertOk()->assertJson(['success' => true]);

        Http::assertSent(function ($request) {
            $sys = $request->data()['messages'][0]['content'] ?? '';

            return str_contains($sys, 'Rider (Pengantar Restock)')
                && str_contains($sys, 'Antrian Restock Menunggu (1)');
        });
    }
}

