@extends('layouts.app')
@section('title','Antrian Restock')
@section('page-title','Antrian Restock')
@section('page-sub','Ambil permintaan dan antarkan stok baru ke driver di lapangan')

@section('content')
<div class="page-header">
    <div>
        <h1>Antrian Restock Lapangan</h1>
        <p>Pilih permintaan dari driver atau kelola pengantaran yang sedang Anda jalankan</p>
    </div>
    <div class="action-bar">
        <a href="{{ route('rider.peta') }}" class="btn btn-outline btn-sm"><x-icon name="map" :size="14" /> Peta Driver</a>
    </div>
</div>

<!-- FILTER TABS -->
<div style="display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap">
    <a href="{{ route('rider.restock.index', ['filter' => 'aktif']) }}" class="btn btn-sm {{ $filter==='aktif' ? 'btn-primary' : 'btn-outline' }}">Aktif &amp; Antrian</a>
    <a href="{{ route('rider.restock.index', ['filter' => 'menunggu']) }}" class="btn btn-sm {{ $filter==='menunggu' ? 'btn-primary' : 'btn-outline' }}">
        Menunggu <span class="badge {{ $filter==='menunggu' ? 'badge-blue' : 'badge-orange' }}" style="margin-left:4px">{{ $counts['menunggu'] }}</span>
    </a>
    <a href="{{ route('rider.restock.index', ['filter' => 'saya']) }}" class="btn btn-sm {{ $filter==='saya' ? 'btn-primary' : 'btn-outline' }}">
        Tugas Saya <span class="badge badge-blue" style="margin-left:4px">{{ $counts['saya'] }}</span>
    </a>
    <a href="{{ route('rider.restock.index', ['filter' => 'selesai']) }}" class="btn btn-sm {{ $filter==='selesai' ? 'btn-primary' : 'btn-outline' }}">Selesai ({{ $counts['selesai'] }})</a>
    <a href="{{ route('rider.restock.index', ['filter' => 'semua']) }}" class="btn btn-sm {{ $filter==='semua' ? 'btn-primary' : 'btn-outline' }}">Semua</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Driver &amp; Kontak</th>
                    <th>Titik Antar</th>
                    <th>Daftar Stok</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($restocks as $rs)
            <tr>
                <td>
                    <strong>{{ $rs->kode_restock }}</strong>
                    <div style="font-size:.7rem;color:var(--gray-400)">{{ $rs->created_at->format('d M Y, H:i') }}</div>
                </td>
                <td>
                    <strong>{{ $rs->driver->name ?? '–' }}</strong>
                    <div style="font-size:.73rem;color:var(--gray-500)">{{ $rs->driver->phone ?? 'Tanpa nomor' }}</div>
                </td>
                <td style="font-size:.8rem;max-width:200px">
                    <strong>{{ $rs->lokasiMangkal->nama_lokasi ?? 'Belum ditentukan' }}</strong>
                    @if($rs->lokasiMangkal)
                    <div style="font-size:.72rem;color:var(--gray-500)">{{ Str::limit($rs->lokasiMangkal->alamat, 40) }}</div>
                    @endif
                </td>
                <td style="font-size:.77rem;max-width:220px">
                    @foreach($rs->items->take(3) as $it)
                        <div>{{ $it->nama_item }} <strong>({{ rtrim(rtrim(number_format($it->qty, 2, ',', '.'), '0'), ',') }} {{ $it->satuan }})</strong></div>
                    @endforeach
                    @if($rs->items->count() > 3)
                        <div style="color:var(--gray-400);font-size:.7rem">+{{ $rs->items->count() - 3 }} item lainnya</div>
                    @endif
                </td>
                <td>
                    @if($rs->prioritas === 'mendesak')
                        <span class="badge badge-red">Mendesak</span>
                    @else
                        <span class="badge badge-gray">Normal</span>
                    @endif
                </td>
                <td>
                    <span class="badge {{ $rs->status_badge_class }}">{{ $rs->status_label }}</span>
                    @if($rs->rider)
                        <div style="font-size:.68rem;color:var(--gray-400);margin-top:2px">{{ $rs->rider->name }}</div>
                    @endif
                </td>
                <td>
                    <div style="display:flex;gap:5px;flex-wrap:wrap">
                        @if($rs->status === 'menunggu')
                        <form method="POST" action="{{ route('rider.restock.ambil', $rs) }}">
                            @csrf
                            <button type="submit" class="btn btn-xs btn-primary">Ambil</button>
                        </form>
                        @endif
                        <a href="{{ route('rider.restock.show', $rs) }}" class="btn btn-xs btn-outline">Detail</a>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7">
                    <div class="empty-state" style="padding:40px">
                        <div class="ei"><x-icon name="truck" :size="26" /></div>
                        <p>Tidak ada permintaan restock pada filter ini</p>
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

