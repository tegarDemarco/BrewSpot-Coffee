@extends('layouts.app')
@section('title','Dashboard Rider')
@section('page-title','Dashboard Rider')
@section('page-sub','Halo ' . auth()->user()->name . ', siap mengantar restock hari ini!')

@section('content')
@php $rider = auth()->user(); @endphp

<div class="page-header">
    <div>
        <h1>Halo, {{ Str::words($rider->name, 1, '') }}</h1>
        <p>{{ now()->locale('id')->isoFormat('dddd, D MMMM Y') }}</p>
    </div>
    <div class="action-bar">
        <a href="{{ route('rider.peta') }}" class="btn btn-outline btn-sm"><x-icon name="map" :size="14" /> Peta Driver Lapangan</a>
        <a href="{{ route('rider.restock.index') }}" class="btn btn-primary btn-sm"><x-icon name="truck" :size="14" /> Antrian Restock</a>
    </div>
</div>

@if($tugasAktif)
<div class="kunjungan-hero">
    <div class="kj-status" style="display:inline-flex;align-items:center;gap:6px">
        <span style="width:8px;height:8px;border-radius:50%;background:#4ade80;display:inline-block"></span>
        {{ $tugasAktif->status === 'diantar' ? 'SEDANG MENGANTAR RESTOCK' : 'STOK SEDANG DISIAPKAN' }}
    </div>
    <h2>{{ $tugasAktif->driver->name ?? 'Driver' }} — {{ $tugasAktif->lokasiMangkal->nama_lokasi ?? 'Lokasi Lapangan' }}</h2>
    <p>{{ $tugasAktif->kode_restock }} • {{ $tugasAktif->lokasiMangkal->alamat ?? 'Alamat menyusul' }}</p>
    <div style="display:flex;gap:14px;margin:14px 0;flex-wrap:wrap">
        <div style="background:#1c1c1a;border:1.5px solid #ffe600;padding:8px 14px">
            <div style="font-family:'IBM Plex Mono',monospace;font-size:.65rem;color:#ffe600;text-transform:uppercase;margin-bottom:2px">Total Item</div>
            <div style="font-weight:700">{{ $tugasAktif->items->count() }} item</div>
        </div>
        <div style="background:#1c1c1a;border:1.5px solid #ffe600;padding:8px 14px">
            <div style="font-family:'IBM Plex Mono',monospace;font-size:.65rem;color:#ffe600;text-transform:uppercase;margin-bottom:2px">Prioritas</div>
            <div style="font-weight:700;text-transform:uppercase">{{ $tugasAktif->prioritas }}</div>
        </div>
        <div style="background:#1c1c1a;border:1.5px solid #ffe600;padding:8px 14px">
            <div style="font-family:'IBM Plex Mono',monospace;font-size:.65rem;color:#ffe600;text-transform:uppercase;margin-bottom:2px">Kontak Driver</div>
            <div style="font-weight:700">{{ $tugasAktif->driver->phone ?? '–' }}</div>
        </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('rider.restock.show', $tugasAktif) }}" class="btn btn-primary"><x-icon name="map-pin" :size="15" /> Kelola Pengantaran</a>
        @if($tugasAktif->status === 'diambil')
        <form method="POST" action="{{ route('rider.restock.antar', $tugasAktif) }}">
            @csrf
            <button type="submit" class="btn btn-outline"><x-icon name="play" :size="14" /> Mulai Antar</button>
        </form>
        @endif
    </div>
</div>
@else
<div class="alert alert-info">
    <x-icon name="truck" :size="16" />
    <span>Tidak ada tugas pengantaran aktif saat ini.
        @if($countMenunggu > 0)
            Tersedia <strong>{{ $countMenunggu }} permintaan restock</strong> yang menunggu diambil.
            <a href="{{ route('rider.restock.index', ['filter' => 'menunggu']) }}" style="font-weight:700;color:var(--navy)">Lihat antrian →</a>
        @else
            Pantau peta driver lapangan untuk siap siaga.
        @endif
    </span>
</div>
@endif

