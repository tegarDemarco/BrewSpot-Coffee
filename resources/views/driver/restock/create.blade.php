@extends('layouts.app')
@section('title','Ajukan Request Restock')
@section('page-title','Ajukan Request Restock')
@section('page-sub','Bagikan lokasi real-time Anda sesuai rute aktif dan ajukan stok baru ke Rider')

@include('components.osm-helpers')
@push('styles')
<style>
#driverRestockMap {
    height: 330px;
    width: 100%;
    isolation: isolate;
    z-index: 1;
    background: #e2e8f0;
}
.rs-stop-chips {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    margin-top: 10px;
}
.rs-stop-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 10px;
    border-radius: 0;
    border: 2px solid var(--ink);
    background: #fff;
    color: var(--ink);
    font-size: .72rem;
    font-weight: 700;
    cursor: pointer;
    transition: all .12s ease;
}
.rs-stop-chip:hover {
    background: #fffef0;
    box-shadow: 2px 2px 0 var(--ink);
}
.rs-stop-chip.is-active {
    background: var(--yellow);
    color: var(--ink);
    box-shadow: 2px 2px 0 var(--ink);
}
.rs-gps-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 0;
    font-family: 'IBM Plex Mono', monospace;
    font-size: .68rem;
    font-weight: 700;
    text-transform: uppercase;
    background: #fff;
    color: var(--ink);
    border: 2px solid var(--ink);
}
.rs-gps-pill.live {
    background: var(--mint);
    color: var(--ink);
    border-color: var(--ink);
}
.rs-gps-pill.warn {
    background: var(--yellow);
    color: var(--ink);
    border-color: var(--ink);
}
</style>
@endpush

@section('content')
@php
    $routeStops = $ruteAktif
        ? $ruteAktif->details->map(function ($d) {
            $loc = $d->lokasiMangkal;
            if (! $loc || $loc->latitude === null || $loc->longitude === null) {
                return null;
            }
            $kj = $d->kunjungan->first();
            return [
                'detail_id' => $d->id,
                'lokasi_id' => $loc->id,
                'urutan' => (int) $d->urutan,
                'nama_lokasi' => $loc->nama_lokasi,
                'alamat' => $loc->alamat,
                'latitude' => (float) $loc->latitude,
                'longitude' => (float) $loc->longitude,
                'jam_mulai' => $d->jam_rencana_mulai ? substr($d->jam_rencana_mulai, 0, 5) : null,
                'jam_selesai' => $d->jam_rencana_selesai ? substr($d->jam_rencana_selesai, 0, 5) : null,
                'status' => $kj?->status ?? 'pending',
            ];
        })->filter()->values()
        : collect();

    $allLokasiCoords = $lokasi->filter(fn ($l) => $l->latitude !== null && $l->longitude !== null)
        ->mapWithKeys(fn ($l) => [
            $l->id => [
                'id' => $l->id,
                'nama' => $l->nama_lokasi,
                'alamat' => $l->alamat,
                'lat' => (float) $l->latitude,
                'lng' => (float) $l->longitude,
            ],
        ]);
@endphp

<div class="page-header">
    <div>
        <h1>Ajukan Request Restock</h1>
        <p>Peta OpenStreetMap real-time sesuai rute Anda saat ini &amp; kebutuhan stok lapangan</p>
    </div>
    <a href="{{ route('driver.restock.index') }}" class="btn btn-outline">← Kembali</a>
</div>

