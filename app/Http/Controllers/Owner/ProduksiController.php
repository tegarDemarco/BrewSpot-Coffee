<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuProduction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ProduksiController extends Controller
{
    public function index(Request $r)
    {
        $query = MenuProduction::with(['menu', 'barista', 'materials']);

        if ($r->filled('status')) {
            $query->where('status', $r->status);
        }
        if ($r->filled('barista_id')) {
            $query->where('barista_id', $r->barista_id);
        }
        if ($r->filled('menu_id')) {
            $query->where('menu_id', $r->menu_id);
        }

        $productions = $query->orderByDesc('waktu_produksi')->paginate(15)->appends($r->query());
        $menus = Menu::orderBy('nama_menu')->get();
        $baristas = User::where('role', 'barista')->orderBy('name')->get();

        $stats = [
            'produksi_hari_ini' => MenuProduction::where('status', 'selesai')->whereDate('waktu_selesai', Carbon::today())->sum('qty_hasil'),
            'total_stok_siap' => Menu::aktif()->sum('stok_produksi'),
            'menu_stok_rendah' => Menu::aktif()->whereRaw('stok_produksi <= stok_minimum')->count(),
            'barista_aktif' => User::where('role', 'barista')->where('is_active', true)->count(),
        ];

        return view('owner.produksi.index', compact('productions', 'menus', 'baristas', 'stats'));
    }
}

