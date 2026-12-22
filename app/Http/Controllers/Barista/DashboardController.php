<?php

namespace App\Http\Controllers\Barista;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\MenuProduction;
use App\Models\Restock;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $barista = auth()->user();
        $today = Carbon::today();

        $produksiHariIni = MenuProduction::where('status', 'selesai')
            ->whereDate('waktu_selesai', $today)
            ->sum('qty_hasil');

        $batchHariIni = MenuProduction::whereDate('waktu_produksi', $today)->count();
        $sedangDiproses = MenuProduction::with('menu')
            ->where('barista_id', $barista->id)
            ->where('status', 'diproses')
            ->orderByDesc('waktu_produksi')
            ->first();

        $totalStokSiap = Menu::aktif()->sum('stok_produksi');
        $menuStokRendah = Menu::aktif()->whereRaw('stok_produksi <= stok_minimum')->orderBy('stok_produksi')->get();
        $bahanMenipis = BahanBaku::whereRaw('stok <= stok_minimum')->orderBy('stok')->get();

        $kebutuhanRestockMenu = Restock::with(['driver', 'items' => fn ($q) => $q->where('item_type', 'menu')])
            ->whereIn('status', ['menunggu', 'diambil', 'diantar'])
            ->whereHas('items', fn ($q) => $q->where('item_type', 'menu'))
            ->orderByRaw("CASE WHEN prioritas = 'mendesak' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $recentProductions = MenuProduction::with(['menu', 'barista', 'materials'])
            ->orderByDesc('waktu_produksi')
            ->limit(6)
            ->get();

        return view('barista.dashboard', compact(
            'produksiHariIni',
            'batchHariIni',
            'sedangDiproses',
            'totalStokSiap',
            'menuStokRendah',
            'bahanMenipis',
            'kebutuhanRestockMenu',
            'recentProductions'
        ));
    }
}

