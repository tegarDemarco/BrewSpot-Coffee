<?php

namespace App\Http\Controllers\Barista;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\MenuProduction;
use App\Models\MenuProductionMaterial;
use App\Models\Restock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProduksiController extends Controller
{
    public function index(Request $r)
    {
        $query = MenuProduction::with(['menu', 'barista', 'materials']);

        if ($r->filled('status')) {
            $query->where('status', $r->status);
        }
        if ($r->filled('menu_id')) {
            $query->where('menu_id', $r->menu_id);
        }

        $productions = $query
            ->orderByRaw("CASE status WHEN 'diproses' THEN 0 WHEN 'selesai' THEN 1 ELSE 2 END")
            ->orderByDesc('waktu_produksi')
            ->paginate(15)
            ->appends($r->query());

        $menus = Menu::orderBy('nama_menu')->get();
        $counts = [
            'diproses' => MenuProduction::where('status', 'diproses')->count(),
            'selesai' => MenuProduction::where('status', 'selesai')->count(),
            'total_stok' => Menu::aktif()->sum('stok_produksi'),
        ];

        return view('barista.produksi.index', compact('productions', 'menus', 'counts'));
    }

    public function create(Request $r)
    {
        $menus = Menu::aktif()->orderBy('kategori')->orderBy('nama_menu')->get();
        $bahanBaku = BahanBaku::orderBy('nama_bahan')->get();
        $selectedMenuId = $r->input('menu_id');

        return view('barista.produksi.create', compact('menus', 'bahanBaku', 'selectedMenuId'));
    }

    public function store(Request $r)
    {
        $r->validate([
            'menu_id' => 'required|exists:menus,id',
            'qty_hasil' => 'required|numeric|min:1',
            'satuan' => 'nullable|string|max:40',
            'status' => 'required|in:diproses,selesai',
            'catatan' => 'nullable|string|max:500',
            'materials' => 'nullable|array',
            'materials.*.bahan_baku_id' => 'required_with:materials|exists:bahan_baku,id',
            'materials.*.qty_digunakan' => 'required_with:materials|numeric|min:0.01',
        ]);

        $barista = auth()->user();
        $menu = Menu::findOrFail($r->menu_id);

        $production = DB::transaction(function () use ($r, $barista, $menu) {
            $prod = MenuProduction::create([
                'barista_id' => $barista->id,
                'menu_id' => $menu->id,
                'qty_hasil' => $r->qty_hasil,
                'satuan' => $r->satuan ?: 'cup',
                'status' => 'diproses',
                'catatan' => $r->catatan,
                'waktu_produksi' => now(),
            ]);

            foreach ($r->input('materials', []) as $mat) {
                if (empty($mat['bahan_baku_id']) || empty($mat['qty_digunakan'])) {
                    continue;
                }
                $bahan = BahanBaku::findOrFail($mat['bahan_baku_id']);
                MenuProductionMaterial::create([
                    'production_id' => $prod->id,
                    'bahan_baku_id' => $bahan->id,
                    'nama_bahan' => $bahan->nama_bahan,
                    'qty_digunakan' => $mat['qty_digunakan'],
                    'satuan' => $bahan->satuan,
                ]);
            }

            return $prod;
        });

        $warnings = [];
        if ($r->status === 'selesai') {
            $warnings = $production->completeProduction();

            AppNotification::notifyOwners(
                'Produksi Produk Selesai',
                "{$barista->name} memproduksi {$production->qty_hasil} {$production->satuan} {$menu->nama_menu} (Stok siap antar: {$menu->fresh()->stok_produksi} {$production->satuan}).",
                'success',
                'coffee',
                route('owner.produksi.index')
            );

            AppNotification::notifyRiders(
                'Stok Produk Baru Tersedia',
                "Barista {$barista->name} selesai memproduksi {$production->qty_hasil} {$production->satuan} {$menu->nama_menu} siap untuk direstock ke driver.",
                'info',
                'package',
                route('rider.restock.index')
            );
        }

        $msg = $r->status === 'selesai'
            ? "Produksi {$production->kode_produksi} selesai! Stok {$menu->nama_menu} bertambah {$production->qty_hasil} {$production->satuan}."
            : "Batch produksi {$production->kode_produksi} sedang diproses.";

        if (! empty($warnings)) {
            $msg .= ' Peringatan bahan menipis: ' . implode('; ', $warnings) . '.';
        }

        return redirect()->route('barista.produksi.show', $production)->with('success', $msg);
    }

    public function show(MenuProduction $produksi)
    {
        $produksi->load(['menu', 'barista', 'materials.bahanBaku']);

        return view('barista.produksi.show', compact('produksi'));
    }

    public function selesai(MenuProduction $produksi)
    {
        abort_unless($produksi->barista_id === auth()->id(), 403);

        if ($produksi->status !== 'diproses') {
            return back()->withErrors(['error' => 'Batch produksi ini sudah selesai atau dibatalkan.']);
        }

        $warnings = $produksi->completeProduction();
        $menu = $produksi->menu;

        AppNotification::notifyOwners(
            'Produksi Produk Selesai',
            auth()->user()->name . " menyelesaikan produksi {$produksi->qty_hasil} {$produksi->satuan} {$menu->nama_menu}.",
            'success',
            'coffee',
            route('owner.produksi.index')
        );

        AppNotification::notifyRiders(
            'Stok Produk Baru Tersedia',
            "Stok baru {$menu->nama_menu} ({$produksi->qty_hasil} {$produksi->satuan}) siap diambil dari basecamp untuk restock driver.",
            'info',
            'package',
            route('rider.restock.index')
        );

        $msg = "Produksi {$produksi->kode_produksi} selesai dan stok {$menu->nama_menu} telah diperbarui.";
        if (! empty($warnings)) {
            $msg .= ' Peringatan bahan menipis: ' . implode('; ', $warnings) . '.';
        }

        return back()->with('success', $msg);
    }

    public function batal(MenuProduction $produksi)
    {
        abort_unless($produksi->barista_id === auth()->id(), 403);

        if ($produksi->status !== 'diproses') {
            return back()->withErrors(['error' => 'Hanya batch berstatus Sedang Diproduksi yang dapat dibatalkan.']);
        }

        $produksi->update(['status' => 'dibatalkan']);

        return redirect()->route('barista.produksi.index')->with('success', 'Batch produksi dibatalkan.');
    }

    public function stok()
    {
        $menus = Menu::orderBy('stok_produksi')->orderBy('nama_menu')->get();
        $bahanBaku = BahanBaku::orderBy('stok')->orderBy('nama_bahan')->get();
        $restockNeeds = Restock::with(['driver', 'lokasiMangkal', 'items' => fn ($q) => $q->where('item_type', 'menu')])
            ->whereIn('status', ['menunggu', 'diambil', 'diantar'])
            ->whereHas('items', fn ($q) => $q->where('item_type', 'menu'))
            ->orderByRaw("CASE WHEN prioritas = 'mendesak' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();

        return view('barista.stok', compact('menus', 'bahanBaku', 'restockNeeds'));
    }
}

