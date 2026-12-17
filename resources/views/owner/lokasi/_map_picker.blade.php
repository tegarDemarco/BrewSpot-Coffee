@include('components.osm-helpers')
@push('styles')
<style>
#osmPickerMap {
    height: 360px;
    width: 100%;
    border-radius: 12px;
    border: 1.5px solid var(--gray-200);
    isolation: isolate;
    z-index: 1;
    background: #e2e8f0;
}
.osm-search-results {
    margin-top: 8px;
    border: 1px solid var(--gray-200);
    border-radius: 10px;
    background: #fff;
    max-height: 180px;
    overflow-y: auto;
    display: none;
}
.osm-search-results.open {
    display: block;
}
.osm-search-item {
    width: 100%;
    text-align: left;
    padding: 9px 12px;
    border: none;
    border-bottom: 1px solid var(--gray-100);
    background: #fff;
    font-size: .78rem;
    color: var(--gray-700);
    transition: background .12s;
}
.osm-search-item:last-child { border-bottom: none; }
.osm-search-item:hover { background: #eff6ff; color: var(--navy); }
.osm-sync-status {
    margin-top: 8px;
    font-size: .74rem;
    font-weight: 600;
    min-height: 18px;
    color: var(--gray-500);
}
.osm-sync-status.loading { color: var(--blue); }
.osm-sync-status.done { color: var(--success); }
.osm-sync-status.error { color: var(--danger); }
.form-control.osm-flash {
    border-color: var(--blue);
    box-shadow: 0 0 0 3px rgba(26, 86, 219, 0.14);
    transition: border-color .25s ease, box-shadow .25s ease;
}
</style>
@endpush

<div class="card bs-map-card" id="osmPickerCard">
    <div class="card-header" style="flex-wrap:wrap">
        <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="map" :size="16" /> Pilih Titik di OpenStreetMap (Wonosobo)</h3>
    </div>
    <div class="card-body">
        <div class="form-group" style="margin-bottom:12px">
            <label class="form-label">Cari Lokasi di Kabupaten Wonosobo (OSM)</label>
            <div style="display:flex;gap:8px">
                <input type="text" id="osmSearchInput" class="form-control" placeholder="cth: Alun-Alun Wonosobo, Munggang, Terminal Mendolo...">
                <button type="button" id="osmSearchBtn" class="btn btn-blue btn-sm"><x-icon name="search" :size="14" /> Cari</button>
            </div>
            <div id="osmSearchResults" class="osm-search-results"></div>
            <label style="display:flex;align-items:center;gap:7px;margin-top:9px;font-size:.76rem;font-weight:600;color:var(--gray-700);cursor:pointer">
                <input type="checkbox" id="osmAutoSyncToggle" checked style="accent-color:var(--blue)">
                Otomatis perbarui Nama Lokasi, Alamat &amp; Deskripsi saat memilih titik di peta
            </label>
            <div class="form-hint">Klik hasil pencarian, gunakan Lokasi Saya, klik pada peta, atau geser pin untuk memperbarui titik &amp; info lokasi.</div>
        </div>
        <div id="osmPickerMap" class="bs-map-canvas"></div>
        <div id="osmSyncStatus" class="osm-sync-status"></div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const wonosoboCenter = [-7.3614, 109.9017];
    const latInput = document.getElementById('inputLatitude');
    const lngInput = document.getElementById('inputLongitude');
    const alamatInput = document.getElementById('inputAlamat');
    const namaInput = document.getElementById('inputNamaLokasi');
    const deskripsiInput = document.getElementById('inputDeskripsi');
    const autoSyncToggle = document.getElementById('osmAutoSyncToggle');
    const syncStatus = document.getElementById('osmSyncStatus');
    const searchInput = document.getElementById('osmSearchInput');
    const searchBtn = document.getElementById('osmSearchBtn');
    const resultsBox = document.getElementById('osmSearchResults');

    const initLat = parseFloat(latInput?.value);
    const initLng = parseFloat(lngInput?.value);
    const hasInit = !Number.isNaN(initLat) && !Number.isNaN(initLng);
    const startCoords = hasInit ? [initLat, initLng] : wonosoboCenter;

    const map = L.map('osmPickerMap', {
        center: startCoords,
        zoom: hasInit ? 15 : 13,
    });

    let marker = null;
    let reverseController = null;

    function setStatus(text, type = '') {
        if (!syncStatus) return;
        syncStatus.textContent = text;
        syncStatus.className = 'osm-sync-status' + (type ? ` ${type}` : '');
    }

    window.BrewSpotOSM.attachControls({
        map,
        cardEl: document.getElementById('osmPickerCard'),
        onCenter: () => map.setView(wonosoboCenter, 13),
        onLocateSuccess: function (lat, lng) {
            setMarker(lat, lng, false, true, true);
        },
        onStatus: setStatus,
    });

    function flashField(el) {
        if (!el) return;
        el.classList.add('osm-flash');
        setTimeout(() => el.classList.remove('osm-flash'), 900);
    }

    function extractLocationInfo(osm) {
        const addr = osm?.address || {};
        const displayName = (osm?.display_name || '').trim();
        const fallbackFirst = displayName ? displayName.split(',')[0].trim() : '';

        const nama = (osm?.name || '').trim()
            || addr.amenity
            || addr.tourism
            || addr.shop
            || addr.building
            || addr.leisure
            || addr.hamlet
            || addr.village
            || addr.suburb
            || addr.road
            || fallbackFirst
            || 'Titik Mangkal Wonosobo';

        const areaParts = [
            addr.road,
            addr.hamlet || addr.neighbourhood,
            addr.village || addr.suburb || addr.town,
            addr.city_district || addr.municipality || addr.district,
            addr.county || addr.city,
            addr.state,
            addr.postcode,
        ].filter(Boolean);

        const uniqueAreaParts = areaParts.filter((part, idx, arr) => arr.indexOf(part) === idx);
        const alamat = displayName || uniqueAreaParts.join(', ') || `${nama}, Kab. Wonosobo, Jawa Tengah`;

        const wilayah = [
            addr.village || addr.suburb || addr.hamlet,
            addr.city_district || addr.municipality || addr.district,
            addr.county || 'Kab. Wonosobo',
        ].filter(Boolean).filter((v, i, a) => a.indexOf(v) === i).join(', ');

        const kategoriRaw = osm?.type && osm.type !== 'yes'
            ? String(osm.type).replace(/_/g, ' ')
            : '';

        let deskripsi = '';
        if (wilayah) {
            deskripsi = kategoriRaw
                ? `Area ${nama} (${kategoriRaw}) di wilayah ${wilayah}`
                : `Titik mangkal sekitar ${nama}, ${wilayah}`;
        } else {
            deskripsi = `Titik mangkal ${nama} di Kabupaten Wonosobo`;
        }

        return { nama, alamat, deskripsi };
    }

    function applyOsmLocationInfo(osm) {
        if (autoSyncToggle && !autoSyncToggle.checked) {
            return;
        }
        const info = extractLocationInfo(osm);
        if (namaInput && info.nama) {
            namaInput.value = info.nama;
            namaInput.dispatchEvent(new Event('input', { bubbles: true }));
            flashField(namaInput);
        }
        if (alamatInput && info.alamat) {
            alamatInput.value = info.alamat;
            alamatInput.dispatchEvent(new Event('input', { bubbles: true }));
            flashField(alamatInput);
        }
        if (deskripsiInput && info.deskripsi) {
            deskripsiInput.value = info.deskripsi;
            deskripsiInput.dispatchEvent(new Event('input', { bubbles: true }));
            flashField(deskripsiInput);
        }
    }

    async function reverseGeocodeAndFill(lat, lng) {
        if (autoSyncToggle && !autoSyncToggle.checked) {
            setStatus('Koordinat diperbarui (sinkronisasi teks otomatis nonaktif).');
            return;
        }

        if (reverseController) {
            reverseController.abort();
        }
        reverseController = new AbortController();

        setStatus('Mengambil informasi lokasi dari OpenStreetMap...', 'loading');

        try {
            const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&addressdetails=1&accept-language=id`;
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json' },
                signal: reverseController.signal,
            });
            if (!res.ok) throw new Error('Reverse geocode failed');
            const data = await res.json();
            if (data && (data.display_name || data.address)) {
                applyOsmLocationInfo(data);
                setStatus('Informasi titik mangkal otomatis disesuaikan dari OpenStreetMap.', 'done');
            } else {
                setStatus('Koordinat diperbarui, lengkapi detail alamat bila diperlukan.');
            }
        } catch (err) {
            if (err.name === 'AbortError') return;
            setStatus('Koordinat diperbarui. Gagal memuat alamat otomatis dari OSM.', 'error');
        }
    }

    function setMarker(lat, lng, shouldPan = false, syncInfo = false, flashCoords = true) {
        const fixedLat = Number(lat).toFixed(7);
        const fixedLng = Number(lng).toFixed(7);

        if (latInput) {
            latInput.value = fixedLat;
            latInput.dispatchEvent(new Event('input', { bubbles: true }));
            if (flashCoords) flashField(latInput);
        }
        if (lngInput) {
            lngInput.value = fixedLng;
            lngInput.dispatchEvent(new Event('input', { bubbles: true }));
            if (flashCoords) flashField(lngInput);
        }

        if (!marker) {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.on('dragend', function () {
                const pos = marker.getLatLng();
                setMarker(pos.lat, pos.lng, false, true, true);
            });
        } else {
            marker.setLatLng([lat, lng]);
        }

        if (shouldPan) {
            map.setView([lat, lng], 16);
        }

        if (syncInfo) {
            reverseGeocodeAndFill(lat, lng);
        }
    }

    if (hasInit) {
        setMarker(initLat, initLng, false, false, false);
    }

    map.on('click', function (e) {
        setMarker(e.latlng.lat, e.latlng.lng, false, true, true);
    });

    [latInput, lngInput].forEach(inp => {
        if (!inp) return;
        inp.addEventListener('change', function () {
            const la = parseFloat(latInput.value);
            const lo = parseFloat(lngInput.value);
            if (!Number.isNaN(la) && !Number.isNaN(lo)) {
                setMarker(la, lo, true, true);
            }
        });
    });

    const searchBtnOrigHtml = searchBtn.innerHTML;
    async function searchWonosobo() {
        const q = searchInput.value.trim();
        if (!q) return;

        searchBtn.disabled = true;
        searchBtn.textContent = 'Mencari...';
        resultsBox.innerHTML = '';
        resultsBox.classList.remove('open');

        try {
            const queryText = q.toLowerCase().includes('wonosobo') ? q : `${q}, Wonosobo, Jawa Tengah`;
            const url = `https://nominatim.openstreetmap.org/search?format=jsonv2&addressdetails=1&accept-language=id&limit=5&countrycodes=id&viewbox=109.70,-7.12,110.15,-7.65&q=${encodeURIComponent(queryText)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const items = await res.json();

            if (!Array.isArray(items) || items.length === 0) {
                resultsBox.innerHTML = '<div style="padding:10px 12px;font-size:.78rem;color:var(--gray-500)">Lokasi tidak ditemukan di area Wonosobo. Coba kata kunci lain atau klik langsung di peta.</div>';
                resultsBox.classList.add('open');
                return;
            }

            items.forEach(item => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'osm-search-item';
                btn.textContent = item.display_name;
                btn.addEventListener('click', function () {
                    const lat = parseFloat(item.lat);
                    const lon = parseFloat(item.lon);
                    setMarker(lat, lon, true, false, true);
                    applyOsmLocationInfo(item);
                    setStatus('Informasi titik mangkal otomatis disesuaikan dari hasil OpenStreetMap.', 'done');
                    resultsBox.classList.remove('open');
                });
                resultsBox.appendChild(btn);
            });
            resultsBox.classList.add('open');
        } catch (err) {
            resultsBox.innerHTML = '<div style="padding:10px 12px;font-size:.78rem;color:var(--danger)">Gagal mencari ke OpenStreetMap. Klik langsung peta untuk menentukan titik.</div>';
            resultsBox.classList.add('open');
        } finally {
            searchBtn.disabled = false;
            searchBtn.innerHTML = searchBtnOrigHtml;
        }
    }

    searchBtn.addEventListener('click', searchWonosobo);
    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            searchWonosobo();
        }
    });
})();
</script>
@endpush
