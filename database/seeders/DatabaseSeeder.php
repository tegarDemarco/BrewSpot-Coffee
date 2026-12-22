<?php
namespace Database\Seeders;
use App\Models\{User, LokasiMangkal, Menu, MenuProduction, Rute, RuteDetail, Kunjungan, Sale, SaleDetail, Restock, RestockItem};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        // Users
        $owner = User::create([
            'name' => 'Pemilik BrewSpot', 'email' => 'owner@brewspot.id',
            'password' => Hash::make('password'), 'role' => 'owner', 'is_active' => true,
        ]);
        $driver1 = User::create([
            'name' => 'Budi Santoso', 'email' => 'budi@brewspot.id',
            'password' => Hash::make('password'), 'role' => 'driver', 'is_active' => true, 'phone' => '081234567890',
        ]);
        $driver2 = User::create([
            'name' => 'Siti Rahayu', 'email' => 'siti@brewspot.id',
            'password' => Hash::make('password'), 'role' => 'driver', 'is_active' => true, 'phone' => '082345678901',
        ]);
        $rider1 = User::create([
            'name' => 'Andi Pratama', 'email' => 'rider@brewspot.id',
            'password' => Hash::make('password'), 'role' => 'rider', 'is_active' => true, 'phone' => '083456789012',
        ]);

        $barista1 = User::create([
            'name' => 'Raka Wijaya', 'email' => 'barista@brewspot.id',
            'password' => Hash::make('password'), 'role' => 'barista', 'is_active' => true, 'phone' => '084567890123',
        ]);

        // Lokasi (Kabupaten Wonosobo, Jawa Tengah - OpenStreetMap)
        $lokasiData = [
            [
                'Kampus UNSIQ Kalibeber',
                'Jl. Kalibeber, Ngebrak, Kec. Mojotengah, Kab. Wonosobo, Jawa Tengah 56319',
                'Area mahasiswa UNSIQ Wonosobo, ramai pagi hingga sore hari',
                -7.3298078,
                109.9015305,
            ],
            [
                'Kawasan Perkantoran Pemda Wonosobo',
                'Jl. Soekarno Hatta, Wonosobo Timur, Kec. Wonosobo, Kab. Wonosobo, Jawa Tengah',
                'Kawasan Kantor Bupati & perkantoran pusat, ramai jam kerja dan makan siang',
                -7.3607869,
                109.9039469,
            ],
            [
                'Alun-Alun Wonosobo',
                'Jl. Pemuda, Jlegong, Kec. Wonosobo, Kab. Wonosobo, Jawa Tengah 56311',
                'Pusat keramaian kota Wonosobo, strategis untuk mangkal sore dan malam',
                -7.3587052,
                109.9030423,
            ],
            [
                'Pasar Induk Wonosobo',
                'Jl. Jenderal Ahmad Yani, Jlegong, Kec. Wonosobo, Kab. Wonosobo, Jawa Tengah 56311',
                'Pusat perdagangan pagi dan siang hari dengan mobilitas tinggi',
                -7.3626523,
                109.9019097,
            ],
            [
                'Taman Fatmawati Wonosobo',
                'Ngampel, Tawangsari, Kec. Wonosobo, Kab. Wonosobo, Jawa Tengah',
                'Area taman rekreasi keluarga di selatan kota, cocok untuk santai sore',
                -7.3910145,
                109.8928205,
            ],
            [
                'Terminal Mendolo Wonosobo',
                'Jl. Raya Kertek, Mendolo, Ngasinan, Kec. Wonosobo, Jawa Tengah 56313',
                'Titik transit penumpang & jalur wisata arah Kertek dan Dieng',
                -7.3677503,
                109.9244498,
            ],
            [
                'Kawasan Wisata Kejajar (Jalur Dieng)',
                'Kec. Kejajar, Kab. Wonosobo, Jawa Tengah',
                'Jalur utama wisatawan menuju Dataran Tinggi Dieng, potensial untuk kopi hangat',
                -7.2471954,
                109.9527812,
            ],
        ];
        $lokasi = [];
        foreach ($lokasiData as $l) {
            $lokasi[] = LokasiMangkal::create([
                'nama_lokasi' => $l[0],
                'alamat'      => $l[1],
                'deskripsi'   => $l[2],
                'latitude'    => $l[3],
                'longitude'   => $l[4],
                'is_active'   => true,
            ]);
        }

        // Menu
        $menuData = [
            ['Kopi Hitam', 'Kopi hitam original tanpa gula', 8000, 'kopi'],
            ['Kopi Susu', 'Kopi susu manis creamy', 12000, 'kopi'],
            ['Cappuccino', 'Cappuccino dengan foam susu', 15000, 'kopi'],
            ['Es Kopi', 'Kopi dingin segar', 13000, 'kopi'],
            ['Teh Tarik', 'Teh susu kental manis tarik', 8000, 'non-kopi'],
            ['Cokelat Panas', 'Minuman cokelat hangat', 12000, 'non-kopi'],
        ];
        $menus = [];
        foreach ($menuData as $idx => $m) {
            $menus[] = Menu::create([
                'nama_menu' => $m[0],
                'deskripsi' => $m[1],
                'harga' => $m[2],
                'kategori' => $m[3],
                'stok_produksi' => $idx === 2 ? 6 : 25,
                'stok_minimum' => 10,
                'is_active' => true,
            ]);
        }

        // Rute + data historis
        $dates = [Carbon::now()->subDays(7), Carbon::now()->subDays(3), Carbon::now()->subDays(1), Carbon::today()];
        foreach ($dates as $date) {
            $rute = Rute::create([
                'owner_id'=>$owner->id,'driver_id'=>$driver1->id,
                'nama_rute' => 'Rute Harian ' . $date->format('d M'),
                'tanggal_berlaku' => $date->format('Y-m-d'),
                'status' => $date->isToday() ? 'aktif' : 'selesai',
            ]);
            $selectedLokasi = [$lokasi[0], $lokasi[1], $lokasi[2]];
            foreach ($selectedLokasi as $idx => $lok) {
                RuteDetail::create([
                    'rute_id' => $rute->id,
                    'lokasi_mangkal_id' => $lok->id,
                    'urutan' => $idx + 1,
                    'jam_rencana_mulai'  => ['08:00:00','11:00:00','16:00:00'][$idx],
                    'jam_rencana_selesai'=> ['10:00:00','13:00:00','18:00:00'][$idx],
                ]);
            }
            if (!$date->isToday()) {
                foreach ($selectedLokasi as $lok) {
                    $waktuMulai = Carbon::parse($date->format('Y-m-d') . ' 08:00:00');
                    $k = Kunjungan::create([
                        'driver_id' => $driver1->id,
                        'rute_id'   => $rute->id,
                        'lokasi_mangkal_id' => $lok->id,
                        'waktu_mulai'  => $waktuMulai,
                        'waktu_selesai'=> $waktuMulai->copy()->addHours(2),
                        'status' => 'selesai',
                    ]);
                    // Buat 2–4 transaksi per kunjungan
                    for ($t = 0; $t < rand(2,4); $t++) {
                        $m1 = $menus[rand(0,3)]; $m2 = $menus[rand(0,5)];
                        $qty1 = rand(1,3); $qty2 = rand(1,2);
                        $total = ($m1->harga * $qty1) + ($m2->harga * $qty2);
                        $sale = Sale::create([
                            'kunjungan_id' => $k->id,
                            'total' => $total,
                            'metode_pembayaran' => ['tunai','qris'][rand(0,1)],
                            'status' => 'valid',
                        ]);
                        SaleDetail::create(['sale_id'=>$sale->id,'menu_id'=>$m1->id,'qty'=>$qty1,'harga_satuan'=>$m1->harga,'subtotal'=>$m1->harga*$qty1]);
                        SaleDetail::create(['sale_id'=>$sale->id,'menu_id'=>$m2->id,'qty'=>$qty2,'harga_satuan'=>$m2->harga,'subtotal'=>$m2->harga*$qty2]);
                    }
                }
            }
        }

        // Sample Restock untuk Rider
        $restockSample = Restock::create([
            'driver_id' => $driver1->id,
            'lokasi_mangkal_id' => $lokasi[2]->id, // Alun-Alun Wonosobo
            'created_by' => $driver1->id,
            'status' => 'menunggu',
            'prioritas' => 'mendesak',
            'catatan_driver' => 'Stok kopi susu & es mulai menipis, mohon segera diantar ke Alun-Alun Wonosobo.',
        ]);
        RestockItem::create([
            'restock_id' => $restockSample->id,
            'item_type' => 'menu',
            'menu_id' => $menus[1]->id,
            'nama_item' => $menus[1]->nama_menu,
            'qty' => 20,
            'satuan' => 'cup',
        ]);

        // Sample Produksi Barista
        MenuProduction::create([
            'barista_id' => $barista1->id,
            'menu_id' => $menus[1]->id,
            'qty_hasil' => 25,
            'satuan' => 'cup',
            'stok_ditambahkan' => true,
            'bahan_dipotong' => false,
            'status' => 'selesai',
            'catatan' => 'Batch pagi siap dikirim rider ke titik mangkal.',
            'waktu_produksi' => now()->subHours(2),
            'waktu_selesai' => now()->subHour(),
        ]);
    }
}
