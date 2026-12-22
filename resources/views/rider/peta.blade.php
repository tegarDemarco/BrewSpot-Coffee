@extends('layouts.app')
@section('title','Peta Driver Lapangan')
@section('page-title','Peta Driver Lapangan')
@section('page-sub','Pantau posisi driver aktif & titik pengantaran restock di Kabupaten Wonosobo')

@include('components.osm-helpers')
@push('styles')
<style>
#riderFieldMap {
    height: 460px;
    width: 100%;
    isolation: isolate;
    z-index: 1;
    background: #e2e8f0;
}
</style>
@endpush

@section('content')
@php
    $driverMarkers = $activeDrivers->map(function ($k) {
        $loc = $k->lokasiMangkal;
        if (! $loc || $loc->latitude === null || $loc->longitude === null) return null;
        return [
            'id' => 'k_' . $k->id,
            'kind' => 'driver',
            'label' => $k->driver->name ?? 'Driver',
            'phone' => $k->driver->phone ?? '-',
            'lokasi' => $loc->nama_lokasi,
            'alamat' => $loc->alamat,
            'mulai' => $k->waktu_mulai?->format('H:i') ?? '-',
            'latitude' => (float) $loc->latitude,
            'longitude' => (float) $loc->longitude,
        ];
    })->filter()->values();

    $restockMarkers = $openRestocks->map(function ($r) {
        $loc = $r->lokasiMangkal;
        $gpsValid = \App\Models\LokasiMangkal::isWithinWonosobo($r->driver_latitude, $r->driver_longitude);
        $lat = $gpsValid ? $r->driver_latitude : $loc?->latitude;
        $lng = $gpsValid ? $r->driver_longitude : $loc?->longitude;
        if (! \App\Models\LokasiMangkal::isWithinWonosobo($lat, $lng)) return null;
        return [
            'id' => 'r_' . $r->id,
            'kind' => 'restock',
            'kode' => $r->kode_restock,
            'driver' => $r->driver->name ?? 'Driver',
            'lokasi' => $loc->nama_lokasi ?? 'Koordinat GPS Driver',
            'alamat' => $loc->alamat ?? 'Lokasi real-time perangkat driver',
            'status' => $r->status,
            'status_label' => $r->status_label,
            'prioritas' => $r->prioritas,
            'items_count' => $r->items->count(),
            'url' => route('rider.restock.show', $r),
            'latitude' => (float) $lat,
            'longitude' => (float) $lng,
        ];
    })->filter()->values();
@endphp

<div class="page-header">
    <div>
        <h1>Peta Driver &amp; Titik Restock</h1>
        <p>OpenStreetMap area Kabupaten Wonosobo, Jawa Tengah</p>
    </div>
    <a href="{{ route('rider.restock.index') }}" class="btn btn-primary btn-sm"><x-icon name="truck" :size="14" /> Antrian Restock</a>
</div>

