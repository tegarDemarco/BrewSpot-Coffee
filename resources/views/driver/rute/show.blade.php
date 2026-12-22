@extends('layouts.app')
@section('title','Detail Rute')
@section('page-title','Detail Rute')
@section('page-sub', $rute->nama_rute . ' • ' . $rute->tanggal_berlaku->format('d M Y'))

@include('components.osm-helpers')
@push('styles')
<style>
#driverDetailMap {
    height: 430px;
    width: 100%;
    isolation: isolate;
    z-index: 1;
    background: #e2e8f0;
}
.rute-step.is-selected .step-body h4 {
    color: var(--blue);
}
</style>
@endpush

@section('content')
@php
    $driver = auth()->user();
    $aktif = $driver->kunjunganAktif;

    $detailStops = $rute->details->map(function ($d) {
        $loc = $d->lokasiMangkal;
        if (! $loc || $loc->latitude === null || $loc->longitude === null) {
            return null;
        }
        $kj = $d->kunjungan->first();
        return [
            'id' => $d->id,
            'urutan' => (int) $d->urutan,
            'nama_lokasi' => $loc->nama_lokasi,
            'alamat' => $loc->alamat,
            'deskripsi' => $loc->deskripsi,
            'latitude' => (float) $loc->latitude,
            'longitude' => (float) $loc->longitude,
            'jam_mulai' => $d->jam_rencana_mulai ? substr($d->jam_rencana_mulai, 0, 5) : null,
            'jam_selesai' => $d->jam_rencana_selesai ? substr($d->jam_rencana_selesai, 0, 5) : null,
            'status' => $kj?->status ?? 'pending',
        ];
    })->filter()->values();
@endphp

<div class="page-header">
    <div>
        <h1>{{ $rute->nama_rute }}</h1>
        <p>{{ $rute->tanggal_berlaku->format('d M Y') }} • {{ $rute->details->count() }} titik mangkal</p>
    </div>
    <a href="{{ route('driver.rute.index') }}" class="btn btn-outline">← Kembali</a>
</div>

