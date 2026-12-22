@extends('layouts.app')
@section('title','Rute Saya')
@section('page-title','Rute Saya')
@section('page-sub','Peta OpenStreetMap & daftar penugasan rute dari pemilik')

@include('components.osm-helpers')
@push('styles')
<style>
#driverRuteMap {
    height: 420px;
    width: 100%;
    isolation: isolate;
    z-index: 1;
    background: #e2e8f0;
}
.driver-rute-item {
    border: 2px solid var(--ink);
    border-radius: 0;
    padding: 14px;
    margin-bottom: 10px;
    background: #fff;
    transition: all .12s ease;
    cursor: pointer;
}
.driver-rute-item:hover {
    background: #fffef0;
    box-shadow: 3px 3px 0 var(--ink);
    transform: translate(-1px, -1px);
}
.driver-rute-item.is-selected {
    background: var(--yellow);
    box-shadow: 4px 4px 0 var(--ink);
}
</style>
@endpush

@section('content')
@php
    $routesForMap = $rute->getCollection()->map(function ($r) {
        $stops = $r->details->map(function ($d) {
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

        return [
            'id' => $r->id,
            'nama_rute' => $r->nama_rute,
            'tanggal' => $r->tanggal_berlaku->format('d M Y'),
            'status' => $r->status,
            'show_url' => route('driver.rute.show', $r),
            'stops' => $stops,
        ];
    })->values();

    $defaultRouteId = optional($rute->getCollection()->firstWhere('status', 'aktif') ?? $rute->getCollection()->first())->id;
@endphp

<div class="page-header">
    <div>
        <h1>Rute Saya</h1>
        <p>Peta OpenStreetMap titik mangkal &amp; daftar penugasan rute Anda</p>
    </div>
</div>

<div class="grid-col-7-5">
    <!-- OPENSTREETMAP RUTE SAYA -->
    <div class="card bs-map-card" id="driverRuteMapCard">
        <div class="card-header" style="flex-wrap:wrap">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="map" :size="16" /> Peta Rute — Kab. Wonosobo</h3>
                <span id="driverMapActiveRouteBadge" class="badge badge-blue">Belum ada rute</span>
            </div>
        </div>
        <div id="driverRuteMap" class="bs-map-canvas"></div>
        <div style="padding:10px 16px;background:var(--gray-50);border-top:1px solid var(--gray-100);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:.74rem;color:var(--gray-500)">
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:var(--navy);display:inline-block"></span> Menunggu</span>
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:var(--blue);display:inline-block"></span> Sedang Mangkal</span>
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:var(--success);display:inline-block"></span> Selesai</span>
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:#2563eb;box-shadow:0 0 0 2px rgba(37,99,235,.25);display:inline-block"></span> Lokasi Saya</span>
            </div>
            <span id="driverIdxMapStatus">Pilih rute di samping untuk melihat titik mangkal pada peta</span>
        </div>
    </div>

    <!-- DAFTAR RUTE -->
    <div class="card">
        <div class="card-header">
            <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="clipboard" :size="16" /> Daftar Rute ({{ $rute->total() }})</h3>
            <span class="badge badge-gray">Wonosobo</span>
        </div>
        <div class="card-body" style="padding:12px;max-height:440px;overflow-y:auto">
            @forelse($rute as $r)
            <div class="driver-rute-item {{ $r->id === $defaultRouteId ? 'is-selected' : '' }}" data-route-id="{{ $r->id }}">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px">
                    <div style="min-width:0;flex:1">
                        <div style="font-weight:800;font-size:.9rem;color:var(--gray-900)">{{ $r->nama_rute }}</div>
                        <div style="font-size:.75rem;color:var(--gray-500);margin-top:2px;display:inline-flex;align-items:center;gap:5px">
                            <x-icon name="calendar" :size="12" /> {{ $r->tanggal_berlaku->format('d M Y') }} • {{ $r->details->count() }} titik
                        </div>
                    </div>
                    @if($r->status==='aktif') <span class="badge badge-green">Aktif</span>
                    @elseif($r->status==='selesai') <span class="badge badge-blue">Selesai</span>
                    @else <span class="badge badge-gray">Nonaktif</span> @endif
                </div>
                @if($r->details->isNotEmpty())
                <div style="margin-top:8px;font-size:.74rem;color:var(--gray-500);line-height:1.45">
                    {{ $r->details->map(fn($d) => $d->urutan . '. ' . ($d->lokasiMangkal->nama_lokasi ?? '-'))->implode(' → ') }}
                </div>
                @endif
                <div style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap" onclick="event.stopPropagation()">
                    <button type="button" class="btn btn-xs btn-blue" onclick="window.selectDriverRoute({{ $r->id }})"><x-icon name="map-pin" :size="12" /> Lihat Peta</button>
                    <a href="{{ route('driver.rute.show',$r) }}" class="btn btn-xs btn-primary">Detail &amp; Mulai →</a>
                </div>
            </div>
            @empty
            <div class="empty-state" style="padding:40px 16px"><div class="ei"><x-icon name="map" :size="26" /></div><p>Belum ada rute yang ditugaskan</p></div>
            @endforelse
        </div>
        <div style="padding:12px 16px;border-top:1px solid var(--gray-100)">{{ $rute->links('vendor.pagination.simple-bs') }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const wonosoboCenter = [-7.3614, 109.9017];
    const routesData = @json($routesForMap);
    const initialRouteId = @json($defaultRouteId);

    const map = L.map('driverRuteMap', {
        center: wonosoboCenter,
        zoom: 13,
        scrollWheelZoom: true,
    });

    const statusEl = document.getElementById('driverIdxMapStatus');
    const routeBadgeEl = document.getElementById('driverMapActiveRouteBadge');
    let fitCurrentRouteFn = () => map.setView(wonosoboCenter, 13);

    window.BrewSpotOSM.attachControls({
        map,
        cardEl: document.getElementById('driverRuteMapCard'),
        onCenter: () => fitCurrentRouteFn(),
        onStatus: function (msg, type) {
            if (!statusEl) return;
            statusEl.textContent = msg;
            statusEl.style.color = type === 'error' ? 'var(--danger)' : (type === 'done' ? 'var(--success)' : 'var(--blue)');
        },
    });

    const routeLayerGroup = L.layerGroup().addTo(map);
    let currentBounds = [];

    function fitCurrentRoute() {
        if (currentBounds.length > 1) {
            map.fitBounds(currentBounds, { padding: [40, 40], maxZoom: 15 });
        } else if (currentBounds.length === 1) {
            map.setView(currentBounds[0], 15);
        } else {
            map.setView(wonosoboCenter, 13);
        }
    }

    window.selectDriverRoute = function (routeId) {
        const route = routesData.find(r => Number(r.id) === Number(routeId));
        routeLayerGroup.clearLayers();
        currentBounds = [];

        document.querySelectorAll('.driver-rute-item[data-route-id]').forEach(el => {
            el.classList.toggle('is-selected', Number(el.dataset.routeId) === Number(routeId));
        });

        if (!route) {
            if (routeBadgeEl) routeBadgeEl.textContent = 'Belum ada rute';
            fitCurrentRoute();
            return;
        }

        if (routeBadgeEl) {
            routeBadgeEl.textContent = `${route.nama_rute} (${route.stops.length} titik)`;
        }

        const latLngs = [];
        route.stops.forEach(stop => {
            const point = [stop.latitude, stop.longitude];
            latLngs.push(point);
            currentBounds.push(point);

            const marker = L.marker(point, {
                icon: window.BrewSpotOSM.makeRoutePinIcon(stop.urutan, stop.status),
                title: `${stop.urutan}. ${stop.nama_lokasi}`,
            }).addTo(routeLayerGroup);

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
                    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px">
                        <a href="${window.BrewSpotOSM.escapeHtml(route.show_url)}" style="background:#ffe600;color:#0a0a0a;border:1.5px solid #0a0a0a;padding:4px 9px;font-size:11px;font-weight:700;text-decoration:none;text-transform:uppercase">Buka Detail</a>
                        <a href="${osmLink}" target="_blank" rel="noopener" style="background:#fff;color:#0a0a0a;border:1.5px solid #0a0a0a;padding:4px 9px;font-size:11px;font-weight:700;text-decoration:none;text-transform:uppercase">Navigasi OSM ↗</a>
                    </div>
                </div>
            `, { className: 'bs-osm-popup' });
        });

        if (latLngs.length > 1) {
            L.polyline(latLngs, {
                color: '#ff3b1d',
                weight: 3.5,
                opacity: 0.85,
                dashArray: '8, 6',
            }).addTo(routeLayerGroup);
        }

        fitCurrentRoute();
    };

    fitCurrentRouteFn = fitCurrentRoute;

    document.querySelectorAll('.driver-rute-item[data-route-id]').forEach(el => {
        el.addEventListener('click', function () {
            window.selectDriverRoute(this.dataset.routeId);
        });
    });

    if (initialRouteId) {
        window.selectDriverRoute(initialRouteId);
    }
})();
</script>
@endpush