<form method="POST" action="{{ route('driver.restock.store') }}">
    @csrf
    <input type="hidden" name="driver_latitude" id="driverLatitudeInput" value="{{ old('driver_latitude') }}">
    <input type="hidden" name="driver_longitude" id="driverLongitudeInput" value="{{ old('driver_longitude') }}">

    <div class="grid-col-7-5">
        <!-- LEFT: OPENSTREETMAP RUTE SAYA & REAL-TIME LOKASI + PRIORITAS -->
        <div class="card bs-map-card" id="driverRestockMapCard">
            <div class="card-header" style="flex-wrap:wrap">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                    <h3 style="display:inline-flex;align-items:center;gap:7px">
                        <x-icon name="map" :size="16" /> Lokasi Real-Time &amp; Rute Saat Ini
                    </h3>
                    @if($ruteAktif)
                        <span class="badge badge-blue">{{ $ruteAktif->nama_rute }}</span>
                    @endif
                </div>
                <span id="driverLiveGpsBadge" class="rs-gps-pill">
                    <span style="width:7px;height:7px;border-radius:50%;background:currentColor;display:inline-block"></span>
                    Mendeteksi GPS...
                </span>
            </div>

            <div id="driverRestockMap" class="bs-map-canvas"></div>

            <div style="padding:9px 16px;background:var(--gray-50);border-top:1px solid var(--gray-100);border-bottom:1px solid var(--gray-100);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:.73rem;color:var(--gray-500)">
                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                    <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:9px;height:9px;background:var(--red);border:1.5px solid var(--ink);display:inline-block"></span> Posisi Pengantaran / GPS Anda</span>
                    <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:9px;height:9px;background:var(--yellow);border:1.5px solid var(--ink);display:inline-block"></span> Sedang Mangkal</span>
                    <span style="display:inline-flex;align-items:center;gap:5px"><span style="width:9px;height:9px;background:var(--ink);display:inline-block"></span> Titik Rute</span>
                </div>
                <span id="driverRestockMapStatus">Klik peta Wonosobo atau pilih titik rute untuk set posisi akurat</span>
            </div>

            <div class="card-body">
                @if($kunjunganAktif?->lokasiMangkal)
                <div class="alert alert-success" style="font-size:.8rem;margin-bottom:12px">
                    <x-icon name="map-pin" :size="15" />
                    <span>Kunjungan aktif saat ini: <strong>{{ $kunjunganAktif->lokasiMangkal->nama_lokasi }}</strong></span>
                </div>
                @endif

                @if($routeStops->isNotEmpty())
                <div style="margin-bottom:14px">
                    <div style="font-size:.75rem;font-weight:700;color:var(--gray-500);text-transform:uppercase;letter-spacing:.05em">
                        Titik Rute Saya ({{ $ruteAktif->tanggal_berlaku->format('d M Y') }}) — klik untuk pilih tujuan antar
                    </div>
                    <div class="rs-stop-chips" id="routeStopChips">
                        @foreach($routeStops as $st)
                        <button
                            type="button"
                            class="rs-stop-chip {{ (string) old('lokasi_mangkal_id', $kunjunganAktif?->lokasi_mangkal_id) === (string) $st['lokasi_id'] ? 'is-active' : '' }}"
                            data-lokasi-id="{{ $st['lokasi_id'] }}"
                        >
                            <span>{{ $st['urutan'] }}. {{ $st['nama_lokasi'] }}</span>
                        </button>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Titik Lokasi Pengantaran</label>
                        <select name="lokasi_mangkal_id" id="driverRestockLokasiSelect" class="form-control">
                            <option value="">-- Otomatis dari kunjungan aktif / GPS --</option>
                            @foreach($lokasi as $lok)
                            <option value="{{ $lok->id }}" {{ old('lokasi_mangkal_id', $kunjunganAktif?->lokasi_mangkal_id)==$lok->id ? 'selected' : '' }}>{{ $lok->nama_lokasi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prioritas *</label>
                        <select name="prioritas" class="form-control" required>
                            <option value="normal" {{ old('prioritas')==='normal' ? 'selected' : '' }}>Normal</option>
                            <option value="mendesak" {{ old('prioritas')==='mendesak' ? 'selected' : '' }}>Mendesak (Stok hampir habis)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:0">
                    <label class="form-label">Catatan untuk Rider</label>
                    <textarea name="catatan_driver" class="form-control" style="min-height:72px" placeholder="cth: Tolong parkir dekat pintu timur kampus...">{{ old('catatan_driver') }}</textarea>
                </div>
            </div>
        </div>

        <!-- RIGHT: STOK YANG DIBUTUHKAN -->
        <div class="card">
            <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="package" :size="16" /> Stok yang Dibutuhkan</h3></div>
            <div class="card-body">
                <div id="driver-restock-items"></div>
                <button type="button" onclick="addDriverRestockItem()" class="btn btn-outline" style="width:100%;border-style:dashed;justify-content:center;margin-top:4px">
                    <x-icon name="plus" :size="14" /> Tambah Item Stok
                </button>
            </div>
        </div>
    </div>

    <div style="margin-top:16px;display:flex;justify-content:flex-end;gap:10px">
        <a href="{{ route('driver.restock.index') }}" class="btn btn-outline">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="truck" :size="15" /> Kirim Request ke Rider</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const wonosoboCenter = [-7.3614, 109.9017];
    const routeStops = @json($routeStops);
    const allLokasiCoords = @json($allLokasiCoords);
    const lokasiSelect = document.getElementById('driverRestockLokasiSelect');
    const latInput = document.getElementById('driverLatitudeInput');
    const lngInput = document.getElementById('driverLongitudeInput');
    const gpsBadge = document.getElementById('driverLiveGpsBadge');
    const statusEl = document.getElementById('driverRestockMapStatus');

    const map = L.map('driverRestockMap', {
        center: wonosoboCenter,
        zoom: 13,
        scrollWheelZoom: true,
    });

    function setMapStatus(msg, type = '') {
        if (!statusEl) return;
        statusEl.textContent = msg;
        statusEl.style.color = type === 'error' ? 'var(--danger)' : (type === 'done' ? 'var(--success)' : 'var(--blue)');
    }

    let fitRouteFn = () => map.setView(wonosoboCenter, 13);

    window.BrewSpotOSM.attachControls({
        map,
        cardEl: document.getElementById('driverRestockMapCard'),
        onCenter: () => fitRouteFn(),
        onLocateSuccess: function (lat, lng, accuracy) {
            updateRealTimeDriverMarker(lat, lng, accuracy, false);
        },
        onStatus: setMapStatus,
    });

    const routeMarkerByLokasiId = {};
    const boundsPoints = [];
    const linePoints = [];

    routeStops.forEach(stop => {
        const pt = [stop.latitude, stop.longitude];
        boundsPoints.push(pt);
        linePoints.push(pt);

        const marker = L.marker(pt, {
            icon: window.BrewSpotOSM.makeRoutePinIcon(stop.urutan, stop.status),
            title: `${stop.urutan}. ${stop.nama_lokasi}`,
        }).addTo(map);

        const jamText = (stop.jam_mulai && stop.jam_selesai)
            ? `<div style="font-size:11px;color:#ff3b1d;font-weight:700;margin-top:3px">${window.BrewSpotOSM.escapeHtml(stop.jam_mulai)} – ${window.BrewSpotOSM.escapeHtml(stop.jam_selesai)}</div>`
            : '';

        marker.bindPopup(`
            <div>
                <strong style="font-size:13px;color:#0a0a0a;text-transform:uppercase">${stop.urutan}. ${window.BrewSpotOSM.escapeHtml(stop.nama_lokasi)}</strong>
                <div style="font-size:11.5px;color:#52524c;margin-top:3px">${window.BrewSpotOSM.escapeHtml(stop.alamat)}</div>
                ${jamText}
            </div>
        `, { className: 'bs-osm-popup' });

        marker.on('click', () => selectStopLocation(stop.lokasi_id, false));
        routeMarkerByLokasiId[stop.lokasi_id] = { marker, pt };
    });

    if (linePoints.length > 1) {
        L.polyline(linePoints, {
            color: '#ff3b1d',
            weight: 3.5,
            opacity: 0.85,
            dashArray: '8, 6',
        }).addTo(map);
    }

    function fitRoute() {
        if (boundsPoints.length > 1) {
            map.fitBounds(boundsPoints, { padding: [36, 36], maxZoom: 15 });
        } else if (boundsPoints.length === 1) {
            map.setView(boundsPoints[0], 15);
        } else {
            map.setView(wonosoboCenter, 13);
        }
    }
    fitRouteFn = fitRoute;
    fitRoute();

    function selectStopLocation(lokasiId, panMap = true) {
        if (lokasiSelect && lokasiId) {
            lokasiSelect.value = String(lokasiId);
        }
        document.querySelectorAll('.rs-stop-chip[data-lokasi-id]').forEach(chip => {
            chip.classList.toggle('is-active', String(chip.dataset.lokasiId) === String(lokasiId));
        });

        const entry = routeMarkerByLokasiId[lokasiId];
        if (entry) {
            if (panMap) map.flyTo(entry.pt, 15, { duration: 0.6 });
            entry.marker.openPopup();
        } else if (allLokasiCoords[lokasiId]) {
            const loc = allLokasiCoords[lokasiId];
            if (panMap) map.flyTo([loc.lat, loc.lng], 15, { duration: 0.6 });
        }
    }

    document.querySelectorAll('.rs-stop-chip[data-lokasi-id]').forEach(chip => {
        chip.addEventListener('click', () => selectStopLocation(chip.dataset.lokasiId, true));
    });

    if (lokasiSelect) {
        lokasiSelect.addEventListener('change', () => selectStopLocation(lokasiSelect.value, true));
    }

    // Real-time GPS & manual accurate Wonosobo pin placement for Driver
    let liveMarker = null;
    let liveAccuracy = null;
    let hasCenteredOnGps = false;
    let pinSource = null; // 'manual' | 'gps' | 'stop'

    function placeDriverMarker(lat, lng, accuracy, sourceLabel, shouldPan = false) {
        if (!window.BrewSpotOSM.isWithinWonosobo(lat, lng)) {
            return;
        }
        if (latInput) latInput.value = Number(lat).toFixed(7);
        if (lngInput) lngInput.value = Number(lng).toFixed(7);

        if (liveMarker) map.removeLayer(liveMarker);
        if (liveAccuracy) map.removeLayer(liveAccuracy);

        const gpsIcon = L.divIcon({
            className: '',
            html: '<div class="bs-device-dot"></div>',
            iconSize: [16, 16],
            iconAnchor: [8, 8],
        });

        if (accuracy && accuracy <= 2000) {
            liveAccuracy = L.circle([lat, lng], {
                radius: Math.max(accuracy, 15),
                color: '#0a0a0a',
                fillColor: '#ffe600',
                fillOpacity: 0.18,
                weight: 2,
            }).addTo(map);
        }

        liveMarker = L.marker([lat, lng], { icon: gpsIcon, draggable: true, zIndexOffset: 950 })
            .addTo(map)
            .bindPopup(
                `<div style="font-family:'Space Grotesk',sans-serif;font-size:12px">` +
                `<strong style="color:#0a0a0a;text-transform:uppercase">${window.BrewSpotOSM.escapeHtml(sourceLabel)}</strong><br>` +
                `<span style="color:#52524c"><code>${Number(lat).toFixed(6)}, ${Number(lng).toFixed(6)}</code></span><br>` +
                `<span style="color:#52524c;font-size:11px">Geser pin atau klik peta untuk presisi lokasi</span>` +
                `</div>`
            );

        liveMarker.on('dragend', function () {
            const p = liveMarker.getLatLng();
            if (window.BrewSpotOSM.isWithinWonosobo(p.lat, p.lng)) {
                pinSource = 'manual';
                placeDriverMarker(p.lat, p.lng, null, 'Titik Posisi Dipilih Manual', false);
                if (gpsBadge) {
                    gpsBadge.className = 'rs-gps-pill live';
                    gpsBadge.innerHTML = `<span style="width:7px;height:7px;background:currentColor;display:inline-block"></span> Pin Manual Akurat`;
                }
                setMapStatus(`Pin posisi diperbarui (${p.lat.toFixed(5)}, ${p.lng.toFixed(5)})`, 'done');
            }
        });

        if (shouldPan) {
            map.flyTo([lat, lng], 16, { duration: 0.6 });
        }
    }

    function updateRealTimeDriverMarker(lat, lng, accuracy, shouldPanIfFirst = true) {
        if (!window.BrewSpotOSM.isWithinWonosobo(lat, lng) || (accuracy && accuracy > 2000)) {
            if (gpsBadge) {
                gpsBadge.className = 'rs-gps-pill warn';
                gpsBadge.innerHTML = `<span style="width:7px;height:7px;background:currentColor;display:inline-block"></span> Pakai Titik Wonosobo`;
            }
            if (pinSource !== 'manual' && lokasiSelect?.value && allLokasiCoords[lokasiSelect.value]) {
                const loc = allLokasiCoords[lokasiSelect.value];
                placeDriverMarker(loc.lat, loc.lng, null, `Titik Lokasi: ${loc.nama}`, false);
            }
            setMapStatus(
                !window.BrewSpotOSM.isWithinWonosobo(lat, lng)
                    ? `GPS perangkat (${Number(lat).toFixed(2)}, ${Number(lng).toFixed(2)}) di luar Wonosobo — memakai titik mangkal Wonosobo. Klik peta untuk geser pin.`
                    : `Akurasi GPS rendah (±${Math.round(accuracy || 0)} m) — klik peta untuk titik tepat Anda.`,
                'error'
            );
            return;
        }

        if (pinSource === 'manual') return;
        pinSource = 'gps';
        placeDriverMarker(lat, lng, accuracy, `GPS Live (±${Math.round(accuracy || 0)}m)`, shouldPanIfFirst && !hasCenteredOnGps);
        hasCenteredOnGps = true;

        if (gpsBadge) {
            gpsBadge.className = 'rs-gps-pill live';
            gpsBadge.innerHTML = `<span style="width:7px;height:7px;background:currentColor;display:inline-block"></span> GPS Live (±${Math.round(accuracy || 0)}m)`;
        }
        setMapStatus(`Lokasi GPS akurat aktif (${Number(lat).toFixed(5)}, ${Number(lng).toFixed(5)})`, 'done');
    }

    // Allow driver to click directly on the Wonosobo map to pinpoint exact delivery spot
    map.on('click', function (e) {
        if (!window.BrewSpotOSM.isWithinWonosobo(e.latlng.lat, e.latlng.lng)) {
            setMapStatus('Pilih titik di dalam area Kabupaten Wonosobo.', 'error');
            return;
        }
        pinSource = 'manual';
        placeDriverMarker(e.latlng.lat, e.latlng.lng, null, 'Titik Posisi Dipilih Manual', false);
        if (gpsBadge) {
            gpsBadge.className = 'rs-gps-pill live';
            gpsBadge.innerHTML = `<span style="width:7px;height:7px;background:currentColor;display:inline-block"></span> Pin Manual Akurat`;
        }
        setMapStatus(`Posisi antar ditentukan di peta (${e.latlng.lat.toFixed(5)}, ${e.latlng.lng.toFixed(5)})`, 'done');
    });

    // Initialize fallback marker on selected location immediately
    if (lokasiSelect?.value && allLokasiCoords[lokasiSelect.value]) {
        const initLoc = allLokasiCoords[lokasiSelect.value];
        pinSource = 'stop';
        placeDriverMarker(initLoc.lat, initLoc.lng, null, `Titik Lokasi: ${initLoc.nama}`, boundsPoints.length === 0);
    }

    const origSelectStopLocation = selectStopLocation;
    selectStopLocation = function (lokasiId, panMap = true) {
        origSelectStopLocation(lokasiId, panMap);
        if (pinSource !== 'gps' && lokasiId && allLokasiCoords[lokasiId]) {
            const loc = allLokasiCoords[lokasiId];
            pinSource = 'stop';
            placeDriverMarker(loc.lat, loc.lng, null, `Titik Lokasi: ${loc.nama}`, false);
        }
    };

    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(
            function (pos) {
                updateRealTimeDriverMarker(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy, true);
            },
            function () {
                if (gpsBadge) {
                    gpsBadge.className = 'rs-gps-pill warn';
                    gpsBadge.innerHTML = `<span style="width:7px;height:7px;border-radius:50%;background:currentColor;display:inline-block"></span> Pakai Titik Rute`;
                }
                setMapStatus('Izin GPS belum aktif — titik rute aktif digunakan sebagai lokasi antar.', 'error');
            },
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 10000 }
        );
    } else if (gpsBadge) {
        gpsBadge.className = 'rs-gps-pill warn';
        gpsBadge.textContent = 'Pakai Titik Rute';
    }
})();

