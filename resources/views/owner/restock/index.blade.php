@extends('layouts.app')
@section('title','Restock Lapangan')
@section('page-title','Restock Lapangan')
@section('page-sub','Pantau dan tugaskan pengiriman stok baru oleh rider ke driver')

@section('content')
<div class="page-header">
    <div><h1>Restock Lapangan</h1><p>Kelola permintaan &amp; penugasan restock dari Rider ke Driver</p></div>
    <div class="action-bar">
        <a href="{{ route('owner.rider.index') }}" class="btn btn-outline btn-sm"><x-icon name="truck" :size="14" /> Kelola Rider</a>
        <a href="{{ route('owner.restock.create') }}" class="btn btn-primary btn-sm">+ Tugaskan Restock</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card orange">
        <div class="stat-icon"><x-icon name="clock" :size="20" /></div>
        <div class="stat-value">{{ $stats['menunggu'] }}</div>
        <div class="stat-label">Menunggu Rider</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><x-icon name="truck" :size="20" /></div>
        <div class="stat-value">{{ $stats['berjalan'] }}</div>
        <div class="stat-label">Sedang Diproses / Diantar</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><x-icon name="check-circle" :size="20" /></div>
        <div class="stat-value">{{ $stats['selesai'] }}</div>
        <div class="stat-label">Pengantaran Selesai</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon"><x-icon name="user" :size="20" /></div>
        <div class="stat-value">{{ $stats['rider_aktif'] }}</div>
        <div class="stat-label">Rider Aktif</div>
    </div>
</div>

<div class="card" style="margin-bottom:18px">
    <div class="card-body" style="padding:14px 18px">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">Semua Status</option>
                    @foreach(['menunggu'=>'Menunggu Rider','diambil'=>'Stok Diambil','diantar'=>'Sedang Diantar','selesai'=>'Selesai','dibatalkan'=>'Dibatalkan'] as $k => $lbl)
                    <option value="{{ $k }}" {{ request('status')===$k ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Driver</label>
                <select name="driver_id" class="form-control">
                    <option value="">Semua Driver</option>
                    @foreach($drivers as $d) <option value="{{ $d->id }}" {{ request('driver_id')==$d->id ? 'selected' : '' }}>{{ $d->name }}</option> @endforeach
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Rider</label>
                <select name="rider_id" class="form-control">
                    <option value="">Semua Rider</option>
                    @foreach($riders as $rd) <option value="{{ $rd->id }}" {{ request('rider_id')==$rd->id ? 'selected' : '' }}>{{ $rd->name }}</option> @endforeach
                </select>
            </div>
            <button class="btn btn-primary btn-sm"><x-icon name="search" :size="14" /> Filter</button>
            <a href="{{ route('owner.restock.index') }}" class="btn btn-outline btn-sm">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Driver</th><th>Rider</th><th>Lokasi Antar</th><th>Item</th><th>Prioritas</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($restocks as $rs)
            <tr>
                <td>
                    <strong>{{ $rs->kode_restock }}</strong>
                    <div style="font-size:.7rem;color:var(--gray-400)">{{ $rs->created_at->format('d M, H:i') }}</div>
                </td>
                <td>{{ $rs->driver->name ?? '–' }}</td>
                <td>{{ $rs->rider->name ?? 'Belum ditugaskan' }}</td>
                <td style="font-size:.8rem">{{ $rs->lokasiMangkal->nama_lokasi ?? '–' }}</td>
                <td><span class="badge badge-blue">{{ $rs->items->count() }} item</span></td>
                <td>
                    @if($rs->prioritas === 'mendesak') <span class="badge badge-red">Mendesak</span>
                    @else <span class="badge badge-gray">Normal</span> @endif
                </td>
                <td><span class="badge {{ $rs->status_badge_class }}">{{ $rs->status_label }}</span></td>
                <td>
                    <a href="{{ route('owner.restock.show', $rs) }}" class="btn btn-xs btn-outline">Detail</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="8"><div class="empty-state" style="padding:40px"><div class="ei"><x-icon name="truck" :size="26" /></div><p>Belum ada data restock</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 16px">{{ $restocks->links('vendor.pagination.simple-bs') }}</div>
</div>
@endsection

