<?php

namespace App\Http\Controllers\Rider;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Kunjungan;
use App\Models\Restock;
use Illuminate\Http\Request;

class RestockController extends Controller
{
    public function index(Request $r)
    {
        $rider = auth()->user();
        $filter = $r->input('filter', 'aktif');

        $query = Restock::with(['driver', 'rider', 'lokasiMangkal', 'items']);

        if ($filter === 'menunggu') {
            $query->where('status', 'menunggu');
        } elseif ($filter === 'saya') {
            $query->where('rider_id', $rider->id)->whereIn('status', ['diambil', 'diantar']);
        } elseif ($filter === 'selesai') {
            $query->where('rider_id', $rider->id)->where('status', 'selesai');
        } elseif ($filter === 'dibatalkan') {
            $query->where('status', 'dibatalkan');
        } elseif ($filter === 'aktif') {
            $query->where(function ($q) use ($rider) {
                $q->where('status', 'menunggu')
                    ->orWhere(function ($q2) use ($rider) {
                        $q2->where('rider_id', $rider->id)->whereIn('status', ['diambil', 'diantar']);
                    });
            });
        }

        $restocks = $query
            ->orderByRaw("CASE WHEN prioritas = 'mendesak' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE status WHEN 'diantar' THEN 0 WHEN 'diambil' THEN 1 WHEN 'menunggu' THEN 2 WHEN 'selesai' THEN 3 ELSE 4 END")
            ->orderByDesc('created_at')
            ->paginate(12)
            ->appends($r->query());

        $counts = [
            'menunggu' => Restock::where('status', 'menunggu')->count(),
            'saya' => Restock::where('rider_id', $rider->id)->whereIn('status', ['diambil', 'diantar'])->count(),
            'selesai' => Restock::where('rider_id', $rider->id)->where('status', 'selesai')->count(),
        ];

        return view('rider.restock.index', compact('restocks', 'filter', 'counts'));
    }

    public function show(Restock $restock)
    {
        $rider = auth()->user();
        if ($restock->rider_id !== null && $restock->rider_id !== $rider->id && $restock->status !== 'menunggu') {
            abort(403, 'Tugas restock ini ditugaskan ke rider lain.');
        }

        $restock->load(['driver', 'rider', 'lokasiMangkal', 'kunjungan', 'creator', 'items.menu', 'items.bahanBaku']);

        return view('rider.restock.show', compact('restock'));
    }

    public function ambil(Restock $restock)
    {
        $rider = auth()->user();

        if ($restock->status !== 'menunggu') {
            return back()->withErrors(['error' => 'Permintaan restock ini sudah diambil atau tidak tersedia.']);
        }

        if ($restock->rider_id !== null && $restock->rider_id !== $rider->id) {
            return back()->withErrors(['error' => 'Tugas restock ini sudah ditugaskan ke rider lain.']);
        }

        $restock->update([
            'rider_id' => $rider->id,
            'status' => 'diambil',
            'waktu_diambil' => now(),
        ]);

        AppNotification::notifyUser(
            (int) $restock->driver_id,
            'Rider Menyiapkan Restock',
            "{$rider->name} mengambil permintaan restock {$restock->kode_restock} dan sedang menyiapkan stok.",
            'info',
            'truck',
            route('driver.restock.show', $restock)
        );

        AppNotification::notifyOwners(
            'Restock Diambil Rider',
            "{$rider->name} mengambil tugas restock {$restock->kode_restock} untuk {$restock->driver->name}.",
            'info',
            'truck',
            route('owner.restock.show', $restock)
        );

        return back()->with('success', 'Tugas restock berhasil diambil! Segera siapkan stok lalu klik Mulai Antar.');
    }