@php
    $drMenusJson = $menus->map(fn($m) => ['id' => $m->id, 'nama' => $m->nama_menu, 'satuan' => 'cup', 'stok' => $m->stok_produksi])->values();
    $drBahanJson = $bahanBaku->map(fn($b) => ['id' => $b->id, 'nama' => $b->nama_bahan, 'satuan' => $b->satuan])->values();
@endphp
const drMenus = @json($drMenusJson);
const drBahan = @json($drBahanJson);
let dIdx = 0;

function drOptions(type) {
    if (type === 'menu') {
        return drMenus.map(m => `<option value="${m.id}" data-satuan="${m.satuan}">${m.nama} (stok produksi: ${m.stok} cup)</option>`).join('');
    }
    return drBahan.map(b => `<option value="${b.id}" data-satuan="${b.satuan}">${b.nama} (${b.satuan})</option>`).join('');
}

function addDriverRestockItem() {
    dIdx++;
    const idx = dIdx;
    document.getElementById('driver-restock-items').insertAdjacentHTML('beforeend', `
        <div class="dr-item-row" style="border:2px solid var(--ink);padding:12px;margin-bottom:10px;background:#fff">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                <strong style="font-family:'IBM Plex Mono',monospace;font-size:.78rem;color:var(--ink);text-transform:uppercase">Item #${idx}</strong>
                <button type="button" onclick="this.closest('.dr-item-row').remove()" style="background:var(--red);border:1.5px solid var(--ink);padding:2px 8px;color:#fff;font-size:.72rem;font-weight:700">Hapus</button>
            </div>
            <div style="display:grid;grid-template-columns:130px 1fr;gap:8px;margin-bottom:8px">
                <select name="items[${idx}][item_type]" class="form-control dr-type" required>
                    <option value="bahan_baku">Bahan Baku</option>
                    <option value="menu">Produk Menu</option>
                </select>
                <select name="items[${idx}][item_id]" class="form-control dr-item-id" required>
                    <option value="">-- Pilih Item --</option>${drOptions('bahan_baku')}
                </select>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                <div>
                    <label style="font-size:.72rem;font-weight:600;color:var(--gray-500);display:block;margin-bottom:3px">Jumlah</label>
                    <input type="number" step="0.1" min="0.1" name="items[${idx}][qty]" class="form-control" value="1" required>
                </div>
                <div>
                    <label style="font-size:.72rem;font-weight:600;color:var(--gray-500);display:block;margin-bottom:3px">Satuan</label>
                    <input type="text" name="items[${idx}][satuan]" class="form-control dr-satuan" placeholder="otomatis">
                </div>
            </div>
        </div>
    `);
    const row = document.querySelector('#driver-restock-items .dr-item-row:last-child');
    const typeSel = row.querySelector('.dr-type');
    const itemSel = row.querySelector('.dr-item-id');
    const satInput = row.querySelector('.dr-satuan');
    typeSel.addEventListener('change', function () {
        itemSel.innerHTML = `<option value="">-- Pilih Item --</option>${drOptions(this.value)}`;
        satInput.value = '';
    });
    itemSel.addEventListener('change', function () {
        const sat = this.options[this.selectedIndex]?.dataset?.satuan || '';
        if (sat) satInput.value = sat;
    });
}
addDriverRestockItem();
</script>
@endpush