<div class="stat-grid">
    <div class="stat-card orange">
        <div class="stat-icon"><x-icon name="clock" :size="20" /></div>
        <div class="stat-value">{{ $countMenunggu }}</div>
        <div class="stat-label">Antrian Menunggu</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><x-icon name="truck" :size="20" /></div>
        <div class="stat-value">{{ $countTugasSaya }}</div>
        <div class="stat-label">Pengantaran Aktif Saya</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><x-icon name="check-circle" :size="20" /></div>
        <div class="stat-value">{{ $countSelesaiHariIni }}</div>
        <div class="stat-label">Selesai Hari Ini</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon"><x-icon name="map-pin" :size="20" /></div>
        <div class="stat-value">{{ $driverAktifLapangan }}</div>
        <div class="stat-label">Driver Aktif di Lapangan</div>
    </div>
</div>

<div class="grid-col-6-6">
    <!-- ANTRIAN MENUNGGU -->
    <div class="card">
        <div class="card-header">
            <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="package" :size="16" /> Permintaan Restock Menunggu</h3>
            <a href="{{ route('rider.restock.index', ['filter' => 'menunggu']) }}" class="btn btn-ghost btn-sm">Lihat Semua →</a>
        </div>
        <div class="card-body" style="padding:12px">
            @forelse($antrianMenunggu as $req)
            <div class="lokasi-list-item">
                <div class="lokasi-thumb" style="background:{{ $req->prioritas === 'mendesak' ? 'var(--red)' : 'var(--yellow)' }};color:{{ $req->prioritas === 'mendesak' ? '#fff' : 'var(--ink)' }}">
                    <x-icon :name="$req->prioritas === 'mendesak' ? 'alert-triangle' : 'package'" :size="20" />
                </div>
                <div class="lokasi-info">
                    <strong>{{ $req->driver->name ?? 'Driver' }} — {{ $req->lokasiMangkal->nama_lokasi ?? 'Lokasi Lapangan' }}</strong>
                    <span>{{ $req->kode_restock }} • {{ $req->items->count() }} item • {{ $req->created_at->diffForHumans() }}</span>
                    <div style="margin-top:4px;display:flex;gap:5px;flex-wrap:wrap">
                        @if($req->prioritas === 'mendesak')
                            <span class="badge badge-red">Mendesak</span>
                        @else
                            <span class="badge badge-blue">Normal</span>
                        @endif
                        <span class="badge badge-orange">Menunggu Rider</span>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;gap:5px">
                    <form method="POST" action="{{ route('rider.restock.ambil', $req) }}">
                        @csrf
                        <button type="submit" class="btn btn-xs btn-primary">Ambil</button>
                    </form>
                    <a href="{{ route('rider.restock.show', $req) }}" class="btn btn-xs btn-outline" style="justify-content:center">Detail</a>
                </div>
            </div>
            @empty
            <div class="empty-state" style="padding:32px 0">
                <div class="ei"><x-icon name="check-circle" :size="24" /></div>
                <p>Semua permintaan restock sudah tertangani</p>
            </div>
            @endforelse
        </div>
    </div>

    <!-- RIWAYAT TERAKHIR -->
    <div class="card">
        <div class="card-header">
            <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="clipboard" :size="16" /> Pengantaran Terakhir</h3>
            <a href="{{ route('rider.riwayat') }}" class="btn btn-ghost btn-sm">Lihat Semua →</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Kode</th><th>Driver</th><th>Lokasi</th><th>Item</th><th>Selesai</th></tr></thead>
                <tbody>
                @forelse($riwayatSingkat as $rw)
                <tr>
                    <td><a href="{{ route('rider.restock.show', $rw) }}" style="font-weight:700;color:var(--blue)">{{ $rw->kode_restock }}</a></td>
                    <td>{{ Str::words($rw->driver->name ?? '–', 1, '') }}</td>
                    <td style="font-size:.78rem">{{ Str::limit($rw->lokasiMangkal->nama_lokasi ?? '–', 20) }}</td>
                    <td><span class="badge badge-gray">{{ $rw->items->count() }}</span></td>
                    <td style="font-size:.75rem;color:var(--gray-500)">{{ $rw->waktu_selesai?->format('d M, H:i') ?? '–' }}</td>
                </tr>
                @empty
                <tr><td colspan="5"><div class="empty-state" style="padding:32px 0"><div class="ei"><x-icon name="truck" :size="24" /></div><p>Belum ada riwayat pengantaran</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