<div class="grid-col-7-5">
    <div class="card bs-map-card" id="riderFieldMapCard">
        <div class="card-header" style="flex-wrap:wrap">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="map" :size="16" /> Peta Lapangan — Wonosobo</h3>
                <span class="badge badge-green">{{ $driverMarkers->count() }} driver aktif</span>
                <span class="badge badge-orange">{{ $restockMarkers->count() }} titik restock</span>
            </div>
        </div>
        <div id="riderFieldMap" class="bs-map-canvas"></div>
        <div style="padding:10px 16px;background:var(--gray-50);border-top:1px solid var(--gray-100);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:.74rem;color:var(--gray-500)">
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:var(--success);display:inline-block"></span> Driver Sedang Mangkal</span>
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:var(--blue);display:inline-block"></span> Titik Restock Aktif</span>
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:var(--navy);display:inline-block"></span> Restock Menunggu</span>
            </div>
            <span id="riderMapStatus">Klik marker atau daftar di samping untuk fokus lokasi</span>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:16px">
        <div class="card">
            <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="package" :size="16" /> Titik Restock Aktif ({{ $openRestocks->count() }})</h3></div>
            <div class="card-body" style="padding:12px;max-height:240px;overflow-y:auto">
                @forelse($openRestocks as $r)
                <div class="lokasi-list-item" style="cursor:pointer" onclick="window.focusRiderMarker('r_{{ $r->id }}')">
                    <div class="lokasi-thumb" style="width:42px;height:42px;background:{{ $r->prioritas==='mendesak' ? 'var(--red)' : 'var(--yellow)' }};color:{{ $r->prioritas==='mendesak' ? '#fff' : 'var(--ink)' }}">
                        <x-icon name="truck" :size="18" />
                    </div>
                    <div class="lokasi-info">
                        <strong>{{ $r->driver->name ?? 'Driver' }} — {{ $r->lokasiMangkal->nama_lokasi ?? 'Belum ditentukan' }}</strong>
                        <span>{{ $r->kode_restock }} • {{ $r->items->count() }} item</span>
                        <div style="margin-top:3px"><span class="badge {{ $r->status_badge_class }}">{{ $r->status_label }}</span></div>
                    </div>
                    <a href="{{ route('rider.restock.show', $r) }}" class="btn btn-xs btn-outline" onclick="event.stopPropagation()">Detail</a>
                </div>
                @empty
                <div class="empty-state" style="padding:24px 0"><p>Tidak ada pengantaran restock aktif</p></div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="map-pin" :size="16" /> Driver Sedang Mangkal ({{ $activeDrivers->count() }})</h3></div>
            <div class="card-body" style="padding:12px;max-height:220px;overflow-y:auto">
                @forelse($activeDrivers as $k)
                <div class="lokasi-list-item" style="cursor:pointer" onclick="window.focusRiderMarker('k_{{ $k->id }}')">
                    <div class="lokasi-thumb" style="width:42px;height:42px;background:var(--mint);color:var(--ink)"><x-icon name="map-pin" :size="18" /></div>
                    <div class="lokasi-info">
                        <strong>{{ $k->driver->name ?? 'Driver' }}</strong>
                        <span>{{ $k->lokasiMangkal->nama_lokasi ?? '-' }} • sejak {{ $k->waktu_mulai?->format('H:i') }}</span>
                    </div>
                </div>
                @empty
                <div class="empty-state" style="padding:24px 0"><p>Belum ada driver yang sedang mangkal</p></div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const wonosoboCenter = [-7.3614, 109.9017];
    const driverMarkers = @json($driverMarkers);
    const restockMarkers = @json($restockMarkers);

    const map = L.map('riderFieldMap', {
        center: wonosoboCenter,
        zoom: 13,
        scrollWheelZoom: true,
    });

    const statusEl = document.getElementById('riderMapStatus');
    let fitAllFn = () => map.setView(wonosoboCenter, 13);

    window.BrewSpotOSM.attachControls({
        map,
        cardEl: document.getElementById('riderFieldMapCard'),
        onCenter: () => fitAllFn(),
        onStatus: function (msg, type) {
            if (!statusEl) return;
            statusEl.textContent = msg;
            statusEl.style.color = type === 'error' ? 'var(--danger)' : (type === 'done' ? 'var(--success)' : 'var(--blue)');
        },
    });

    const markerMap = {};
    const bounds = [];

    driverMarkers.forEach(d => {
        const pt = [d.latitude, d.longitude];
        bounds.push(pt);
        const m = L.marker(pt, {
            icon: window.BrewSpotOSM.makeRoutePinIcon('D', 'selesai'),
            title: d.label,
        }).addTo(map);
        m.bindPopup(`
            <div>
                <strong style="color:#0a0a0a;font-size:13px;text-transform:uppercase">${window.BrewSpotOSM.escapeHtml(d.label)}</strong>
                <div style="font-size:11px;color:#14532d;font-weight:700;margin:3px 0">Sedang Mangkal sejak ${window.BrewSpotOSM.escapeHtml(d.mulai)}</div>
                <div style="font-size:11.5px;color:#52524c">${window.BrewSpotOSM.escapeHtml(d.lokasi)}<br>${window.BrewSpotOSM.escapeHtml(d.alamat)}</div>
                <div style="font-size:11px;color:#52524c;margin-top:5px">HP: ${window.BrewSpotOSM.escapeHtml(d.phone)}</div>
            </div>
        `, { className: 'bs-osm-popup' });
        markerMap[d.id] = { marker: m, pt };
    });

    restockMarkers.forEach(r => {
        const pt = [r.latitude + 0.00018, r.longitude + 0.00018];
        bounds.push(pt);
        const m = L.marker(pt, {
            icon: window.BrewSpotOSM.makeRoutePinIcon('R', r.status === 'menunggu' ? 'pending' : 'aktif'),
            title: r.kode,
        }).addTo(map);
        m.bindPopup(`
            <div>
                <strong style="color:#0a0a0a;font-size:13px">${window.BrewSpotOSM.escapeHtml(r.kode)}</strong>
                <div style="font-size:11.5px;color:#52524c;margin:3px 0">Driver: <strong>${window.BrewSpotOSM.escapeHtml(r.driver)}</strong> (${r.items_count} item)</div>
                <div style="font-size:11px;color:#52524c;margin-bottom:7px">${window.BrewSpotOSM.escapeHtml(r.lokasi)} • ${window.BrewSpotOSM.escapeHtml(r.status_label)}</div>
                <a href="${window.BrewSpotOSM.escapeHtml(r.url)}" style="background:#ffe600;color:#0a0a0a;border:1.5px solid #0a0a0a;padding:4px 9px;font-size:11px;font-weight:700;text-decoration:none;text-transform:uppercase">Buka Restock</a>
            </div>
        `, { className: 'bs-osm-popup' });
        markerMap[r.id] = { marker: m, pt };
    });

    function fitAll() {
        if (bounds.length > 1) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
        else if (bounds.length === 1) map.setView(bounds[0], 15);
        else map.setView(wonosoboCenter, 13);
    }
    fitAllFn = fitAll;
    fitAll();

    window.focusRiderMarker = function (key) {
        const entry = markerMap[key];
        if (!entry) return;
        document.getElementById('riderFieldMap').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        map.flyTo(entry.pt, 16, { duration: 0.7 });
        setTimeout(() => entry.marker.openPopup(), 350);
    };
})();
</script>
@endpush

