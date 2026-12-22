@extends('layouts.app')
@section('title','Riwayat Pengantaran')
@section('page-title','Riwayat Pengantaran')
@section('page-sub','Daftar seluruh restock yang pernah Anda antarkan ke driver')

@section('content')
<div class="page-header">
    <div>
        <h1>Riwayat Pengantaran Restock</h1>
        <p>Rekam jejak pengantaran stok ke driver di lapangan</p>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Driver</th><th>Lokasi</th><th>Item</th><th>Durasi</th><th>Status</th><th>Waktu Selesai</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($riwayat as $r)
            <tr>
                <td><strong>{{ $r->kode_restock }}</strong></td>
                <td>{{ $r->driver->name ?? '–' }}</td>
                <td style="font-size:.8rem">{{ $r->lokasiMangkal->nama_lokasi ?? '–' }}</td>
                <td><span class="badge badge-blue">{{ $r->items->count() }}</span></td>
                <td style="font-size:.78rem;color:var(--gray-500)">{{ $r->durasi_antar ?? '–' }}</td>
                <td><span class="badge {{ $r->status_badge_class }}">{{ $r->status_label }}</span></td>
                <td style="font-size:.78rem;color:var(--gray-500)">{{ $r->waktu_selesai?->format('d M Y, H:i') ?? '–' }}</td>
                <td><a href="{{ route('rider.restock.show', $r) }}" class="btn btn-xs btn-outline">Detail</a></td>
            </tr>
            @empty
            <tr>
                <td colspan="8">
                    <div class="empty-state" style="padding:40px">
                        <div class="ei"><x-icon name="clipboard" :size="26" /></div>
                        <p>Belum ada riwayat pengantaran</p>
                    </div>
                </td>
            </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 16px">{{ $riwayat->links('vendor.pagination.simple-bs') }}</div>
</div>
@endsection

