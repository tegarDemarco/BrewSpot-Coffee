@extends('layouts.app')
@section('title','Produksi Barista')
@section('page-title','Produksi Barista')
@section('page-sub','Pantau hasil produksi produk oleh barista dan stok siap antar')

@section('content')
<div class="page-header">
    <div><h1>Produksi Produk Barista</h1><p>Stok produk hasil produksi siap untuk dijual Driver &amp; direstock Rider</p></div>
    <a href="{{ route('owner.barista.index') }}" class="btn btn-outline btn-sm"><x-icon name="coffee" :size="14" /> Kelola Barista</a>
</div>

<div class="stat-grid">
    <div class="stat-card blue">
        <div class="stat-icon"><x-icon name="coffee" :size="20" /></div>
        <div class="stat-value">{{ number_format($stats['produksi_hari_ini'], 0, ',', '.') }}</div>
        <div class="stat-label">Produksi Hari Ini (cup)</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><x-icon name="package" :size="20" /></div>
        <div class="stat-value">{{ number_format($stats['total_stok_siap'], 0, ',', '.') }}</div>
        <div class="stat-label">Total Stok Produk Siap</div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><x-icon name="alert-triangle" :size="20" /></div>
        <div class="stat-value">{{ $stats['menu_stok_rendah'] }}</div>
        <div class="stat-label">Produk Stok Rendah</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon"><x-icon name="user" :size="20" /></div>
        <div class="stat-value">{{ $stats['barista_aktif'] }}</div>
        <div class="stat-label">Barista Aktif</div>
    </div>
</div>

<!-- RINGKASAN STOK PER PRODUK -->
<div class="card" style="margin-bottom:18px">
    <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="coffee" :size="16" /> Stok Siap Antar per Produk</h3></div>
    <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap">
        @foreach($menus as $m)
        <div style="padding:10px 14px;border:2px solid var(--ink);background:{{ $m->is_low_stock ? 'var(--yellow)' : 'var(--paper)' }};min-width:170px;box-shadow:2px 2px 0 var(--ink)">
            <div style="font-size:.8rem;font-weight:700;color:var(--ink);text-transform:uppercase">{{ $m->nama_menu }}</div>
            <div style="font-family:'Anton',sans-serif;font-size:1.25rem;color:{{ $m->is_low_stock ? 'var(--red)' : 'var(--ink)' }};margin-top:2px">{{ rtrim(rtrim(number_format($m->stok_produksi, 2, ',', '.'), '0'), ',') }} cup</div>
            <div style="font-size:.68rem;color:var(--gray-500)">Min: {{ rtrim(rtrim(number_format($m->stok_minimum, 2, ',', '.'), '0'), ',') }} cup</div>
        </div>
        @endforeach
    </div>
</div>

<!-- FILTER -->
<div class="card" style="margin-bottom:18px">
    <div class="card-body" style="padding:14px 18px">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="diproses" {{ request('status')==='diproses' ? 'selected' : '' }}>Sedang Diproduksi</option>
                    <option value="selesai" {{ request('status')==='selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="dibatalkan" {{ request('status')==='dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Barista</label>
                <select name="barista_id" class="form-control">
                    <option value="">Semua Barista</option>
                    @foreach($baristas as $br) <option value="{{ $br->id }}" {{ request('barista_id')==$br->id ? 'selected' : '' }}>{{ $br->name }}</option> @endforeach
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Produk</label>
                <select name="menu_id" class="form-control">
                    <option value="">Semua Produk</option>
                    @foreach($menus as $m) <option value="{{ $m->id }}" {{ request('menu_id')==$m->id ? 'selected' : '' }}>{{ $m->nama_menu }}</option> @endforeach
                </select>
            </div>
            <button class="btn btn-primary btn-sm"><x-icon name="search" :size="14" /> Filter</button>
            <a href="{{ route('owner.produksi.index') }}" class="btn btn-outline btn-sm">Reset</a>
        </form>
    </div>
</div>

<!-- RIWAYAT PRODUKSI -->
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Barista</th><th>Produk</th><th>Jumlah Hasil</th><th>Bahan Digunakan</th><th>Status</th><th>Waktu</th></tr></thead>
            <tbody>
            @forelse($productions as $p)
            <tr>
                <td><strong>{{ $p->kode_produksi }}</strong></td>
                <td>{{ $p->barista->name ?? '–' }}</td>
                <td><strong>{{ $p->menu->nama_menu ?? '–' }}</strong></td>
                <td style="font-weight:700;color:var(--blue)">{{ rtrim(rtrim(number_format($p->qty_hasil, 2, ',', '.'), '0'), ',') }} {{ $p->satuan }}</td>
                <td style="font-size:.76rem;color:var(--gray-500)">
                    {{ $p->materials->isEmpty() ? '–' : $p->materials->map(fn($mt) => $mt->nama_bahan . ' (' . rtrim(rtrim(number_format($mt->qty_digunakan, 2, ',', '.'), '0'), ',') . ' ' . $mt->satuan . ')')->implode(', ') }}
                </td>
                <td><span class="badge {{ $p->status_badge_class }}">{{ $p->status_label }}</span></td>
                <td style="font-size:.78rem;color:var(--gray-500)">{{ $p->waktu_produksi->format('d M Y, H:i') }}</td>
            </tr>
            @empty
            <tr><td colspan="7"><div class="empty-state" style="padding:40px"><div class="ei"><x-icon name="coffee" :size="26" /></div><p>Belum ada riwayat produksi</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 16px">{{ $productions->links('vendor.pagination.simple-bs') }}</div>
</div>
@endsection

