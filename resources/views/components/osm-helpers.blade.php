@once
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<style>
.bs-osm-glass-stack {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 7px;
    margin: 10px 10px 0 0 !important;
}
.bs-osm-zoom-pill {
    display: flex;
    flex-direction: column;
    width: 38px;
    border-radius: 0;
    overflow: hidden;
    background: #ffffff;
    border: 2px solid #0a0a0a;
    box-shadow: 3px 3px 0 #0a0a0a;
}
.bs-osm-zoom-pill button {
    width: 100%;
    height: 36px;
    border: none;
    background: transparent;
    color: #0a0a0a;
    display: grid;
    place-items: center;
    cursor: pointer;
    transition: background .12s ease, color .12s ease;
}
.bs-osm-zoom-pill button:first-child {
    border-bottom: 2px solid #0a0a0a;
}
.bs-osm-zoom-pill button:hover {
    background: #ffe600;
    color: #0a0a0a;
}
.bs-osm-glass-btn {
    width: 38px;
    height: 38px;
    border-radius: 0;
    background: #ffffff;
    border: 2px solid #0a0a0a;
    box-shadow: 3px 3px 0 #0a0a0a;
    color: #0a0a0a;
    display: grid;
    place-items: center;
    cursor: pointer;
    transition: transform .12s ease, background .12s ease, color .12s ease, box-shadow .12s ease;
    position: relative;
}
.bs-osm-glass-btn:hover {
    background: #ffe600;
    color: #0a0a0a;
    transform: translate(-1px, -1px);
    box-shadow: 4px 4px 0 #0a0a0a;
}
.bs-osm-glass-btn.active {
    background: #0a0a0a;
    color: #ffe600;
    border-color: #0a0a0a;
}
.bs-osm-glass-btn:disabled {
    opacity: .65;
    cursor: wait;
}
.bs-osm-glass-btn.is-locating svg {
    animation: bsSpinPulse 1.1s linear infinite;
}
@keyframes bsSpinPulse {
    0% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.15); opacity: .65; }
    100% { transform: scale(1); opacity: 1; }
}
.bs-map-card.is-fullscreen,
.bs-map-card:fullscreen {
    position: fixed !important;
    inset: 0 !important;
    width: 100vw !important;
    height: 100vh !important;
    max-width: none !important;
    max-height: none !important;
    margin: 0 !important;
    border-radius: 0 !important;
    z-index: 1200 !important;
    background: #fff;
    display: flex !important;
    flex-direction: column !important;
}
.bs-map-card.is-fullscreen .bs-map-canvas,
.bs-map-card:fullscreen .bs-map-canvas {
    flex: 1 1 auto !important;
    height: 100% !important;
    min-height: 0 !important;
    border-radius: 0 !important;
}
.bs-map-card.is-fullscreen .card-body,
.bs-map-card:fullscreen .card-body {
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    min-height: 0;
}
.bs-device-dot {
    width: 16px;
    height: 16px;
    border-radius: 0;
    background: #ff3b1d;
    border: 2.5px solid #0a0a0a;
    box-shadow: 0 0 0 4px rgba(255, 59, 29, 0.25);
    animation: bsGpsPulse 2s infinite ease-out;
}
@keyframes bsGpsPulse {
    0% { box-shadow: 0 0 0 0 rgba(255, 59, 29, 0.55); }
    70% { box-shadow: 0 0 0 12px rgba(255, 59, 29, 0); }
    100% { box-shadow: 0 0 0 0 rgba(255, 59, 29, 0); }
}
.bs-route-pin {
    width: 32px;
    height: 32px;
    border-radius: 0;
    transform: none;
    border: 2px solid #0a0a0a;
    box-shadow: 3px 3px 0 #0a0a0a;
    display: grid;
    place-items: center;
}
.bs-route-pin.pending { background: #0a0a0a; }
.bs-route-pin.active  { background: #ffe600; }
.bs-route-pin.done    { background: #bbf7d0; }
.bs-route-pin span {
    transform: none;
    color: #fff;
    font-family: 'IBM Plex Mono', monospace;
    font-size: 12px;
    font-weight: 700;
    line-height: 1;
}
.bs-route-pin.active span,
.bs-route-pin.done span {
    color: #0a0a0a;
}
.bs-osm-popup .leaflet-popup-content-wrapper {
    border-radius: 0;
    border: 2px solid #0a0a0a;
    box-shadow: 4px 4px 0 #0a0a0a;
    padding: 2px;
}
.bs-osm-popup .leaflet-popup-content {
    margin: 11px 13px;
    font-family: 'Space Grotesk', sans-serif;
    min-width: 210px;
}
</style>
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
window.BrewSpotOSM = (function () {
    const ICONS = {
        plus: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
        minus: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="5" y1="12" x2="19" y2="12"/></svg>',
        mapCenter: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>',
        locate: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2" fill="currentColor" stroke="none"/><line x1="12" y1="2" x2="12" y2="5"/><line x1="12" y1="19" x2="12" y2="22"/><line x1="2" y1="12" x2="5" y2="12"/><line x1="19" y1="12" x2="22" y2="12"/></svg>',
        layers: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 12 12 17 22 12"/><polyline points="2 17 12 22 22 17"/></svg>',
        expand: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>',
        compress: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 14 10 14 10 20"/><polyline points="20 10 14 10 14 4"/><line x1="14" y1="10" x2="21" y2="3"/><line x1="3" y1="21" x2="10" y2="14"/></svg>',
    };

    const WONOSOBO_BOUNDS = {
        latMin: -7.65,
        latMax: -7.10,
        lngMin: 109.65,
        lngMax: 110.20,
    };

    function isWithinWonosobo(lat, lng) {
        const la = Number(lat);
        const ln = Number(lng);
        return Number.isFinite(la) && Number.isFinite(ln)
            && la >= WONOSOBO_BOUNDS.latMin && la <= WONOSOBO_BOUNDS.latMax
            && ln >= WONOSOBO_BOUNDS.lngMin && ln <= WONOSOBO_BOUNDS.lngMax;
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function createLayers() {
        const street = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors',
        });

        const satImagery = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: 'Tiles &copy; Esri, Maxar, Earthstar Geographics',
        });

        const satLabels = L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            opacity: 0.9,
        });

        const satellite = L.layerGroup([satImagery, satLabels]);

        return { street, satellite };
    }

    function makeRoutePinIcon(orderNumber, status) {
        const variant = status === 'selesai' ? 'done' : (status === 'aktif' ? 'active' : 'pending');
        return L.divIcon({
            className: '',
            html: `<div class="bs-route-pin ${variant}"><span>${escapeHtml(orderNumber)}</span></div>`,
            iconSize: [32, 32],
            iconAnchor: [16, 32],
            popupAnchor: [0, -30],
        });
    }

    function attachControls(opts) {
        const {
            map,
            cardEl,
            onCenter,
            onLocateSuccess,
            onStatus,
        } = opts;

        // Replace Leaflet's default top-left zoom control with the floating frosted-glass stack
        if (map.zoomControl) {
            map.zoomControl.remove();
        }

        const layers = createLayers();
        layers.street.addTo(map);
        let activeMode = 'street';

        const stack = document.createElement('div');
        stack.className = 'bs-osm-glass-stack leaflet-control';

        // 1. Grouped Zoom Pill (+ / -)
        const zoomPill = document.createElement('div');
        zoomPill.className = 'bs-osm-zoom-pill';

        const btnZoomIn = document.createElement('button');
        btnZoomIn.type = 'button';
        btnZoomIn.title = 'Perbesar peta';
        btnZoomIn.setAttribute('aria-label', 'Perbesar peta');
        btnZoomIn.setAttribute('data-bs-action', 'zoom-in');
        btnZoomIn.innerHTML = ICONS.plus;

        const btnZoomOut = document.createElement('button');
        btnZoomOut.type = 'button';
        btnZoomOut.title = 'Perkecil peta';
        btnZoomOut.setAttribute('aria-label', 'Perkecil peta');
        btnZoomOut.setAttribute('data-bs-action', 'zoom-out');
        btnZoomOut.innerHTML = ICONS.minus;

        zoomPill.appendChild(btnZoomIn);
        zoomPill.appendChild(btnZoomOut);
        stack.appendChild(zoomPill);

        function makeGlassButton(action, title, iconHtml) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'bs-osm-glass-btn';
            btn.title = title;
            btn.setAttribute('aria-label', title);
            btn.setAttribute('data-bs-action', action);
            btn.innerHTML = iconHtml;
            return btn;
        }

        // 2. Center / Map Focus Button
        const btnCenter = makeGlassButton('center', 'Pusatkan peta Wonosobo / rute', ICONS.mapCenter);
        stack.appendChild(btnCenter);

        // 3. Current Device Location Button
        const btnLocate = makeGlassButton('locate', 'Lokasi perangkat saat ini', ICONS.locate);
        stack.appendChild(btnLocate);

        // 4. Satellite / Map Layer Toggle Button
        const btnSatellite = makeGlassButton('satellite', 'Beralih ke Tampilan Satelit', ICONS.layers);
        stack.appendChild(btnSatellite);

        // 5. Fullscreen Toggle Button
        const btnFullscreen = makeGlassButton('fullscreen', 'Buka peta layar penuh', ICONS.expand);
        stack.appendChild(btnFullscreen);

        // Prevent map clicks/scrolls while interacting with floating buttons
        L.DomEvent.disableClickPropagation(stack);
        L.DomEvent.disableScrollPropagation(stack);

        const FloatingControl = L.Control.extend({
            options: { position: 'topright' },
            onAdd: function () { return stack; },
        });
        new FloatingControl().addTo(map);

        btnZoomIn.addEventListener('click', () => map.zoomIn());
        btnZoomOut.addEventListener('click', () => map.zoomOut());

        btnCenter.addEventListener('click', function () {
            if (typeof onCenter === 'function') {
                onCenter();
            } else {
                map.setView([-7.3614, 109.9017], 13);
            }
            if (typeof onStatus === 'function') {
                onStatus('Peta dipusatkan kembali.', 'done');
            }
        });

        function setLayerMode(mode) {
            if (mode === activeMode) return;
            if (mode === 'satellite') {
                if (map.hasLayer(layers.street)) map.removeLayer(layers.street);
                layers.satellite.addTo(map);
            } else {
                if (map.hasLayer(layers.satellite)) map.removeLayer(layers.satellite);
                layers.street.addTo(map);
            }
            activeMode = mode;
            btnSatellite.classList.toggle('active', mode === 'satellite');
            btnSatellite.title = mode === 'satellite' ? 'Kembali ke Peta OpenStreetMap' : 'Beralih ke Tampilan Satelit';
            if (typeof onStatus === 'function') {
                onStatus(mode === 'satellite' ? 'Tampilan Satelit aktif.' : 'Tampilan Peta OpenStreetMap aktif.', 'done');
            }
        }

        btnSatellite.addEventListener('click', () => setLayerMode(activeMode === 'street' ? 'satellite' : 'street'));

        // Device GPS Location
        let userMarker = null;
        let userAccuracyCircle = null;

        btnLocate.addEventListener('click', function () {
            if (!navigator.geolocation) {
                const msg = 'Browser perangkat tidak mendukung pelacakan lokasi (Geolocation).';
                if (typeof onStatus === 'function') onStatus(msg, 'error');
                else alert(msg);
                return;
            }

            btnLocate.disabled = true;
            btnLocate.classList.add('is-locating');
            if (typeof onStatus === 'function') onStatus('Mendeteksi lokasi perangkat Anda...', 'loading');

            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    btnLocate.disabled = false;
                    btnLocate.classList.remove('is-locating');

                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    const accuracy = Math.round(pos.coords.accuracy || 0);

                    if (!isWithinWonosobo(lat, lng) || accuracy > 5000) {
                        const reason = !isWithinWonosobo(lat, lng)
                            ? `Lokasi IP perangkat (${lat.toFixed(2)}, ${lng.toFixed(2)}) terdeteksi di luar Kabupaten Wonosobo (±${accuracy} m).`
                            : `Akurasi GPS terlalu rendah (±${accuracy} m).`;
                        if (typeof onStatus === 'function') {
                            onStatus(`${reason} Gunakan titik rute atau klik langsung pada peta Wonosobo.`, 'error');
                        }
                        return;
                    }

                    btnLocate.classList.add('active');

                    if (userMarker) map.removeLayer(userMarker);
                    if (userAccuracyCircle) map.removeLayer(userAccuracyCircle);

                    const gpsIcon = L.divIcon({
                        className: '',
                        html: '<div class="bs-device-dot"></div>',
                        iconSize: [16, 16],
                        iconAnchor: [8, 8],
                    });

                    userAccuracyCircle = L.circle([lat, lng], {
                        radius: Math.max(accuracy, 15),
                        color: '#0a0a0a',
                        fillColor: '#ffe600',
                        fillOpacity: 0.18,
                        weight: 2,
                    }).addTo(map);

                    userMarker = L.marker([lat, lng], { icon: gpsIcon, zIndexOffset: 900 })
                        .addTo(map)
                        .bindPopup(
                            `<div style="font-family:'Space Grotesk',sans-serif;font-size:12px">` +
                            `<strong style="color:#0a0a0a;display:inline-flex;align-items:center;gap:5px"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#ff3b1d" stroke-width="2.2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg> Lokasi Perangkat Anda</strong><br>` +
                            `<span style="color:#52524c">Koordinat: <code>${lat.toFixed(6)}, ${lng.toFixed(6)}</code></span><br>` +
                            `<span style="color:#52524c;font-size:11px">Akurasi GPS: ±${accuracy} meter</span>` +
                            `</div>`
                        );

                    map.flyTo([lat, lng], 16, { duration: 0.8 });
                    setTimeout(() => userMarker.openPopup(), 350);

                    if (typeof onLocateSuccess === 'function') {
                        onLocateSuccess(lat, lng, accuracy);
                    }
                    if (typeof onStatus === 'function') {
                        onStatus(`Lokasi perangkat ditemukan (±${accuracy} m) ✓`, 'done');
                    }
                },
                function (err) {
                    btnLocate.disabled = false;
                    btnLocate.classList.remove('is-locating');

                    let msg = 'Gagal mengambil lokasi perangkat.';
                    if (err.code === 1) msg = 'Izin akses lokasi ditolak oleh perangkat/browser.';
                    else if (err.code === 2) msg = 'Sinyal lokasi perangkat tidak tersedia saat ini.';
                    else if (err.code === 3) msg = 'Waktu pencarian lokasi perangkat habis (timeout).';

                    if (typeof onStatus === 'function') onStatus(msg, 'error');
                    else alert(msg);
                },
                { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 }
            );
        });

        // Fullscreen Toggle (Native Fullscreen API + CSS Fallback)
        let isCssFullscreen = false;

        function updateFullscreenUi(active) {
            if (cardEl) cardEl.classList.toggle('is-fullscreen', active);
            btnFullscreen.classList.toggle('active', active);
            btnFullscreen.innerHTML = active ? ICONS.compress : ICONS.expand;
            btnFullscreen.title = active ? 'Keluar dari layar penuh' : 'Buka peta layar penuh';
            setTimeout(() => map.invalidateSize(), 140);
        }

        function isNativeFullscreenActive() {
            return Boolean(document.fullscreenElement || document.webkitFullscreenElement);
        }

        async function toggleFullscreen() {
            if (!cardEl) return;

            if (isNativeFullscreenActive() || isCssFullscreen) {
                if (isNativeFullscreenActive()) {
                    try {
                        if (document.exitFullscreen) await document.exitFullscreen();
                        else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
                    } catch (e) {}
                }
                isCssFullscreen = false;
                updateFullscreenUi(false);
                return;
            }

            const reqFs = cardEl.requestFullscreen || cardEl.webkitRequestFullscreen;
            if (reqFs) {
                try {
                    await reqFs.call(cardEl);
                    updateFullscreenUi(true);
                    return;
                } catch (e) {}
            }

            isCssFullscreen = true;
            updateFullscreenUi(true);
        }

        btnFullscreen.addEventListener('click', toggleFullscreen);

        document.addEventListener('fullscreenchange', function () {
            const active = isNativeFullscreenActive();
            if (!active) isCssFullscreen = false;
            updateFullscreenUi(active || isCssFullscreen);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && isCssFullscreen && !isNativeFullscreenActive()) {
                isCssFullscreen = false;
                updateFullscreenUi(false);
            }
        });

        return { setLayerMode, toggleFullscreen };
    }

    return { escapeHtml, createLayers, makeRoutePinIcon, attachControls, isWithinWonosobo, WONOSOBO_BOUNDS };
})();
</script>
@endpush
@endonce
