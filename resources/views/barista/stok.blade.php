@extends('layouts.app')
@section('title','Stok & Kebutuhan Produksi')
@section('page-title','Stok & Kebutuhan Produksi')
@section('page-sub','Pantau stok produk siap antar, bahan baku dapur, dan permintaan restock lapangan')

@section('content')
<div class="page-header">
    <div><h1>Stok Produk &amp; Bahan Baku</h1><p>Stok produk yang telah diproduksi siap diambil Rider untuk Driver</p></div>
    <a href="{{ route('barista.produksi.create') }}" class="btn btn-primary">+ Catat Produksi Baru</a>
</div>

<!-- STOK PRODUK JADI -->
<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="coffee" :size="16" /> Stok Produk Siap Jual &amp; Restock</h3>
        <span class="badge badge-blue">{{ $menus->count() }} menu</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nama Produk</th><th>Kategori</th><th>Stok Siap Antar</th><th>Stok Min.</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @foreach($menus as $m)
            <tr>
                <td><strong>{{ $m->nama_menu }}</strong></td>
                <td><span class="badge badge-gray">{{ ucfirst($m->kategori ?: 'Umum') }}</span></td>
                <td style="font-weight:800;color:{{ $m->is_low_stock ? 'var(--danger)' : 'var(--blue)' }}">{{ rtrim(rtrim(number_format($m->stok_produksi, 2, ',', '.'), '0'), ',') }} cup</td>
                <td style="font-size:.8rem;color:var(--gray-500)">{{ rtrim(rtrim(number_format($m->stok_minimum, 2, ',', '.'), '0'), ',') }} cup</td>
                <td>
                    @if($m->is_low_stock) <span class="badge badge-orange">Perlu Produksi</span>
                    @else <span class="badge badge-green">Aman</span> @endif
                </td>
                <td><a href="{{ route('barista.produksi.create', ['menu_id' => $m->id]) }}" class="btn btn-xs btn-primary">+ Produksi</a></td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="grid-col-6-6">
    <!-- BAHAN BAKU -->
    <div class="card">
        <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="package" :size="16" /> Stok Bahan Baku</h3></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Bahan</th><th>Stok</th><th>Min.</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($bahanBaku as $b)
                <tr>
                    <td><strong>{{ $b->nama_bahan }}</strong></td>
                    <td style="font-weight:700;color:{{ $b->is_low ? 'var(--danger)' : 'var(--success)' }}">{{ rtrim(rtrim(number_format($b->stok, 2, ',', '.'), '0'), ',') }} {{ $b->satuan }}</td>
                    <td style="font-size:.78rem;color:var(--gray-400)">{{ rtrim(rtrim(number_format($b->stok_minimum, 2, ',', '.'), '0'), ',') }} {{ $b->satuan }}</td>
                    <td>@if($b->is_low)<span class="badge badge-orange">Menipis</span>@else<span class="badge badge-green">Cukup</span>@endif</td>
                </tr>
                @empty
                <tr><td colspan="4"><div class="empty-state" style="padding:24px 0"><p>Belum ada data bahan baku</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- KEBUTUHAN RESTOCK LAPANGAN -->
    <div class="card">
        <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="truck" :size="16" /> Permintaan Restock Produk Aktif</h3></div>
        <div class="card-body" style="padding:12px">
            @forelse($restockNeeds as $rs)
            <div class="lokasi-list-item">
                <div class="lokasi-thumb" style="background:{{ $rs->prioritas==='mendesak' ? '#fee2e2' : 'var(--blue-soft)' }};color:{{ $rs->prioritas==='mendesak' ? 'var(--danger)' : 'var(--blue)' }}"><x-icon name="truck" :size="18" /></div>
                <div class="lokasi-info">
                    <strong>{{ $rs->kode_restock }} • {{ $rs->driver->name ?? 'Driver' }}</strong>
                    <span>{{ $rs->lokasiMangkal->nama_lokasi ?? 'Lapangan' }}</span>
                    <div style="font-size:.75rem;color:var(--gray-700);margin-top:3px">
                        {{ $rs->items->map(fn($i) => $i->nama_item . ' (' . rtrim(rtrim(number_format($i->qty, 2, ',', '.'), '0'), ',') . ' ' . $i->satuan . ')')->implode(', ') }}
                    </div>
                </div>
                <span class="badge {{ $rs->status_badge_class }}">{{ $rs->status_label }}</span>
            </div>
            @empty
            <div class="empty-state" style="padding:32px 0"><p>Tidak ada permintaan restock produk saat ini</p></div>
            @endforelse
        </div>
    </div>
</div>
@endsection

