@extends('layouts.app')
@section('title','Produksi Produk')
@section('page-title','Produksi Produk')
@section('page-sub','Catat dan pantau batch produksi kopi & minuman untuk driver dan rider')

@section('content')
<div class="page-header">
    <div><h1>Produksi Produk</h1><p>Daftar batch produksi yang disiapkan untuk penjualan driver &amp; restock rider</p></div>
    <a href="{{ route('barista.produksi.create') }}" class="btn btn-primary">+ Catat Produksi Baru</a>
</div>

<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card blue">
        <div class="stat-icon"><x-icon name="clock" :size="20" /></div>
        <div class="stat-value">{{ $counts['diproses'] }}</div>
        <div class="stat-label">Sedang Diproduksi</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><x-icon name="check-circle" :size="20" /></div>
        <div class="stat-value">{{ $counts['selesai'] }}</div>
        <div class="stat-label">Batch Selesai</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon"><x-icon name="coffee" :size="20" /></div>
        <div class="stat-value">{{ number_format($counts['total_stok'], 0, ',', '.') }}</div>
        <div class="stat-label">Total Stok Produk Siap</div>
    </div>
</div>

<div class="card" style="margin-bottom:18px">
    <div class="card-body" style="padding:14px 18px">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="margin:0;flex:1;min-width:150px">
                <label class="form-label">Produk</label>
                <select name="menu_id" class="form-control">
                    <option value="">Semua Produk</option>
                    @foreach($menus as $m)
                    <option value="{{ $m->id }}" {{ (string)request('menu_id') === (string)$m->id ? 'selected' : '' }}>{{ $m->nama_menu }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="diproses" {{ request('status')==='diproses' ? 'selected' : '' }}>Sedang Diproduksi</option>
                    <option value="selesai" {{ request('status')==='selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="dibatalkan" {{ request('status')==='dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>
            <button class="btn btn-primary btn-sm"><x-icon name="search" :size="14" /> Filter</button>
            <a href="{{ route('barista.produksi.index') }}" class="btn btn-outline btn-sm">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Produk</th><th>Jumlah Hasil</th><th>Bahan Baku</th><th>Barista</th><th>Status</th><th>Waktu</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($productions as $p)
            <tr>
                <td><strong>{{ $p->kode_produksi }}</strong></td>
                <td><strong>{{ $p->menu->nama_menu ?? '–' }}</strong></td>
                <td style="font-weight:700;color:var(--blue)">{{ rtrim(rtrim(number_format($p->qty_hasil, 2, ',', '.'), '0'), ',') }} {{ $p->satuan }}</td>
                <td style="font-size:.76rem;color:var(--gray-500)">
                    @if($p->materials->isEmpty())
                        –
                    @else
                        {{ $p->materials->map(fn($mt) => $mt->nama_bahan . ' (' . rtrim(rtrim(number_format($mt->qty_digunakan, 2, ',', '.'), '0'), ',') . ' ' . $mt->satuan . ')')->implode(', ') }}
                    @endif
                </td>
                <td style="font-size:.82rem">{{ $p->barista->name ?? '–' }}</td>
                <td><span class="badge {{ $p->status_badge_class }}">{{ $p->status_label }}</span></td>
                <td style="font-size:.78rem;color:var(--gray-500)">{{ $p->waktu_produksi->format('d M Y, H:i') }}</td>
                <td>
                    <div style="display:flex;gap:5px">
                        <a href="{{ route('barista.produksi.show', $p) }}" class="btn btn-xs btn-outline">Detail</a>
                        @if($p->status === 'diproses' && $p->barista_id === auth()->id())
                        <form method="POST" action="{{ route('barista.produksi.selesai', $p) }}">
                            @csrf
                            <button class="btn btn-xs btn-success">Selesai</button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="8"><div class="empty-state" style="padding:40px"><div class="ei"><x-icon name="coffee" :size="26" /></div><p>Belum ada data produksi</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 16px">{{ $productions->links('vendor.pagination.simple-bs') }}</div>
</div>
@endsection