    public function antar(Restock $restock)
    {
        $rider = auth()->user();
        abort_unless($restock->rider_id === $rider->id, 403);

        if ($restock->status !== 'diambil') {
            return back()->withErrors(['error' => 'Hanya tugas berstatus Stok Diambil yang dapat mulai diantar.']);
        }

        $restock->update([
            'status' => 'diantar',
            'waktu_diantar' => now(),
        ]);

        $lokasiNama = $restock->lokasiMangkal->nama_lokasi ?? 'lokasi driver';
        AppNotification::notifyUser(
            (int) $restock->driver_id,
            'Rider Sedang Menuju Lokasi Anda',
            "{$rider->name} sedang mengantar restock {$restock->kode_restock} ke {$lokasiNama}.",
            'info',
            'map-pin',
            route('driver.restock.show', $restock)
        );

        return back()->with('success', 'Status diperbarui: Anda sedang menuju lokasi driver.');
    }

    public function selesai(Request $r, Restock $restock)
    {
        $rider = auth()->user();
        abort_unless($restock->rider_id === $rider->id, 403);

        if (! in_array($restock->status, ['diambil', 'diantar'], true)) {
            return back()->withErrors(['error' => 'Status restock ini tidak dapat diselesaikan.']);
        }

        $r->validate([
            'catatan_rider' => 'nullable|string|max:500',
        ]);

        $warnings = $restock->markCompleted($r->input('catatan_rider'));

        $lokasiNama = $restock->lokasiMangkal->nama_lokasi ?? 'lokasi driver';
        AppNotification::notifyUser(
            (int) $restock->driver_id,
            'Restock Telah Diantarkan',
            "{$rider->name} menyelesaikan pengantaran restock {$restock->kode_restock} di {$lokasiNama}.",
            'success',
            'check-circle',
            route('driver.restock.show', $restock)
        );

        AppNotification::notifyOwners(
            'Pengantaran Restock Selesai',
            "{$rider->name} telah mengantarkan restock {$restock->kode_restock} ke {$restock->driver->name} di {$lokasiNama}.",
            'success',
            'check-circle',
            route('owner.restock.show', $restock)
        );

        $msg = 'Pengantaran restock selesai! Stok gudang bahan baku telah disesuaikan.';
        if (! empty($warnings)) {
            $msg .= ' Peringatan stok menipis: ' . implode('; ', $warnings) . '.';
        }

        return redirect()->route('rider.restock.show', $restock)->with('success', $msg);
    }

    public function batal(Request $r, Restock $restock)
    {
        $rider = auth()->user();
        abort_unless($restock->rider_id === $rider->id, 403);

        if (! in_array($restock->status, ['diambil', 'diantar'], true)) {
            return back()->withErrors(['error' => 'Restock tidak dapat dilepas/dibatalkan pada status ini.']);
        }

        // Return task back to waiting queue so another rider can pick it up.
        $restock->update([
            'rider_id' => null,
            'status' => 'menunggu',
            'waktu_diambil' => null,
            'waktu_diantar' => null,
            'catatan_rider' => $r->input('catatan_rider') ?: $restock->catatan_rider,
        ]);

        AppNotification::notifyOwners(
            'Tugas Restock Dikembalikan ke Antrian',
            "{$rider->name} mengembalikan tugas restock {$restock->kode_restock} ke antrian menunggu.",
            'warning',
            'alert-triangle',
            route('owner.restock.show', $restock)
        );

        return redirect()->route('rider.restock.index')->with('success', 'Tugas restock dikembalikan ke antrian.');
    }

    public function peta()
    {
        $rider = auth()->user();

        $activeDrivers = Kunjungan::with(['driver:id,name,phone', 'lokasiMangkal'])
            ->where('status', 'aktif')
            ->get();

        $openRestocks = Restock::with(['driver:id,name,phone', 'rider:id,name', 'lokasiMangkal', 'items'])
            ->whereIn('status', ['menunggu', 'diambil', 'diantar'])
            ->orderByRaw("CASE WHEN prioritas = 'mendesak' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();

        return view('rider.peta', compact('activeDrivers', 'openRestocks', 'rider'));
    }

    public function riwayat()
    {
        $rider = auth()->user();

        $riwayat = Restock::with(['driver', 'lokasiMangkal', 'items'])
            ->where('rider_id', $rider->id)
            ->whereIn('status', ['selesai', 'dibatalkan'])
            ->orderByDesc('updated_at')
            ->paginate(15);

        return view('rider.riwayat', compact('riwayat'));
    }
}

