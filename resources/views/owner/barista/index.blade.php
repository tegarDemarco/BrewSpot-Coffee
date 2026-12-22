@extends('layouts.app')
@section('title','Manajemen Barista')
@section('page-title','Manajemen Barista')
@section('page-sub','Kelola akun barista yang memproduksi produk untuk driver & rider')

@section('content')
<div class="page-header">
    <div><h1>Manajemen Barista</h1><p>Kelola akun barista yang melakukan produksi produk BrewSpot</p></div>
    <div class="action-bar">
        <a href="{{ route('owner.produksi.index') }}" class="btn btn-outline btn-sm"><x-icon name="coffee" :size="14" /> Pantau Produksi</a>
        <a href="{{ route('owner.barista.create') }}" class="btn btn-primary">+ Tambah Barista</a>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Barista</th><th>Email</th><th>No. HP</th><th>Batch Selesai</th><th>Total Produk</th><th>Status</th><th>Bergabung</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($baristas as $i => $b)
            <tr>
                <td style="color:var(--gray-400)">{{ $baristas->firstItem() + $i }}</td>
                <td>
                    <div style="display:flex;align-items:center;gap:10px">
                        <div style="width:36px;height:36px;border:2px solid var(--ink);background:var(--ink);color:var(--yellow);display:grid;place-items:center;font-family:'IBM Plex Mono',monospace;font-size:.76rem;font-weight:700;flex-shrink:0">{{ strtoupper(substr($b->name,0,2)) }}</div>
                        <div><strong>{{ $b->name }}</strong></div>
                    </div>
                </td>
                <td style="font-size:.82rem;color:var(--gray-500)">{{ $b->email }}</td>
                <td style="font-size:.82rem">{{ $b->phone ?? '–' }}</td>
                <td><span class="badge badge-blue">{{ $b->total_batch ?? 0 }}</span></td>
                <td style="font-weight:700;color:var(--navy)">{{ number_format($b->total_cup ?? 0, 0, ',', '.') }} cup</td>
                <td>@if($b->is_active)<span class="badge badge-green">Aktif</span>@else<span class="badge badge-red">Nonaktif</span>@endif</td>
                <td style="font-size:.78rem;color:var(--gray-400)">{{ $b->created_at->format('d M Y') }}</td>
                <td>
                    <div style="display:flex;gap:5px">
                        <a href="{{ route('owner.barista.edit', $b) }}" class="btn btn-xs btn-outline">Edit</a>
                        <form method="POST" action="{{ route('owner.barista.toggle-status', $b) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-xs {{ $b->is_active ? 'btn-danger':'btn-success' }}">{{ $b->is_active ? 'Nonaktifkan':'Aktifkan' }}</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="9"><div class="empty-state" style="padding:40px"><div class="ei"><x-icon name="coffee" :size="26" /></div><p>Belum ada barista terdaftar</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 16px">{{ $baristas->links('vendor.pagination.simple-bs') }}</div>
</div>
@endsection

