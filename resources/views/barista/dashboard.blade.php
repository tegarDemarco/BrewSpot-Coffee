@extends('layouts.app')
@section('title','Dashboard Barista')
@section('page-title','Dashboard Barista')
@section('page-sub','Halo ' . auth()->user()->name . ', kelola produksi produk BrewSpot hari ini')

@section('content')
@php $barista = auth()->user(); @endphp

<div class="page-header">
    <div>
        <h1>Halo, {{ Str::words($barista->name, 1, '') }}</h1>
        <p>{{ now()->locale('id')->isoFormat('dddd, D MMMM Y') }}</p>
    </div>
    <div class="action-bar">
        <a href="{{ route('barista.stok') }}" class="btn btn-outline btn-sm"><x-icon name="package" :size="14" /> Stok Produk &amp; Bahan</a>
        <a href="{{ route('barista.produksi.create') }}" class="btn btn-primary btn-sm">+ Catat Produksi Baru</a>
    </div>
</div>

@if($sedangDiproses)
<div class="kunjungan-hero">
    <div class="kj-status" style="display:inline-flex;align-items:center;gap:6px">
        <span style="width:8px;height:8px;border-radius:50%;background:#4ade80;display:inline-block"></span>
        SEDANG DIPRODUKSI
    </div>
    <h2>{{ $sedangDiproses->menu->nama_menu ?? 'Produk' }} ({{ rtrim(rtrim(number_format($sedangDiproses->qty_hasil, 2, ',', '.'), '0'), ',') }} {{ $sedangDiproses->satuan }})</h2>
    <p>{{ $sedangDiproses->kode_produksi }} • Mulai {{ $sedangDiproses->waktu_produksi->format('H:i') }}</p>
    <div style="display:flex;gap:10px;margin-top:14px;flex-wrap:wrap">
        <a href="{{ route('barista.produksi.show', $sedangDiproses) }}" class="btn btn-outline">Detail Batch</a>
        <form method="POST" action="{{ route('barista.produksi.selesai', $sedangDiproses) }}">
            @csrf
            <button type="submit" class="btn btn-primary"><x-icon name="check-circle" :size="15" /> Selesaikan &amp; Tambah ke Stok</button>
        </form>
    </div>
</div>
@endif

<div class="stat-grid">
    <div class="stat-card blue">
        <div class="stat-icon"><x-icon name="coffee" :size="20" /></div>
        <div class="stat-value">{{ number_format($produksiHariIni, 0, ',', '.') }}</div>
        <div class="stat-label">Produk Diproduksi Hari Ini</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><x-icon name="package" :size="20" /></div>
        <div class="stat-value">{{ number_format($totalStokSiap, 0, ',', '.') }}</div>
        <div class="stat-label">Total Stok Produk Siap Antar</div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><x-icon name="alert-triangle" :size="20" /></div>
        <div class="stat-value">{{ $menuStokRendah->count() }}</div>
        <div class="stat-label">Produk Perlu Diproduksi</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon"><x-icon name="clipboard" :size="20" /></div>
        <div class="stat-value">{{ $batchHariIni }}</div>
        <div class="stat-label">Batch Produksi Hari Ini</div>
    </div>
</div>

