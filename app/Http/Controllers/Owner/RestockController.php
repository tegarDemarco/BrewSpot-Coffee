<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\BahanBaku;
use App\Models\Kunjungan;
use App\Models\LokasiMangkal;
use App\Models\Menu;
use App\Models\Restock;
use App\Models\RestockItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RestockController extends Controller
{
    public function index(Request $r)
    {
        $query = Restock::with(['driver', 'rider', 'lokasiMangkal', 'items']);

        if ($r->filled('status')) {
            $query->where('status', $r->status);
        }
        if ($r->filled('rider_id')) {
            $query->where('rider_id', $r->rider_id);
        }
        if ($r->filled('driver_id')) {
            $query->where('driver_id', $r->driver_id);
        }

        $restocks = $query
            ->orderByRaw("CASE status WHEN 'menunggu' THEN 0 WHEN 'diantar' THEN 1 WHEN 'diambil' THEN 2 WHEN 'selesai' THEN 3 ELSE 4 END")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->appends($r->query());

        $stats = [
            'menunggu' => Restock::where('status', 'menunggu')->count(),
            'berjalan' => Restock::whereIn('status', ['diambil', 'diantar'])->count(),
            'selesai' => Restock::where('status', 'selesai')->count(),
            'rider_aktif' => User::where('role', 'rider')->where('is_active', true)->count(),
        ];

        $riders = User::where('role', 'rider')->orderBy('name')->get();
        $drivers = User::where('role', 'driver')->orderBy('name')->get();

        return view('owner.restock.index', compact('restocks', 'stats', 'riders', 'drivers'));
    }

    public function create()
    {
        $drivers = User::where('role', 'driver')->where('is_active', true)->with('kunjunganAktif.lokasiMangkal')->orderBy('name')->get();
        $riders = User::where('role', 'rider')->where('is_active', true)->orderBy('name')->get();
        $lokasi = LokasiMangkal::aktif()->orderBy('nama_lokasi')->get();
        $menus = Menu::aktif()->orderBy('kategori')->orderBy('nama_menu')->get();
        $bahanBaku = BahanBaku::orderBy('nama_bahan')->get();

        return view('owner.restock.create', compact('drivers', 'riders', 'lokasi', 'menus', 'bahanBaku'));
    }

    public function store(Request $r)
    {
        $r->validate([
            'driver_id' => 'required|exists:users,id',
            'rider_id' => 'nullable|exists:users,id',
            'lokasi_mangkal_id' => 'nullable|exists:lokasi_mangkal,id',
            'prioritas' => 'required|in:normal,mendesak',
            'catatan_driver' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.item_type' => 'required|in:menu,bahan_baku',
            'items.*.item_id' => 'required|integer',
            'items.*.qty' => 'required|numeric|min:0.1',
            'items.*.satuan' => 'nullable|string|max:50',
        ]);

        $driver = User::where('role', 'driver')->findOrFail($r->driver_id);
        $kunjunganAktif = Kunjungan::where('driver_id', $driver->id)->where('status', 'aktif')->first();
        $lokasiId = $r->lokasi_mangkal_id ?: $kunjunganAktif?->lokasi_mangkal_id;

        $assignedRiderId = null;
        if ($r->filled('rider_id')) {
            $rider = User::where('role', 'rider')->where('is_active', true)->findOrFail($r->rider_id);
            $assignedRiderId = $rider->id;
        }

        $restock = DB::transaction(function () use ($r, $driver, $kunjunganAktif, $lokasiId, $assignedRiderId) {
            $restock = Restock::create([
                'driver_id' => $driver->id,
                'rider_id' => $assignedRiderId,
                'kunjungan_id' => $kunjunganAktif?->id,
                'lokasi_mangkal_id' => $lokasiId,
                'created_by' => auth()->id(),
                'status' => $assignedRiderId ? 'diambil' : 'menunggu',
                'prioritas' => $r->prioritas,
                'catatan_driver' => $r->catatan_driver,
                'waktu_diambil' => $assignedRiderId ? now() : null,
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

        if ($assignedRiderId) {
            AppNotification::notifyUser(
                $assignedRiderId,
                'Tugas Restock Baru',
                "Anda ditugaskan mengantar restock {$restock->kode_restock} ke {$driver->name}.",
                $r->prioritas === 'mendesak' ? 'warning' : 'info',
                'truck',
                route('rider.restock.show', $restock)
            );
        } else {
            AppNotification::notifyRiders(
                'Permintaan Restock Baru',
                "Restock {$restock->kode_restock} untuk driver {$driver->name} menunggu diambil rider.",
                $r->prioritas === 'mendesak' ? 'warning' : 'info',
                'truck',
                route('rider.restock.show', $restock)
            );
        }

        return redirect()->route('owner.restock.show', $restock)->with('success', 'Tugas restock berhasil dibuat.');
    }

    public function show(Restock $restock)
    {
        $restock->load(['driver', 'rider', 'lokasiMangkal', 'kunjungan', 'creator', 'items.menu', 'items.bahanBaku']);
        $riders = User::where('role', 'rider')->where('is_active', true)->orderBy('name')->get();

        return view('owner.restock.show', compact('restock', 'riders'));
    }

    public function assign(Request $r, Restock $restock)
    {
        if (in_array($restock->status, ['selesai', 'dibatalkan'], true)) {
            return back()->withErrors(['error' => 'Restock sudah selesai atau dibatalkan.']);
        }

        $r->validate(['rider_id' => 'required|exists:users,id']);
        $rider = User::where('role', 'rider')->where('is_active', true)->findOrFail($r->rider_id);

        $restock->update([
            'rider_id' => $rider->id,
            'status' => $restock->status === 'menunggu' ? 'diambil' : $restock->status,
            'waktu_diambil' => $restock->waktu_diambil ?? now(),
        ]);

        AppNotification::notifyUser(
            $rider->id,
            'Penugasan Restock',
            "Owner menugaskan Anda mengantar restock {$restock->kode_restock} ke {$restock->driver->name}.",
            $restock->prioritas === 'mendesak' ? 'warning' : 'info',
            'truck',
            route('rider.restock.show', $restock)
        );

        return back()->with('success', "Restock berhasil ditugaskan ke {$rider->name}.");
    }

    public function cancel(Restock $restock)
    {
        if (in_array($restock->status, ['selesai', 'dibatalkan'], true)) {
            return back()->withErrors(['error' => 'Restock tidak dapat dibatalkan.']);
        }

        $restock->update(['status' => 'dibatalkan']);

        if ($restock->rider_id) {
            AppNotification::notifyUser(
                (int) $restock->rider_id,
                'Restock Dibatalkan',
                "Pengantaran restock {$restock->kode_restock} telah dibatalkan oleh pemilik usaha.",
                'warning',
                'x-circle',
                route('rider.restock.show', $restock)
            );
        }

        AppNotification::notifyUser(
            (int) $restock->driver_id,
            'Restock Dibatalkan',
            "Permintaan restock {$restock->kode_restock} telah dibatalkan oleh pemilik usaha.",
            'warning',
            'x-circle',
            route('driver.restock.show', $restock)
        );

        return back()->with('success', 'Restock berhasil dibatalkan.');
    }
}

