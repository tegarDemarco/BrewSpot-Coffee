@extends('layouts.app')
@section('title','Dashboard Driver')
@section('page-title','Dashboard')
@section('page-sub', 'Halo ' . auth()->user()->name . ', selamat bertugas!')
@section('content')
@php $driver = auth()->user(); @endphp
<div class="page-header">
    <div>
        <h1>Halo, {{ Str::words($driver->name,1,'') }}</h1>
        <p>{{ now()->locale('id')->isoFormat('dddd, D MMMM Y') }}</p>
    </div>
</div>

@if($kunjunganAktif)
<div class="kunjungan-hero">
    <div class="kj-status" style="display:inline-flex;align-items:center;gap:6px"><span style="width:8px;height:8px;border-radius:50%;background:#4ade80;display:inline-block"></span> SEDANG MANGKAL</div>
    <h2>{{ $kunjunganAktif->lokasiMangkal->nama_lokasi }}</h2>
    <p>{{ $kunjunganAktif->lokasiMangkal->alamat }}</p>
    <div style="display:flex;gap:16px;margin:14px 0;flex-wrap:wrap">
        <div style="background:#1c1c1a;border:1.5px solid #ffe600;padding:8px 14px">
            <div style="font-family:'IBM Plex Mono',monospace;font-size:.65rem;color:#ffe600;text-transform:uppercase;margin-bottom:2px">Mulai</div>
            <div style="font-weight:700">{{ $kunjunganAktif->waktu_mulai->format('H:i') }}</div>
        </div>
        <div style="background:#1c1c1a;border:1.5px solid #ffe600;padding:8px 14px">
            <div style="font-family:'IBM Plex Mono',monospace;font-size:.65rem;color:#ffe600;text-transform:uppercase;margin-bottom:2px">Transaksi</div>
            <div style="font-weight:700">{{ $kunjunganAktif->sales->count() }}</div>
        </div>
        <div style="background:#1c1c1a;border:1.5px solid #ffe600;padding:8px 14px">
            <div style="font-family:'IBM Plex Mono',monospace;font-size:.65rem;color:#ffe600;text-transform:uppercase;margin-bottom:2px">Total</div>
            <div style="font-weight:700">Rp {{ number_format($kunjunganAktif->sales->where('status','valid')->sum('total'),0,',','.') }}</div>
        </div>
    </div>
    <div style="display:flex;gap:10px">
        <a href="{{ route('driver.kunjungan.aktif') }}" class="btn btn-primary"><x-icon name="receipt" :size="15" /> Input Transaksi</a>
        <form method="POST" action="{{ route('driver.kunjungan.selesai',$kunjunganAktif) }}">
            @csrf
            <button class="btn btn-outline" onclick="return confirm('Selesaikan kunjungan?')"><x-icon name="stop-circle" :size="15" /> Selesai Mangkal</button>
        </form>
    </div>
</div>
@else
@include('driver.partials._mulai_mangkal_card', ['lokasiAktif' => $lokasiAktif, 'ruteHariIni' => $ruteHariIni])
@endif

<div class="stat-grid">
    <div class="stat-card blue"><div class="stat-icon"><x-icon name="wallet" :size="20" /></div><div class="stat-value">Rp {{ number_format($totalPenjualanHariIni,0,',','.') }}</div><div class="stat-label">Penjualan Hari Ini</div></div>
    <div class="stat-card green"><div class="stat-icon"><x-icon name="activity" :size="20" /></div><div class="stat-value">{{ $riwayatSingkat->count() }}</div><div class="stat-label">Kunjungan Terakhir</div></div>
</div>

@if($ruteHariIni)
<div class="card" style="margin-bottom:18px">
    <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="map" :size="16" /> Rute Hari Ini: {{ $ruteHariIni->nama_rute }}</h3><a href="{{ route('driver.rute.show',$ruteHariIni) }}" class="btn btn-ghost btn-sm">Lihat Detail →</a></div>
    <div class="card-body">
        <div class="rute-steps">
        @foreach($ruteHariIni->details as $d)
        @php $kj = $d->kunjungan->first(); @endphp
        <div class="rute-step">
            <div class="step-num {{ $kj && $kj->status==='selesai' ? 'done' : ($kj && $kj->status==='aktif' ? 'active' : '') }}">{{ $d->urutan }}</div>
            <div class="step-body">
                <h4>{{ $d->lokasiMangkal->nama_lokasi }}</h4>
                <p>{{ $d->lokasiMangkal->alamat }}</p>
                @if($d->jam_rencana_mulai)<p style="color:var(--blue);font-size:.73rem;font-weight:600;margin-top:2px;display:inline-flex;align-items:center;gap:4px"><x-icon name="clock" :size="12" /> {{ substr($d->jam_rencana_mulai,0,5) }} – {{ substr($d->jam_rencana_selesai,0,5) }}</p>@endif
                @if(!$kunjunganAktif && !$kj)
                <div style="margin-top:8px">
                    <form method="POST" action="{{ route('driver.kunjungan.mulai') }}" style="display:inline">
                        @csrf
                        <input type="hidden" name="lokasi_mangkal_id" value="{{ $d->lokasi_mangkal_id }}">
                        <input type="hidden" name="rute_id" value="{{ $ruteHariIni->id }}">
                        <input type="hidden" name="rute_detail_id" value="{{ $d->id }}">
                        <button type="submit" class="btn btn-xs btn-success"><x-icon name="play" :size="12" /> Mulai Mangkal</button>
                    </form>
                </div>
                @endif
            </div>
        </div>
        @endforeach
        </div>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="clipboard" :size="16" /> Riwayat Terakhir</h3><a href="{{ route('driver.riwayat') }}" class="btn btn-ghost btn-sm">Lihat Semua →</a></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Lokasi</th><th>Tanggal</th><th>Durasi</th><th>Transaksi</th><th>Total</th></tr></thead>
            <tbody>
            @forelse($riwayatSingkat as $k)
            <tr>
                <td><strong>{{ $k->lokasiMangkal->nama_lokasi }}</strong></td>
                <td style="font-size:.78rem">{{ $k->waktu_mulai->format('d M Y') }}</td>
                <td style="font-size:.78rem;color:var(--gray-500)">{{ $k->durasi ?? '–' }}</td>
                <td>{{ $k->sales->count() }}</td>
                <td style="font-weight:600;color:var(--blue)">Rp {{ number_format($k->sales->where('status','valid')->sum('total'),0,',','.') }}</td>
            </tr>
            @empty
            <tr><td colspan="5"><div class="empty-state" style="padding:20px 0"><p>Belum ada riwayat</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
