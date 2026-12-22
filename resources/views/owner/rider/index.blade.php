@extends('layouts.app')
@section('title','Manajemen Rider')
@section('page-title','Manajemen Rider')
@section('page-sub','Kelola akun rider pengantar restock ke driver di lapangan')

@section('content')
<div class="page-header">
    <div><h1>Manajemen Rider</h1><p>Kelola akun rider yang mengantarkan restock produk &amp; bahan baku ke driver</p></div>
    <a href="{{ route('owner.rider.create') }}" class="btn btn-primary">+ Tambah Rider</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Rider</th><th>Email</th><th>No. HP</th><th>Pengantaran Selesai</th><th>Status</th><th>Bergabung</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($riders as $i => $r)
            <tr>
                <td style="color:var(--gray-400)">{{ $riders->firstItem() + $i }}</td>
                <td>
                    <div style="display:flex;align-items:center;gap:10px">
                        <div style="width:36px;height:36px;border:2px solid var(--ink);background:var(--red);color:#fff;display:grid;place-items:center;font-family:'IBM Plex Mono',monospace;font-size:.76rem;font-weight:700;flex-shrink:0">{{ strtoupper(substr($r->name,0,2)) }}</div>
                        <div><strong>{{ $r->name }}</strong></div>
                    </div>
                </td>
                <td style="font-size:.82rem;color:var(--gray-500)">{{ $r->email }}</td>
                <td style="font-size:.82rem">{{ $r->phone ?? '–' }}</td>
                <td><span class="badge badge-blue">{{ $r->total_pengantaran ?? 0 }}</span></td>
                <td>@if($r->is_active)<span class="badge badge-green">Aktif</span>@else<span class="badge badge-red">Nonaktif</span>@endif</td>
                <td style="font-size:.78rem;color:var(--gray-400)">{{ $r->created_at->format('d M Y') }}</td>
                <td>
                    <div style="display:flex;gap:5px">
                        <a href="{{ route('owner.rider.edit', $r) }}" class="btn btn-xs btn-outline">Edit</a>
                        <form method="POST" action="{{ route('owner.rider.toggle-status', $r) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-xs {{ $r->is_active ? 'btn-danger':'btn-success' }}">{{ $r->is_active ? 'Nonaktifkan':'Aktifkan' }}</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="8"><div class="empty-state" style="padding:40px"><div class="ei"><x-icon name="truck" :size="26" /></div><p>Belum ada rider terdaftar</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 16px">{{ $riders->links('vendor.pagination.simple-bs') }}</div>
</div>
@endsection

