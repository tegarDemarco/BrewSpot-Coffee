<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\BahanBaku;
use App\Models\LokasiMangkal;
use App\Models\Menu;
use App\Models\Restock;
use App\Models\RestockItem;
use App\Models\Rute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RestockController extends Controller
{
    public function index()
    {
        $driver = auth()->user();

        $restocks = Restock::with(['rider', 'lokasiMangkal', 'items'])
            ->where('driver_id', $driver->id)
            ->orderByDesc('created_at')
            ->paginate(12);

        $aktifCount = Restock::where('driver_id', $driver->id)
            ->whereIn('status', ['menunggu', 'diambil', 'diantar'])
            ->count();

        return view('driver.restock.index', compact('restocks', 'aktifCount'));
    }

    public function create()
    {
        $driver = auth()->user();
        $kunjunganAktif = $driver->kunjunganAktif()->with('lokasiMangkal')->first();
        $ruteAktif = Rute::where('driver_id', $driver->id)
            ->where('status', 'aktif')
            ->with(['details.lokasiMangkal', 'details.kunjungan' => fn ($q) => $q->where('driver_id', $driver->id)])
            ->orderByDesc('tanggal_berlaku')
            ->first();
        $lokasi = LokasiMangkal::aktif()->orderBy('nama_lokasi')->get();
        $menus = Menu::aktif()->orderBy('kategori')->orderBy('nama_menu')->get();
        $bahanBaku = BahanBaku::orderBy('nama_bahan')->get();

        return view('driver.restock.create', compact('kunjunganAktif', 'ruteAktif', 'lokasi', 'menus', 'bahanBaku'));
    }

    public function store(Request $r)
    {
        $driver = auth()->user();

        $r->validate([
            'lokasi_mangkal_id' => 'nullable|exists:lokasi_mangkal,id',
            'driver_latitude' => 'nullable|numeric|between:-90,90',
            'driver_longitude' => 'nullable|numeric|between:-180,180',
            'prioritas' => 'required|in:normal,mendesak',
            'catatan_driver' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.item_type' => 'required|in:menu,bahan_baku',
            'items.*.item_id' => 'required|integer',
            'items.*.qty' => 'required|numeric|min:0.1',
            'items.*.satuan' => 'nullable|string|max:50',
        ]);

        $kunjunganAktif = $driver->kunjunganAktif;
        $lokasiId = $r->lokasi_mangkal_id ?: $kunjunganAktif?->lokasi_mangkal_id;
        $lokasiModel = $lokasiId ? LokasiMangkal::find($lokasiId) : null;

        $submittedLat = $r->filled('driver_latitude') ? (float) $r->input('driver_latitude') : null;
        $submittedLng = $r->filled('driver_longitude') ? (float) $r->input('driver_longitude') : null;

        // Ignore coarse IP/VPN coordinates outside Kabupaten Wonosobo and fall back to the selected titik mangkal.
        if (! LokasiMangkal::isWithinWonosobo($submittedLat, $submittedLng)) {
            $submittedLat = ($lokasiModel && LokasiMangkal::isWithinWonosobo($lokasiModel->latitude, $lokasiModel->longitude))
                ? $lokasiModel->latitude
                : null;
            $submittedLng = ($lokasiModel && LokasiMangkal::isWithinWonosobo($lokasiModel->latitude, $lokasiModel->longitude))
                ? $lokasiModel->longitude
                : null;
        }

        $restock = DB::transaction(function () use ($r, $driver, $kunjunganAktif, $lokasiId, $submittedLat, $submittedLng) {
            $restock = Restock::create([
                'driver_id' => $driver->id,
                'kunjungan_id' => $kunjunganAktif?->id,
                'lokasi_mangkal_id' => $lokasiId,
                'driver_latitude' => $submittedLat,
                'driver_longitude' => $submittedLng,
                'created_by' => $driver->id,
                'status' => 'menunggu',
                'prioritas' => $r->prioritas,
                'catatan_driver' => $r->catatan_driver,
            ]);

            foreach ($r->items as $row) {
                if ($row['item_type'] === 'menu') {
                    $menu = Menu::findOrFail($row['item_id']);
                    RestockItem::create([
                        'restock_id' => $restock->id,
                        'item_type' => 'menu',
                        'menu_id' => $menu->id,
                        'nama_item' => $menu->nama_menu,
                        'qty' => $row['qty'],
                        'satuan' => $row['satuan'] ?: 'cup',
                    ]);
                } else {
                    $bahan = BahanBaku::findOrFail($row['item_id']);
                    RestockItem::create([
                        'restock_id' => $restock->id,
                        'item_type' => 'bahan_baku',
                        'bahan_baku_id' => $bahan->id,
                        'nama_item' => $bahan->nama_bahan,
                        'qty' => $row['qty'],
                        'satuan' => $row['satuan'] ?: $bahan->satuan,
                    ]);
                }
            }

            return $restock;
        });

        $lokasiNama = $restock->lokasiMangkal->nama_lokasi ?? 'lapangan';
        $prefix = $r->prioritas === 'mendesak' ? '[MENDESAK] ' : '';

        AppNotification::notifyRiders(
            'Permintaan Restock Baru',
            "{$prefix}{$driver->name} meminta restock ({$restock->items()->count()} item) di {$lokasiNama}.",
            $r->prioritas === 'mendesak' ? 'warning' : 'info',
            'truck',
            route('rider.restock.show', $restock)
        );

        AppNotification::notifyOwners(
            'Request Restock Driver',
            "{$prefix}{$driver->name} mengajukan permintaan restock {$restock->kode_restock} di {$lokasiNama}.",
            $r->prioritas === 'mendesak' ? 'warning' : 'info',
            'package',
            route('owner.restock.show', $restock)
        );

        return redirect()->route('driver.restock.show', $restock)->with('success', 'Permintaan restock terkirim ke Rider!');
    }

    public function show(Restock $restock)
    {
        abort_unless($restock->driver_id === auth()->id(), 403);
        $restock->load(['rider', 'lokasiMangkal', 'kunjungan', 'items.menu', 'items.bahanBaku']);

        return view('driver.restock.show', compact('restock'));
    }

    public function terima(Restock $restock)
    {
        abort_unless($restock->driver_id === auth()->id(), 403);

        if (! in_array($restock->status, ['diambil', 'diantar'], true)) {
            return back()->withErrors(['error' => 'Restock belum siap dikonfirmasi diterima.']);
        }

        $restock->markCompleted();

        if ($restock->rider_id) {
            AppNotification::notifyUser(
                (int) $restock->rider_id,
                'Restock Diterima Driver',
                auth()->user()->name . " mengonfirmasi stok {$restock->kode_restock} telah diterima.",
                'success',
                'check-circle',
                route('rider.restock.show', $restock)
            );
        }

        AppNotification::notifyOwners(
            'Restock Diterima Driver',
            auth()->user()->name . " telah menerima restock {$restock->kode_restock}.",
            'success',
            'check-circle',
            route('owner.restock.show', $restock)
        );

        return back()->with('success', 'Terima kasih! Restock dikonfirmasi selesai.');
    }

    public function batal(Restock $restock)
    {
        abort_unless($restock->driver_id === auth()->id(), 403);

        if ($restock->status !== 'menunggu') {
            return back()->withErrors(['error' => 'Permintaan yang sudah diproses rider tidak dapat dibatalkan sendiri.']);
        }

        $restock->update(['status' => 'dibatalkan']);

        return redirect()->route('driver.restock.index')->with('success', 'Permintaan restock dibatalkan.');
    }
}