<div class="grid-col-6-6" style="margin-bottom:20px">
    <!-- PRODUK PERLU DIPRODUKSI -->
    <div class="card">
        <div class="card-header">
            <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="alert-triangle" :size="16" /> Produk Perlu Diproduksi</h3>
            <a href="{{ route('barista.stok') }}" class="btn btn-ghost btn-sm">Semua Stok →</a>
        </div>
        <div class="card-body" style="padding:12px">
            @forelse($menuStokRendah as $m)
            <div class="lokasi-list-item">
                <div class="lokasi-thumb" style="background:var(--accent-soft);color:#92400e"><x-icon name="coffee" :size="20" /></div>
                <div class="lokasi-info">
                    <strong>{{ $m->nama_menu }}</strong>
                    <span>Tersisa {{ rtrim(rtrim(number_format($m->stok_produksi, 2, ',', '.'), '0'), ',') }} cup • Minimum {{ rtrim(rtrim(number_format($m->stok_minimum, 2, ',', '.'), '0'), ',') }} cup</span>
                </div>
                <a href="{{ route('barista.produksi.create', ['menu_id' => $m->id]) }}" class="btn btn-xs btn-primary">Produksi</a>
            </div>
            @empty
            <div class="empty-state" style="padding:30px 0">
                <div class="ei"><x-icon name="check-circle" :size="24" /></div>
                <p>Semua stok produk jadi dalam batas aman</p>
            </div>
            @endforelse
        </div>
    </div>

    <!-- KEBUTUHAN RESTOCK PRODUK DARI RIDER / DRIVER -->
    <div class="card">
        <div class="card-header">
            <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="truck" :size="16" /> Permintaan Restock Produk Aktif</h3>
            <a href="{{ route('barista.stok') }}" class="btn btn-ghost btn-sm">Detail →</a>
        </div>
        <div class="card-body" style="padding:12px">
            @forelse($kebutuhanRestockMenu as $rk)
            <div class="lokasi-list-item">
                <div class="lokasi-thumb" style="background:{{ $rk->prioritas==='mendesak' ? 'var(--red)' : 'var(--yellow)' }};color:{{ $rk->prioritas==='mendesak' ? '#fff' : 'var(--ink)' }}">
                    <x-icon name="package" :size="20" />
                </div>
                <div class="lokasi-info">
                    <strong>{{ $rk->kode_restock }} • {{ $rk->driver->name ?? 'Driver' }}</strong>
                    <span>
                        {{ $rk->items->map(fn($i) => $i->nama_item . ' (' . rtrim(rtrim(number_format($i->qty, 2, ',', '.'), '0'), ',') . ' ' . $i->satuan . ')')->implode(', ') }}
                    </span>
                    <div style="margin-top:4px;display:flex;gap:5px">
                        <span class="badge {{ $rk->status_badge_class }}">{{ $rk->status_label }}</span>
                        @if($rk->prioritas==='mendesak') <span class="badge badge-red">Mendesak</span> @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="empty-state" style="padding:30px 0">
                <div class="ei"><x-icon name="truck" :size="24" /></div>
                <p>Belum ada permintaan restock produk dari lapangan</p>
            </div>
            @endforelse
        </div>
    </div>
</div>

<!-- RIWAYAT PRODUKSI TERBARU -->
<div class="card">
    <div class="card-header">
        <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="clipboard" :size="16" /> Produksi Terbaru</h3>
        <a href="{{ route('barista.produksi.index') }}" class="btn btn-ghost btn-sm">Lihat Semua →</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Produk</th><th>Jumlah</th><th>Barista</th><th>Status</th><th>Waktu</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($recentProductions as $p)
            <tr>
                <td><strong>{{ $p->kode_produksi }}</strong></td>
                <td><strong>{{ $p->menu->nama_menu ?? '–' }}</strong></td>
                <td style="font-weight:700;color:var(--blue)">{{ rtrim(rtrim(number_format($p->qty_hasil, 2, ',', '.'), '0'), ',') }} {{ $p->satuan }}</td>
                <td style="font-size:.82rem">{{ $p->barista->name ?? '–' }}</td>
                <td><span class="badge {{ $p->status_badge_class }}">{{ $p->status_label }}</span></td>
                <td style="font-size:.78rem;color:var(--gray-500)">{{ $p->waktu_produksi->format('d M, H:i') }}</td>
                <td><a href="{{ route('barista.produksi.show', $p) }}" class="btn btn-xs btn-outline">Detail</a></td>
            </tr>
            @empty
            <tr><td colspan="7"><div class="empty-state" style="padding:32px 0"><div class="ei"><x-icon name="coffee" :size="24" /></div><p>Belum ada riwayat produksi</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

