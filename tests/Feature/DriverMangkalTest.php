<?php

namespace Tests\Feature;

use App\Models\Kunjungan;
use App\Models\LokasiMangkal;
use App\Models\Rute;
use App\Models\RuteDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverMangkalTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_can_activate_mangkal_from_dashboard_and_kunjungan_aktif_without_assigned_route(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $driver = User::factory()->create(['role' => 'driver', 'is_active' => true]);
        $lokasi = LokasiMangkal::create([
            'nama_lokasi' => 'Alun-Alun Wonosobo',
            'alamat' => 'Jl. Pemuda, Wonosobo',
            'latitude' => -7.3587052,
            'longitude' => 109.9030423,
            'is_active' => true,
        ]);

        // Even with zero assigned routes, driver sees the activate mangkal form on Dashboard and Kunjungan Aktif
        $this->actingAs($driver)->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Aktifkan Mangkal Sekarang', false)
            ->assertSee('Alun-Alun Wonosobo', false);

        $this->actingAs($driver)->get(route('driver.kunjungan.aktif'))
            ->assertOk()
            ->assertSee('Aktifkan Mangkal Sekarang', false)
            ->assertSee('Alun-Alun Wonosobo', false);

        // Driver starts mangkal directly without a route
        $res = $this->actingAs($driver)->post(route('driver.kunjungan.mulai'), [
            'lokasi_mangkal_id' => $lokasi->id,
        ]);

        $res->assertRedirect(route('driver.kunjungan.aktif'));
        $this->assertDatabaseHas('kunjungan', [
            'driver_id' => $driver->id,
            'lokasi_mangkal_id' => $lokasi->id,
            'status' => 'aktif',
        ]);

        $kj = Kunjungan::where('driver_id', $driver->id)->where('status', 'aktif')->firstOrFail();

        // Active session prevents starting a second simultaneous mangkal
        $this->actingAs($driver)->post(route('driver.kunjungan.mulai'), [
            'lokasi_mangkal_id' => $lokasi->id,
        ])->assertSessionHasErrors('error');

        // Driver can finish mangkal
        $this->actingAs($driver)->post(route('driver.kunjungan.selesai', $kj))
            ->assertRedirect(route('driver.dashboard'));
        $this->assertSame('selesai', $kj->fresh()->status);
    }

    public function test_driver_dashboard_and_kunjungan_aktif_show_quick_start_for_todays_route_stops(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $driver = User::factory()->create(['role' => 'driver', 'is_active' => true]);
        $lokasi = LokasiMangkal::create([
            'nama_lokasi' => 'Taman Plaza Wonosobo',
            'alamat' => 'Jl. Ahmad Yani, Wonosobo',
            'is_active' => true,
        ]);

        $rute = Rute::create([
            'owner_id' => $owner->id,
            'driver_id' => $driver->id,
            'nama_rute' => 'Rute Pagi Wonosobo',
            'tanggal_berlaku' => today(),
            'status' => 'aktif',
        ]);

        $detail = RuteDetail::create([
            'rute_id' => $rute->id,
            'lokasi_mangkal_id' => $lokasi->id,
            'urutan' => 1,
            'jam_rencana_mulai' => '08:00:00',
            'jam_rencana_selesai' => '11:00:00',
        ]);

        $this->actingAs($driver)->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Rute Pagi Wonosobo', false)
            ->assertSee('Mulai Mangkal', false);

        $this->actingAs($driver)->post(route('driver.kunjungan.mulai'), [
            'lokasi_mangkal_id' => $lokasi->id,
            'rute_id' => $rute->id,
            'rute_detail_id' => $detail->id,
        ])->assertRedirect(route('driver.kunjungan.aktif'));

        $this->assertDatabaseHas('kunjungan', [
            'driver_id' => $driver->id,
            'rute_id' => $rute->id,
            'rute_detail_id' => $detail->id,
            'status' => 'aktif',
        ]);
    }
}

