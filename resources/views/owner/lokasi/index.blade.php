@extends('layouts.app')
@section('title','Titik Mangkal')
@section('page-title','Titik Mangkal')
@section('page-sub','Peta OpenStreetMap & daftar lokasi berjualan di Kabupaten Wonosobo, Jawa Tengah')

@include('components.osm-helpers')
@push('styles')
<style>
#wonosoboMap {
    height: 420px;
    width: 100%;
    isolation: isolate;
    z-index: 1;
    background: #e2e8f0;
}
.bs-map-pin {
    width: 30px;
    height: 30px;
    border-radius: 50% 50% 50% 0;
    transform: rotate(-45deg);
    border: 2.5px solid #ffffff;
    box-shadow: 0 4px 10px rgba(13, 27, 62, 0.32);
    display: grid;
    place-items: center;
    transition: transform .15s ease;
}
.bs-map-pin.active {
    background: linear-gradient(135deg, #0d1b3e 0%, #1a56db 100%);
}
.bs-map-pin.inactive {
    background: #94a3b8;
}
.bs-map-pin-inner {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #fbbf24;
    transform: rotate(45deg);
}
.bs-map-pin.inactive .bs-map-pin-inner {
    background: #f1f5f9;
}
.bs-osm-popup .leaflet-popup-content-wrapper {
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(13, 27, 62, 0.18);
    padding: 2px;
}
.bs-osm-popup .leaflet-popup-content {
    margin: 11px 13px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    min-width: 210px;
}
.lokasi-list-item.is-selected {
    border-color: var(--blue);
    background: #eff6ff;
}
</style>
@endpush

@section('content')
@php
    $mappedLocations = $mapLokasi->filter(fn($l) => $l->latitude !== null && $l->longitude !== null)->values();
    $mapMarkersData = $mappedLocations->map(fn($l) => [
        'id' => $l->id,
        'nama_lokasi' => $l->nama_lokasi,
        'alamat' => $l->alamat,
        'deskripsi' => $l->deskripsi,
        'latitude' => (float) $l->latitude,
        'longitude' => (float) $l->longitude,
        'is_active' => (bool) $l->is_active,
        'kunjungan_count' => (int) ($l->kunjungan_count ?? 0),
        'edit_url' => route('owner.lokasi.edit', $l),
    ])->values();
@endphp

<div class="page-header">
    <div>
        <h1>Titik Mangkal Wonosobo</h1>
        <p>Pemetaan OpenStreetMap area Kabupaten Wonosobo, Jawa Tengah</p>
    </div>
    <div class="action-bar">
        <div class="input-group" style="width:220px">
            <span class="ig-icon" style="display:grid;place-items:center"><x-icon name="search" :size="14" /></span>
            <input type="text" id="searchLokasi" class="form-control" placeholder="Cari lokasi Wonosobo..." style="padding-left:32px">
        </div>
        <a href="{{ route('owner.lokasi.create') }}" class="btn btn-primary">+ Tambah Lokasi</a>
    </div>
</div>

<div class="grid-col-7-5">
    <!-- OPENSTREETMAP -->
    <div class="card bs-map-card" id="wonosoboMapCard">
        <div class="card-header" style="flex-wrap:wrap">
            <div style="display:flex;align-items:center;gap:8px">
                <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="map" :size="16" /> Peta OpenStreetMap — Kab. Wonosobo</h3>
                <span class="badge badge-blue">{{ $mappedLocations->count() }} titik terpetakan</span>
            </div>
        </div>
        <div id="wonosoboMap" class="bs-map-canvas"></div>
        <div style="padding:10px 16px;background:var(--gray-50);border-top:1px solid var(--gray-100);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:.74rem;color:var(--gray-500)">
            <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:var(--blue);display:inline-block"></span> Lokasi Aktif</span>
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:var(--gray-400);display:inline-block"></span> Nonaktif</span>
                <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:50%;background:#2563eb;box-shadow:0 0 0 2px rgba(37,99,235,.25);display:inline-block"></span> Lokasi Saya</span>
            </div>
            <span id="indexMapStatus">Klik pin peta atau daftar lokasi untuk fokus ke titik mangkal</span>
        </div>
    </div>

    <!-- LIST -->
    <div class="card">
        <div class="card-header">
            <h3>Daftar Lokasi ({{ $lokasi->total() }})</h3>
            <span class="badge badge-gray">Jawa Tengah</span>
        </div>
        <div class="card-body" style="padding:12px;max-height:420px;overflow-y:auto" id="lokasiList">
            @forelse($lokasi as $l)
            <div
                class="lokasi-list-item"
                data-lokasi-id="{{ $l->id }}"
                data-lat="{{ $l->latitude }}"
                data-lng="{{ $l->longitude }}"
                style="{{ ($l->latitude && $l->longitude) ? 'cursor:pointer' : '' }}"
            >
                <div class="lokasi-thumb" style="background:{{ $l->is_active ? 'var(--blue-soft)':'var(--gray-100)' }};color:{{ $l->is_active ? 'var(--blue)':'var(--gray-400)' }}"><x-icon name="map-pin" :size="20" /></div>
                <div class="lokasi-info">
                    <strong>{{ $l->nama_lokasi }}</strong>
                    <span>{{ Str::limit($l->alamat, 48) }}</span>
                    <div style="margin-top:5px;display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                        @if($l->is_active) <span class="badge badge-green">Aktif</span>
                        @else <span class="badge badge-red">Nonaktif</span> @endif
                        @if($l->latitude && $l->longitude)
                            <span style="font-size:.68rem;color:var(--gray-400)">{{ number_format($l->latitude, 4) }}, {{ number_format($l->longitude, 4) }}</span>
                        @else
                            <span style="font-size:.68rem;color:var(--warning)">Belum dipetakan</span>
                        @endif
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;gap:5px" onclick="event.stopPropagation()">
                    <a href="{{ route('owner.lokasi.edit',$l) }}" class="btn btn-xs btn-outline" title="Edit Lokasi"><x-icon name="edit" :size="12" /></a>
                    <form method="POST" action="{{ route('owner.lokasi.toggle-status',$l) }}">
                        @csrf @method('PATCH')
                        <button class="btn btn-xs {{ $l->is_active ? 'btn-danger':'btn-success' }}" title="{{ $l->is_active ? 'Nonaktifkan':'Aktifkan' }}"><x-icon :name="$l->is_active ? 'pause' : 'play'" :size="12" /></button>
                    </form>
                </div>
            </div>
            @empty
            <div class="empty-state"><div class="ei"><x-icon name="map-pin" :size="26" /></div><p>Belum ada lokasi</p><a href="{{ route('owner.lokasi.create') }}" class="btn btn-primary btn-sm" style="margin-top:10px">Tambah Sekarang</a></div>
            @endforelse
        </div>
        <div style="padding:12px 16px;border-top:1px solid var(--gray-100)">{{ $lokasi->links('vendor.pagination.simple-bs') }}</div>
    </div>
</div>

<!-- TABLE -->
<div class="card" style="margin-top:18px">
    <div class="card-header"><h3>Semua Titik Mangkal</h3></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Nama Lokasi</th><th>Alamat</th><th>Koordinat (OSM)</th><th>Kunjungan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody id="lokasiTableBody">
            @forelse($lokasi as $i => $l)
            <tr data-lokasi-row>
                <td style="color:var(--gray-400)">{{ $lokasi->firstItem()+$i }}</td>
                <td><strong>{{ $l->nama_lokasi }}</strong>@if($l->deskripsi)<br><small style="color:var(--gray-400)">{{ Str::limit($l->deskripsi,50) }}</small>@endif</td>
                <td style="font-size:.8rem;color:var(--gray-500);max-width:220px">{{ $l->alamat }}</td>
                <td style="font-size:.75rem;color:var(--gray-500);white-space:nowrap">
                    @if($l->latitude && $l->longitude)
                        <code>{{ number_format($l->latitude, 5) }}, {{ number_format($l->longitude, 5) }}</code>
                    @else
                        <span style="color:var(--gray-400)">–</span>
                    @endif
                </td>
                <td><span class="badge badge-blue">{{ $l->kunjungan_count }}</span></td>
                <td>@if($l->is_active)<span class="badge badge-green">Aktif</span>@else<span class="badge badge-red">Nonaktif</span>@endif</td>
                <td>
                    <div style="display:flex;gap:5px;flex-wrap:wrap">
                        @if($l->latitude && $l->longitude)
                        <button type="button" class="btn btn-xs btn-blue" onclick="window.focusWonosoboMarker({{ $l->id }})"><x-icon name="map-pin" :size="12" /> Peta</button>
                        @endif
                        <a href="{{ route('owner.lokasi.edit',$l) }}" class="btn btn-xs btn-outline">Edit</a>
                        <form method="POST" action="{{ route('owner.lokasi.toggle-status',$l) }}" style="display:inline">
                            @csrf @method('PATCH')
                            <button class="btn btn-xs {{ $l->is_active ? 'btn-danger':'btn-success' }}">{{ $l->is_active ? 'Nonaktifkan':'Aktifkan' }}</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="7"><div class="empty-state" style="padding:30px"><div class="ei"><x-icon name="map-pin" :size="26" /></div><p>Belum ada titik mangkal</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const wonosoboCenter = [-7.3614, 109.9017];
    const locations = @json($mapMarkersData);

    const map = L.map('wonosoboMap', {
        center: wonosoboCenter,
        zoom: 13,
        scrollWheelZoom: true,
    });

    const statusEl = document.getElementById('indexMapStatus');
    let fitAllMarkersFn = () => map.setView(wonosoboCenter, 13);

    window.BrewSpotOSM.attachControls({
        map,
        cardEl: document.getElementById('wonosoboMapCard'),
        onCenter: () => fitAllMarkersFn(),
        onStatus: function (msg, type) {
            if (!statusEl) return;
            statusEl.textContent = msg;
            statusEl.style.color = type === 'error' ? 'var(--danger)' : (type === 'done' ? 'var(--success)' : 'var(--blue)');
        },
    });

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function makePinIcon(isActive) {
        return L.divIcon({
            className: '',
            html: `<div class="bs-map-pin ${isActive ? 'active' : 'inactive'}"><div class="bs-map-pin-inner"></div></div>`,
            iconSize: [30, 30],
            iconAnchor: [15, 30],
            popupAnchor: [0, -28],
        });
    }

    const markerById = {};
    const boundsPoints = [];

    locations.forEach(loc => {
        const marker = L.marker([loc.latitude, loc.longitude], {
            icon: makePinIcon(loc.is_active),
            title: loc.nama_lokasi,
        }).addTo(map);

        const statusBadge = loc.is_active
            ? '<span style="background:#d1fae5;color:#065f46;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:700">Aktif</span>'
            : '<span style="background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:700">Nonaktif</span>';

        const osmLink = `https://www.openstreetmap.org/?mlat=${loc.latitude}&mlon=${loc.longitude}#map=17/${loc.latitude}/${loc.longitude}`;

        const popupHtml = `
            <div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:5px">
                    <strong style="font-size:13px;color:#0d1b3e">${escapeHtml(loc.nama_lokasi)}</strong>
                    ${statusBadge}
                </div>
                <div style="font-size:11.5px;color:#475569;line-height:1.45;margin-bottom:6px">${escapeHtml(loc.alamat)}</div>
                ${loc.deskripsi ? `<div style="font-size:11px;color:#64748b;margin-bottom:6px">${escapeHtml(loc.deskripsi)}</div>` : ''}
                <div style="font-size:10.5px;color:#64748b;margin-bottom:8px">
                    Koordinat: <code>${loc.latitude.toFixed(5)}, ${loc.longitude.toFixed(5)}</code> • ${loc.kunjungan_count} kunjungan
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap">
                    <a href="${escapeHtml(loc.edit_url)}" style="background:#0d1b3e;color:#fff;padding:4px 9px;border-radius:6px;font-size:11px;font-weight:600;text-decoration:none">Edit Lokasi</a>
                    <a href="${osmLink}" target="_blank" rel="noopener" style="background:#eff6ff;color:#1a56db;border:1px solid #bfdbfe;padding:4px 9px;border-radius:6px;font-size:11px;font-weight:600;text-decoration:none">Buka OSM ↗</a>
                </div>
            </div>
        `;

        marker.bindPopup(popupHtml, { className: 'bs-osm-popup' });
        markerById[loc.id] = { marker, loc };
        boundsPoints.push([loc.latitude, loc.longitude]);
    });

    function fitAllMarkers() {
        if (boundsPoints.length > 1) {
            map.fitBounds(boundsPoints, { padding: [36, 36], maxZoom: 15 });
        } else if (boundsPoints.length === 1) {
            map.setView(boundsPoints[0], 15);
        } else {
            map.setView(wonosoboCenter, 13);
        }
    }

    fitAllMarkersFn = fitAllMarkers;
    fitAllMarkers();

    window.focusWonosoboMarker = function (id) {
        const entry = markerById[id];
        if (!entry) return;
        document.querySelectorAll('.lokasi-list-item').forEach(el => {
            el.classList.toggle('is-selected', Number(el.dataset.lokasiId) === Number(id));
        });
        document.getElementById('wonosoboMap').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        map.flyTo([entry.loc.latitude, entry.loc.longitude], 16, { duration: 0.7 });
        setTimeout(() => entry.marker.openPopup(), 350);
    };

    document.querySelectorAll('.lokasi-list-item[data-lokasi-id]').forEach(item => {
        item.addEventListener('click', function () {
            const id = Number(this.dataset.lokasiId);
            if (markerById[id]) {
                window.focusWonosoboMarker(id);
            }
        });
    });

    document.getElementById('searchLokasi').addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('.lokasi-list-item').forEach(el => {
            el.style.display = el.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
        document.querySelectorAll('#lokasiTableBody tr[data-lokasi-row]').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
})();
</script>
@endpush
