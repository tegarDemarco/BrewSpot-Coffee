<?php

namespace App\Http\Controllers\Rider;

use App\Http\Controllers\Controller;
use App\Models\Kunjungan;
use App\Models\Restock;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $rider = auth()->user();
        $today = Carbon::today();

        $tugasAktif = Restock::with(['driver', 'lokasiMangkal', 'items'])
            ->where('rider_id', $rider->id)
            ->whereIn('status', ['diambil', 'diantar'])
            ->orderByDesc('updated_at')
            ->first();

        $antrianMenunggu = Restock::with(['driver', 'lokasiMangkal', 'items'])
            ->where('status', 'menunggu')
            ->orderByRaw("CASE WHEN prioritas = 'mendesak' THEN 0 ELSE 1 END")
            ->orderBy('created_at')
            ->limit(6)
            ->get();

        $countMenunggu = Restock::where('status', 'menunggu')->count();
        $countTugasSaya = Restock::where('rider_id', $rider->id)
            ->whereIn('status', ['diambil', 'diantar'])
            ->count();
        $countSelesaiHariIni = Restock::where('rider_id', $rider->id)
            ->where('status', 'selesai')
            ->whereDate('waktu_selesai', $today)
            ->count();
        $driverAktifLapangan = Kunjungan::where('status', 'aktif')->count();

        $riwayatSingkat = Restock::with(['driver', 'lokasiMangkal', 'items'])
            ->where('rider_id', $rider->id)
            ->where('status', 'selesai')
            ->orderByDesc('waktu_selesai')
            ->limit(5)
            ->get();

        return view('rider.dashboard', compact(
            'tugasAktif',
            'antrianMenunggu',
            'countMenunggu',
            'countTugasSaya',
            'countSelesaiHariIni',
            'driverAktifLapangan',
            'riwayatSingkat'
        ));
    }
}

