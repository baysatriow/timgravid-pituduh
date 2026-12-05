import {
    BLOCK_STATUS_STYLES,
    LANDMARK_STYLES,
    createBaseLayers,
    createBlockDivIcon,
    createFullscreenController,
    createLandmarkDivIcon,
    createSearchableDropdown,
    escapeHtml,
    googleMapsDirectionsUrl,
} from './map-helpers';

document.addEventListener('DOMContentLoaded', function () {
    // --- 1. LOGIKA PETA DRONE INTERAKTIF & GIS LEAFLET ---
    const locationSelect = document.getElementById('location-select');
    const mapContainer = document.getElementById('map-container');
    const loadingOverlay = document.getElementById('map-loading');
    const mapDiv = document.getElementById('leaflet-map');
    const mapShell = document.getElementById('public-map-shell');
    const blockPickerTrigger = document.getElementById('public-block-picker-trigger');
    const statusFilter = document.getElementById('public-status-filter');
    const basemapButtons = document.querySelectorAll('[data-public-basemap]');
    const opacityWrap = document.getElementById('public-opacity-wrap');
    const opacitySlider = document.getElementById('public-drone-opacity');
    const opacityVal = document.getElementById('public-drone-opacity-val');
    const fitBtn = document.getElementById('public-btn-fit');
    const fullscreenBtn = document.getElementById('public-btn-fullscreen');
    const landmarksCard = document.getElementById('public-landmarks-card');
    const landmarksList = document.getElementById('public-landmarks-list');
    const unpinnedHint = document.getElementById('public-unpinned-hint');
    const waNumber = mapShell?.dataset.wa || '6281234567890';

    if (locationSelect && mapContainer && mapDiv && typeof window.L !== 'undefined') {
        const L = window.L;
        let defaultCenter = [-6.9225937, 107.6016502];
        const selectedOption = locationSelect.options[locationSelect.selectedIndex];
        if (selectedOption) {
            const lat = parseFloat(selectedOption.getAttribute('data-lat'));
            const lng = parseFloat(selectedOption.getAttribute('data-lng'));
            if (!isNaN(lat) && !isNaN(lng) && lat !== 0 && lng !== 0) {
                defaultCenter = [lat, lng];
            }
        }

        const map = L.map('leaflet-map', {
            center: defaultCenter,
            zoom: 20,
            maxZoom: 24,
            zoomSnap: 0.25,
            zoomDelta: 0.5,
        });

        const baseLayers = createBaseLayers(L);
        let currentBase = baseLayers.satellite.addTo(map);
        let droneOverlay = null;
        let fallbackMarker = null;
        let fallbackCircle = null;
        let currentBounds = null;
        let currentLocation = null;
        let currentBlocks = [];
        let currentLandmarks = [];
        let activeFilter = 'all';
        let searchTerm = '';

        const blockLayer = L.layerGroup().addTo(map);
        const landmarkLayer = L.layerGroup().addTo(map);
        const blockMarkers = new Map();

        const publicBlockDropdown = createSearchableDropdown({
            triggerEl: blockPickerTrigger,
            placeholder: 'Cari / pilih blok makam...',
            searchPlaceholder: 'Ketik kode blok atau zona...',
            emptyText: 'Tidak ada blok yang cocok.',
            minWidth: 300,
            tabs: [
                { id: 'all', label: 'Semua', predicate: () => true },
                { id: 'available', label: 'Tersedia', predicate: (item) => item.status === 'available' },
                { id: 'reserved', label: 'Dipesan', predicate: (item) => item.status === 'reserved' },
                { id: 'pinned', label: 'Ter-pin', predicate: (item) => item.isPinned },
            ],
            onSelect: (item) => {
                const blk = currentBlocks.find((b) => b.id === item.value);
                if (!blk) return;
                if (blk.latitude !== null && blk.longitude !== null) {
                    map.flyTo([blk.latitude, blk.longitude], 22.5, { duration: 0.45 });
                    setTimeout(() => blockMarkers.get(blk.id)?.openPopup(), 450);
                } else {
                    const tile = mapContainer.querySelector(`[data-public-block-id="${CSS.escape(blk.id)}"]`);
                    if (tile) {
                        tile.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        tile.focus();
                    }
                }
            },
        });

        function matchesStatus(block) {
            if (activeFilter === 'all') return true;
            if (activeFilter === 'occupied') return block.status !== 'available' && block.status !== 'reserved';
            return block.status === activeFilter;
        }

        function matchesSearch(block) {
            if (!searchTerm) return true;
            return block.id.toLowerCase().includes(searchTerm) || (block.zone || '').toLowerCase().includes(searchTerm);
        }

        function renderDroneLayer(loc) {
            if (droneOverlay) {
                map.removeLayer(droneOverlay);
                droneOverlay = null;
            }
            if (fallbackMarker) {
                map.removeLayer(fallbackMarker);
                fallbackMarker = null;
            }
            if (fallbackCircle) {
                map.removeLayer(fallbackCircle);
                fallbackCircle = null;
            }

            currentBounds = Array.isArray(loc?.map_bounds) ? loc.map_bounds : null;

            if (loc?.map_type === 'overlay' && loc?.map_image_url && currentBounds) {
                const defaultOpacity = typeof loc.map_default_opacity === 'number' ? loc.map_default_opacity : 0.95;
                const pct = Math.round(defaultOpacity * 100);
                if (opacitySlider) opacitySlider.value = String(pct);
                if (opacityVal) opacityVal.textContent = `${pct}%`;
                opacityWrap?.classList.remove('hidden');

                droneOverlay = L.imageOverlay(loc.map_image_url, currentBounds, {
                    opacity: defaultOpacity,
                    interactive: false,
                    zIndex: 200,
                }).addTo(map);

                map.fitBounds(currentBounds, { padding: [28, 28], maxZoom: 23 });
            } else if (loc?.latitude && loc?.longitude) {
                opacityWrap?.classList.add('hidden');
                const latLng = [loc.latitude, loc.longitude];
                map.flyTo(latLng, 17);
                fallbackMarker = L.marker(latLng)
                    .addTo(map)
                    .bindPopup(`<b>TPU ${escapeHtml(loc.name)}</b><br><a href="${googleMapsDirectionsUrl(loc.latitude, loc.longitude)}" target="_blank" rel="noopener">Buka di Google Maps</a>`);
                fallbackCircle = L.circle(latLng, {
                    color: '#3D614C',
                    fillColor: '#3D614C',
                    fillOpacity: 0.15,
                    radius: 80,
                }).addTo(map);
            }
        }

        function renderLandmarks(landmarks) {
            landmarkLayer.clearLayers();
            if (landmarksList) landmarksList.innerHTML = '';

            if (!Array.isArray(landmarks) || landmarks.length === 0) {
                landmarksCard?.classList.add('hidden');
                return;
            }

            landmarksCard?.classList.remove('hidden');

            landmarks.forEach((lm) => {
                const style = LANDMARK_STYLES[lm.type] || LANDMARK_STYLES.landmark;
                const marker = L.marker([lm.latitude, lm.longitude], {
                    icon: createLandmarkDivIcon(L, lm),
                    zIndexOffset: 600,
                }).addTo(landmarkLayer);

                marker.bindPopup(`
                    <div style="min-width:190px;font-family:Inter,sans-serif;">
                        <div style="font-size:11px;font-weight:700;color:${style.bg};text-transform:uppercase;">${escapeHtml(style.label)}</div>
                        <div style="font-size:13px;font-weight:800;color:#0f172a;margin-top:2px;">${escapeHtml(lm.name)}</div>
                        ${lm.description ? `<p style="font-size:12px;color:#475569;margin:6px 0 0;">${escapeHtml(lm.description)}</p>` : ''}
                        <div style="margin-top:10px;">
                            <a href="${googleMapsDirectionsUrl(lm.latitude, lm.longitude)}" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:4px;padding:5px 10px;border-radius:8px;background:#274636;color:#fff;font-size:11px;font-weight:700;text-decoration:none;">Buka Rute Google Maps</a>
                        </div>
                    </div>
                `);

                if (landmarksList) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full flex items-center justify-between gap-2 p-2.5 rounded-lg bg-slate-50 hover:bg-emerald-50/70 border border-slate-200/80 hover:border-emerald-200 text-left transition cursor-pointer';
                    btn.innerHTML = `
                        <span class="flex items-center gap-2.5 min-w-0">
                            <span class="w-6 h-6 rounded-md inline-flex items-center justify-center text-white shrink-0" style="background:${style.bg};">${style.svg}</span>
                            <span class="min-w-0">
                                <span class="block text-xs font-bold text-slate-800 truncate">${escapeHtml(lm.name)}</span>
                                <span class="block text-[10px] text-slate-500">${escapeHtml(style.label)}</span>
                            </span>
                        </span>
                        <span class="text-[11px] font-bold text-[#274636] shrink-0">Lihat</span>
                    `;
                    btn.addEventListener('click', () => {
                        mapDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        map.flyTo([lm.latitude, lm.longitude], 22.5, { duration: 0.5 });
                        setTimeout(() => marker.openPopup(), 450);
                    });
                    landmarksList.append(btn);
                }
            });
        }

        function renderBlockPins(blocks) {
            blockLayer.clearLayers();
            blockMarkers.clear();

            blocks.forEach((block) => {
                if (block.latitude === null || block.longitude === null) return;
                if (!matchesStatus(block) || !matchesSearch(block)) return;

                const style = BLOCK_STATUS_STYLES[block.status] || BLOCK_STATUS_STYLES.occupied_1;
                const marker = L.marker([block.latitude, block.longitude], {
                    icon: createBlockDivIcon(L, block),
                    zIndexOffset: 300,
                }).addTo(blockLayer);

                const statusText = block.status === 'available' ? 'Tersedia untuk pemesanan' : style.label;
                const waText = encodeURIComponent(
                    `Halo Pengurus TIMGRAVID, saya ingin menanyakan ketersediaan blok ${block.id} di TPU ${currentLocation?.name || ''}.`,
                );
                const waBtn =
                    block.status === 'available'
                        ? `<a href="https://wa.me/${encodeURIComponent(waNumber)}?text=${waText}" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;padding:5px 10px;border-radius:8px;background:#10b981;color:#fff;font-size:11px;font-weight:700;text-decoration:none;">Tanya via WA</a>`
                        : '';

                marker.bindPopup(`
                    <div style="min-width:205px;font-family:Inter,sans-serif;">
                        <div style="font-size:10px;font-weight:700;color:#64748b;text-transform:uppercase;">Blok Makam${block.zone ? ` · Zona ${escapeHtml(block.zone)}` : ''}</div>
                        <div style="font-size:16px;font-weight:800;color:#0f172a;margin-top:2px;">${escapeHtml(block.id)}</div>
                        <div style="margin-top:4px;font-size:12px;font-weight:700;color:${style.bg};">${escapeHtml(statusText)}</div>
                        <div style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap;">
                            <a href="${googleMapsDirectionsUrl(block.latitude, block.longitude)}" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;padding:5px 10px;border-radius:8px;background:#274636;color:#fff;font-size:11px;font-weight:700;text-decoration:none;">Rute Maps</a>
                            ${waBtn}
                        </div>
                    </div>
                `);

                marker.on('click', () => {
                    map.flyTo([block.latitude, block.longitude], 22.5, { duration: 0.4 });
                });

                blockMarkers.set(block.id, marker);
            });
        }

        function renderGrid(blocks) {
            mapContainer.innerHTML = '';
            const filtered = blocks.filter((b) => matchesStatus(b) && matchesSearch(b));

            if (filtered.length === 0) {
                mapContainer.innerHTML = '<p class="col-span-full text-center py-12 text-sm text-gray-400">Tidak ada blok yang cocok dengan filter.</p>';
                return;
            }

            filtered.forEach((block) => {
                const hasPin = block.latitude !== null && block.longitude !== null;
                const el = document.createElement('button');
                el.type = 'button';
                el.dataset.publicBlockId = block.id;
                el.className = `
                    min-h-[48px] w-full px-2.5 py-2 flex items-center justify-center
                    border-2 rounded-t-2xl rounded-b-lg
                    text-[11px] font-bold leading-tight tracking-tight transition-all duration-150
                    hover:-translate-y-0.5 hover:shadow-md relative bg-white
                    focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#274636]
                    ${hasPin ? 'cursor-pointer' : 'cursor-default'}
                `;

                if (block.status === 'available') {
                    el.classList.add('bg-[#ecfdf5]', 'border-[#34d399]', 'text-[#065f46]');
                    el.title = hasPin ? `${block.id}: Tersedia (klik untuk lihat di peta)` : `${block.id}: Tersedia`;
                } else if (block.status === 'reserved') {
                    el.classList.add('bg-[#fffbeb]', 'border-[#fbbf24]', 'text-[#b45309]');
                    el.title = hasPin ? `${block.id}: Dipesan (klik untuk lihat di peta)` : `${block.id}: Dipesan`;
                } else {
                    el.classList.add('bg-[#f1f5f9]', 'border-[#cbd5e1]', 'text-[#64748b]');
                    el.title = hasPin ? `${block.id}: Terisi (klik untuk lihat di peta)` : `${block.id}: Terisi`;
                }

                if (hasPin) {
                    const dot = document.createElement('span');
                    dot.className = 'absolute top-1.5 right-1.5 w-1.5 h-1.5 rounded-full bg-emerald-600';
                    el.append(dot);
                    el.addEventListener('click', () => {
                        mapDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        map.flyTo([block.latitude, block.longitude], 22.5, { duration: 0.45 });
                        setTimeout(() => blockMarkers.get(block.id)?.openPopup(), 450);
                    });
                }

                const labelSpan = document.createElement('span');
                labelSpan.className = 'w-full truncate text-center';
                labelSpan.textContent = block.id;
                el.append(labelSpan);
                mapContainer.appendChild(el);
            });
        }

        function refreshViews() {
            renderBlockPins(currentBlocks);
            renderGrid(currentBlocks);
        }

        function loadMapData(locationCode) {
            if (loadingOverlay) loadingOverlay.classList.remove('hidden');
            mapContainer.innerHTML = '';

            fetch(`/api/map-data?location=${encodeURIComponent(locationCode)}`)
                .then((response) => response.json())
                .then((payload) => {
                    currentLocation = payload.location;
                    currentBlocks = Array.isArray(payload.blocks) ? payload.blocks : [];
                    currentLandmarks = Array.isArray(payload.landmarks) ? payload.landmarks : [];

                    // Update stats
                    const total = currentBlocks.length;
                    const available = currentBlocks.filter((b) => b.status === 'available').length;
                    const occupied = total - available;

                    const statsContainer = document.getElementById('tpu-stats-container');
                    const statTotal = document.getElementById('stat-total');
                    const statAvailable = document.getElementById('stat-available');
                    const statOccupied = document.getElementById('stat-occupied');

                    if (statsContainer && statTotal && statAvailable && statOccupied) {
                        statTotal.innerText = total;
                        statAvailable.innerText = available;
                        statOccupied.innerText = occupied;
                        statsContainer.classList.remove('hidden');
                    }

                    const hasAnyPin = currentBlocks.some((b) => b.latitude !== null && b.longitude !== null);
                    unpinnedHint?.classList.toggle('hidden', hasAnyPin || currentBlocks.length === 0);

                    renderDroneLayer(currentLocation);
                    renderLandmarks(currentLandmarks);
                    publicBlockDropdown.setItems(
                        currentBlocks.map((b) => {
                            const isPinned = b.latitude !== null && b.longitude !== null;
                            const style = BLOCK_STATUS_STYLES[b.status] || BLOCK_STATUS_STYLES.occupied_1;
                            return {
                                value: b.id,
                                label: b.id,
                                subtitle: `${style.label}${b.zone ? ` · Zona ${b.zone}` : ''}`,
                                dotColor: style.bg,
                                badge: isPinned ? 'Ter-pin' : null,
                                badgeClass: 'bg-[#e3f1e8] text-[#274636]',
                                status: b.status,
                                isPinned,
                                searchText: `${b.id} ${b.zone || ''} ${style.label}`,
                            };
                        }),
                    );
                    publicBlockDropdown.setValue('');
                    refreshViews();
                    setTimeout(() => map.invalidateSize(), 180);
                })
                .catch((error) => {
                    console.error('Error:', error);
                    mapContainer.innerHTML = '<p class="col-span-full text-center py-10">Gagal memuat data peta.</p>';
                })
                .finally(() => {
                    if (loadingOverlay) loadingOverlay.classList.add('hidden');
                });
        }

        locationSelect.addEventListener('change', (e) => loadMapData(e.target.value));

        statusFilter?.addEventListener('change', (e) => {
            activeFilter = e.target.value;
            refreshViews();
        });

        basemapButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.dataset.publicBasemap;
                map.removeLayer(currentBase);
                currentBase = target === 'street' ? baseLayers.street : baseLayers.satellite;
                currentBase.addTo(map);
                basemapButtons.forEach((b) => b.classList.toggle('is-active', b === btn));
            });
        });

        opacitySlider?.addEventListener('input', (e) => {
            if (opacityVal) opacityVal.textContent = `${e.target.value}%`;
            if (droneOverlay) droneOverlay.setOpacity(Number(e.target.value) / 100);
        });

        fitBtn?.addEventListener('click', () => {
            if (currentBounds) {
                map.fitBounds(currentBounds, { padding: [28, 28], maxZoom: 23 });
            } else if (currentLocation?.latitude && currentLocation?.longitude) {
                map.setView([currentLocation.latitude, currentLocation.longitude], 18);
            }
        });

        createFullscreenController({
            shellEl: mapShell,
            mapEl: mapDiv,
            buttonEl: fullscreenBtn,
            map,
            normalHeightClass: 'h-[420px]',
            layout: 'public',
        });

        if (locationSelect.value) {
            loadMapData(locationSelect.value);
        }
    }

    // --- 2. SMOOTH SCROLL ---
    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const targetEl = document.querySelector(this.getAttribute('href'));
            if (targetEl) {
                targetEl.scrollIntoView({
                    behavior: 'smooth',
                });
            }
        });
    });
});