<div class="grid-col-7-5">
    <!-- OPENSTREETMAP RUTE DETAIL -->
    <div class="card bs-map-card" id="driverDetailMapCard">
        <div class="card-header" style="flex-wrap:wrap">
            <div style="display:flex;align-items:center;gap:8px">
                <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="map" :size="16" /> Peta OpenStreetMap Rute</h3>
                <span class="badge badge-blue">{{ $detailStops->count() }} titik</span>
            </div>
        </div>
        <div id="driverDetailMap" class="bs-map-canvas"></div>
        <div style="padding:10px 16px;background:var(--gray-50);border-top:1px solid var(--gray-100);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:.74rem;color:var(--gray-500)">
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:var(--navy);display:inline-block"></span> Menunggu</span>
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:var(--blue);display:inline-block"></span> Sedang Mangkal</span>
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:var(--success);display:inline-block"></span> Selesai</span>
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:#2563eb;box-shadow:0 0 0 2px rgba(37,99,235,.25);display:inline-block"></span> Lokasi Saya</span>
            </div>
            <span id="driverDetMapStatus">Klik pin atau tombol Peta pada urutan lokasi untuk fokus</span>
        </div>
    </div>

    <!-- URUTAN LOKASI -->
    <div class="card">
        <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="map-pin" :size="16" /> Urutan Lokasi</h3></div>
        <div class="card-body" style="max-height:480px;overflow-y:auto">
            <div class="rute-steps">
            @foreach($rute->details as $d)
            @php $kj = $d->kunjungan->first(); @endphp
            <div class="rute-step" data-stop-id="{{ $d->id }}">
                <div class="step-num {{ $kj && $kj->status==='selesai' ? 'done' : ($kj && $kj->status==='aktif' ? 'active':'') }}">{{ $d->urutan }}</div>
                <div class="step-body">
                    <h4>{{ $d->lokasiMangkal->nama_lokasi }}</h4>
                    <p>{{ $d->lokasiMangkal->alamat }}</p>
                    @if($d->jam_rencana_mulai)<p style="color:var(--blue);font-size:.75rem;font-weight:600;margin-top:2px;display:inline-flex;align-items:center;gap:4px"><x-icon name="clock" :size="12" /> {{ substr($d->jam_rencana_mulai,0,5) }} – {{ substr($d->jam_rencana_selesai,0,5) }}</p>@endif
                    @if($d->lokasiMangkal->deskripsi)<p style="margin-top:2px;font-size:.75rem;color:var(--gray-400)">{{ $d->lokasiMangkal->deskripsi }}</p>@endif
                    <div style="margin-top:8px;display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                        @if($d->lokasiMangkal->latitude && $d->lokasiMangkal->longitude)
                            <button type="button" class="btn btn-xs btn-outline" onclick="window.focusDriverStop({{ $d->id }})"><x-icon name="map-pin" :size="12" /> Peta</button>
                        @endif
                        @if($kj && $kj->status==='selesai')
                            <span class="badge badge-blue"><x-icon name="check-circle" :size="12" /> Selesai • Rp {{ number_format($kj->sales->where('status','valid')->sum('total'),0,',','.') }}</span>
                        @elseif($kj && $kj->status==='aktif')
                            <span class="badge badge-green"><span style="width:6px;height:6px;border-radius:50%;background:#059669;display:inline-block"></span> Sedang Berlangsung</span>
                            <a href="{{ route('driver.kunjungan.aktif') }}" class="btn btn-sm btn-primary">Kelola →</a>
                        @elseif(!$aktif)
                            <form method="POST" action="{{ route('driver.kunjungan.mulai') }}" style="display:inline">
                                @csrf
                                <input type="hidden" name="lokasi_mangkal_id" value="{{ $d->lokasi_mangkal_id }}">
                                <input type="hidden" name="rute_id" value="{{ $rute->id }}">
                                <input type="hidden" name="rute_detail_id" value="{{ $d->id }}">
                                <button class="btn btn-sm btn-success"><x-icon name="play" :size="13" /> Mulai Mangkal</button>
                            </form>
                        @else
                            <span class="badge badge-gray">Menunggu</span>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const wonosoboCenter = [-7.3614, 109.9017];
    const stops = @json($detailStops);

    const map = L.map('driverDetailMap', {
        center: wonosoboCenter,
        zoom: 13,
        scrollWheelZoom: true,
    });

    const statusEl = document.getElementById('driverDetMapStatus');
    let fitAllStopsFn = () => map.setView(wonosoboCenter, 13);

    window.BrewSpotOSM.attachControls({
        map,
        cardEl: document.getElementById('driverDetailMapCard'),
        onCenter: () => fitAllStopsFn(),
        onStatus: function (msg, type) {
            if (!statusEl) return;
            statusEl.textContent = msg;
            statusEl.style.color = type === 'error' ? 'var(--danger)' : (type === 'done' ? 'var(--success)' : 'var(--blue)');
        },
    });

    const markerByStopId = {};
    const boundsPoints = [];

    stops.forEach(stop => {
        const point = [stop.latitude, stop.longitude];
        boundsPoints.push(point);

        const marker = L.marker(point, {
            icon: window.BrewSpotOSM.makeRoutePinIcon(stop.urutan, stop.status),
            title: `${stop.urutan}. ${stop.nama_lokasi}`,
        }).addTo(map);

        const statusLabel = stop.status === 'selesai'
            ? '<span style="background:#bbf7d0;color:#0a0a0a;border:1.5px solid #0a0a0a;padding:2px 7px;font-size:10px;font-weight:700;text-transform:uppercase">Selesai</span>'
            : (stop.status === 'aktif'
                ? '<span style="background:#ffe600;color:#0a0a0a;border:1.5px solid #0a0a0a;padding:2px 7px;font-size:10px;font-weight:700;text-transform:uppercase">Sedang Mangkal</span>'
                : '<span style="background:#f5f5f0;color:#0a0a0a;border:1.5px solid #0a0a0a;padding:2px 7px;font-size:10px;font-weight:700;text-transform:uppercase">Menunggu</span>');

        const jamText = (stop.jam_mulai && stop.jam_selesai)
            ? `<div style="font-size:11px;color:#ff3b1d;font-weight:700;margin-bottom:4px;display:inline-flex;align-items:center;gap:4px"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> ${window.BrewSpotOSM.escapeHtml(stop.jam_mulai)} – ${window.BrewSpotOSM.escapeHtml(stop.jam_selesai)}</div>`
            : '';

        const osmLink = `https://www.openstreetmap.org/?mlat=${stop.latitude}&mlon=${stop.longitude}#map=17/${stop.latitude}/${stop.longitude}`;

        marker.bindPopup(`
            <div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:4px">
                    <strong style="font-size:13px;color:#0a0a0a;text-transform:uppercase">${stop.urutan}. ${window.BrewSpotOSM.escapeHtml(stop.nama_lokasi)}</strong>
                    ${statusLabel}
                </div>
                <div style="font-size:11.5px;color:#52524c;line-height:1.4;margin-bottom:5px">${window.BrewSpotOSM.escapeHtml(stop.alamat)}</div>
                ${jamText}
                <div style="font-size:10.5px;color:#52524c;margin-bottom:7px">Koordinat: <code>${stop.latitude.toFixed(5)}, ${stop.longitude.toFixed(5)}</code></div>
                <a href="${osmLink}" target="_blank" rel="noopener" style="display:inline-block;background:#ffe600;color:#0a0a0a;border:1.5px solid #0a0a0a;padding:4px 9px;font-size:11px;font-weight:700;text-decoration:none;text-transform:uppercase">Buka Navigasi OSM ↗</a>
            </div>
        `, { className: 'bs-osm-popup' });

        markerByStopId[stop.id] = { marker, stop };
    });

    if (boundsPoints.length > 1) {
        L.polyline(boundsPoints, {
            color: '#ff3b1d',
            weight: 3.5,
            opacity: 0.85,
            dashArray: '8, 6',
        }).addTo(map);
    }

    function fitAllStops() {
        if (boundsPoints.length > 1) {
            map.fitBounds(boundsPoints, { padding: [40, 40], maxZoom: 15 });
        } else if (boundsPoints.length === 1) {
            map.setView(boundsPoints[0], 15);
        } else {
            map.setView(wonosoboCenter, 13);
        }
    }

    fitAllStopsFn = fitAllStops;
    fitAllStops();

    window.focusDriverStop = function (stopId) {
        const entry = markerByStopId[stopId];
        if (!entry) return;
        document.querySelectorAll('.rute-step[data-stop-id]').forEach(el => {
            el.classList.toggle('is-selected', Number(el.dataset.stopId) === Number(stopId));
        });
        document.getElementById('driverDetailMap').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        map.flyTo([entry.stop.latitude, entry.stop.longitude], 16, { duration: 0.7 });
        setTimeout(() => entry.marker.openPopup(), 350);
    };
})();
</script>
@endpush
