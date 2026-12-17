<?php

namespace Tests\Feature;

use App\Models\LokasiMangkal;
use App\Models\Rute;
use App\Models\RuteDetail;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LokasiMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_lokasi_index_renders_wonosobo_openstreetmap_and_markers(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);

        LokasiMangkal::create([
            'nama_lokasi' => 'Alun-Alun Wonosobo',
            'alamat' => 'Jl. Pemuda, Jlegong, Kec. Wonosobo, Kab. Wonosobo, Jawa Tengah 56311',
            'deskripsi' => 'Pusat keramaian Wonosobo',
            'latitude' => -7.3587052,
            'longitude' => 109.9030423,
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->get(route('owner.lokasi.index'));

        $response->assertOk();
        $response->assertSee('wonosoboMap', false);
        $response->assertSee('tile.openstreetmap.org', false);
        $response->assertSee('World_Imagery', false);
        $response->assertSee('navigator.geolocation', false);
        $response->assertSee('bs-osm-glass-stack', false);
        $response->assertSee('bs-osm-zoom-pill', false);
        $response->assertSee('bs-osm-glass-btn', false);
        $response->assertSee("makeGlassButton('locate'", false);
        $response->assertSee("makeGlassButton('satellite'", false);
        $response->assertSee("makeGlassButton('fullscreen'", false);
        $response->assertSee('Alun-Alun Wonosobo', false);
        $response->assertSee('-7.3587052', false);
        $response->assertSee('109.9030423', false);
    }

    public function test_owner_can_view_create_and_edit_pages_with_osm_picker(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $lokasi = LokasiMangkal::create([
            'nama_lokasi' => 'Terminal Mendolo Wonosobo',
            'alamat' => 'Jl. Raya Kertek, Mendolo, Wonosobo',
            'latitude' => -7.3677503,
            'longitude' => 109.9244498,
            'is_active' => true,
        ]);

        $createRes = $this->actingAs($owner)->get(route('owner.lokasi.create'));
        $createRes->assertOk()
            ->assertSee('osmPickerMap', false)
            ->assertSee('inputDeskripsi', false)
            ->assertSee('osmAutoSyncToggle', false)
            ->assertSee('bs-osm-glass-stack', false)
            ->assertSee('BrewSpotOSM.attachControls', false)
            ->assertSee('nominatim.openstreetmap.org/reverse', false);

        $editRes = $this->actingAs($owner)->get(route('owner.lokasi.edit', $lokasi));
        $editRes->assertOk()
            ->assertSee('osmPickerMap', false)
            ->assertSee('inputDeskripsi', false)
            ->assertSee('osmAutoSyncToggle', false)
            ->assertSee('bs-osm-glass-stack', false)
            ->assertSee('BrewSpotOSM.attachControls', false)
            ->assertSee('-7.3677503', false)
            ->assertSee('109.9244498', false);
    }

    public function test_owner_can_store_and_update_wonosobo_location_coordinates(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);

        $storeRes = $this->actingAs($owner)->post(route('owner.lokasi.store'), [
            'nama_lokasi' => 'Taman Kartini Wonosobo',
            'alamat' => 'Wonosobo, Jawa Tengah',
            'deskripsi' => 'Dekat taman kota',
            'latitude' => -7.3593833,
            'longitude' => 109.9020128,
        ]);

        $storeRes->assertRedirect(route('owner.lokasi.index'));
        $this->assertDatabaseHas('lokasi_mangkal', [
            'nama_lokasi' => 'Taman Kartini Wonosobo',
            'is_active' => true,
        ]);

        $lokasi = LokasiMangkal::where('nama_lokasi', 'Taman Kartini Wonosobo')->firstOrFail();

        $updateRes = $this->actingAs($owner)->put(route('owner.lokasi.update', $lokasi), [
            'nama_lokasi' => 'Taman Kartini Wonosobo Barat',
            'alamat' => 'Wonosobo, Jawa Tengah',
            'deskripsi' => 'Updated',
            'latitude' => -7.3594,
            'longitude' => 109.9021,
        ]);

        $updateRes->assertRedirect(route('owner.lokasi.index'));
        $this->assertDatabaseHas('lokasi_mangkal', [
            'id' => $lokasi->id,
            'nama_lokasi' => 'Taman Kartini Wonosobo Barat',
            'is_active' => false,
        ]);
    }

    public function test_database_seeder_populates_wonosobo_osm_locations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('lokasi_mangkal', ['nama_lokasi' => 'Alun-Alun Wonosobo']);
        $this->assertDatabaseHas('lokasi_mangkal', ['nama_lokasi' => 'Kampus UNSIQ Kalibeber']);
        $this->assertDatabaseHas('lokasi_mangkal', ['nama_lokasi' => 'Terminal Mendolo Wonosobo']);

        $allHaveCoords = LokasiMangkal::all()->every(fn ($l) => $l->latitude !== null && $l->longitude !== null);
        $this->assertTrue($allHaveCoords);
    }

    public function test_driver_rute_saya_index_and_show_render_openstreetmap_with_controls(): void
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

        $rute = Rute::create([
            'owner_id' => $owner->id,
            'driver_id' => $driver->id,
            'nama_rute' => 'Rute Pagi Wonosobo',
            'tanggal_berlaku' => now()->toDateString(),
            'status' => 'aktif',
        ]);

        RuteDetail::create([
            'rute_id' => $rute->id,
            'lokasi_mangkal_id' => $lokasi->id,
            'urutan' => 1,
            'jam_rencana_mulai' => '08:00:00',
            'jam_rencana_selesai' => '10:00:00',
        ]);

        $indexRes = $this->actingAs($driver)->get(route('driver.rute.index'));
        $indexRes->assertOk()
            ->assertSee('driverRuteMap', false)
            ->assertSee('tile.openstreetmap.org', false)
            ->assertSee('World_Imagery', false)
            ->assertSee('bs-osm-glass-stack', false)
            ->assertSee('BrewSpotOSM.attachControls', false)
            ->assertSee('Rute Pagi Wonosobo', false)
            ->assertSee('Alun-Alun Wonosobo', false);

        $showRes = $this->actingAs($driver)->get(route('driver.rute.show', $rute));
        $showRes->assertOk()
            ->assertSee('driverDetailMap', false)
            ->assertSee('bs-osm-glass-stack', false)
            ->assertSee('BrewSpotOSM.attachControls', false)
            ->assertSee('-7.3587052', false)
            ->assertSee('109.9030423', false);
    }
}

