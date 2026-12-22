@extends('layouts.app')
@section('title','Request Restock')
@section('page-title','Request Restock')
@section('page-sub','Minta pengantaran stok baru oleh Rider ke lokasi mangkal Anda')

@section('content')
<div class="page-header">
    <div>
        <h1>Permintaan Restock Saya</h1>
        <p>Ajukan stok produk atau bahan baku baru saat persediaan di lapangan menipis</p>
    </div>
    <a href="{{ route('driver.restock.create') }}" class="btn btn-primary">+ Request Restock</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Lokasi Antar</th><th>Rider</th><th>Item</th><th>Prioritas</th><th>Status</th><th>Waktu</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($restocks as $rs)
            <tr>
                <td><strong>{{ $rs->kode_restock }}</strong></td>
                <td style="font-size:.8rem">{{ $rs->lokasiMangkal->nama_lokasi ?? 'Belum ditentukan' }}</td>
                <td>{{ $rs->rider->name ?? 'Menunggu rider' }}</td>
                <td><span class="badge badge-blue">{{ $rs->items->count() }} item</span></td>
                <td>
                    @if($rs->prioritas === 'mendesak') <span class="badge badge-red">Mendesak</span>
                    @else <span class="badge badge-gray">Normal</span> @endif
                </td>
                <td><span class="badge {{ $rs->status_badge_class }}">{{ $rs->status_label }}</span></td>
                <td style="font-size:.78rem;color:var(--gray-500)">{{ $rs->created_at->format('d M, H:i') }}</td>
                <td>
                    <a href="{{ route('driver.restock.show', $rs) }}" class="btn btn-xs btn-outline">Detail</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8">
                    <div class="empty-state" style="padding:40px">
                        <div class="ei"><x-icon name="package" :size="26" /></div>
                        <p>Belum ada permintaan restock</p>
                        <a href="{{ route('driver.restock.create') }}" class="btn btn-primary btn-sm" style="margin-top:10px">Buat Request Restock</a>
                    </div>
                </td>
            </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 16px">{{ $restocks->links('vendor.pagination.simple-bs') }}</div>
</div>
@endsection

