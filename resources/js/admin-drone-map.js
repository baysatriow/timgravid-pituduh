import {
    BLOCK_STATUS_STYLES,
    LANDMARK_STYLES,
    createBaseLayers,
    createBlockDivIcon,
    createFullscreenController,
    createLandmarkDivIcon,
    escapeHtml,
    googleMapsDirectionsUrl,
} from './map-helpers';

function initAdminDroneMap() {
    const root = document.getElementById('admin-drone-map-root');
    if (!root || typeof window.L === 'undefined') return;

    const L = window.L;
    const config = JSON.parse(root.dataset.config || '{}');
    const csrf = root.dataset.csrf || '';
    const locationData = config.location;
    if (!locationData || !locationData.latitude || !locationData.longitude) return;

    let blocks = Array.isArray(config.blocks) ? config.blocks : [];
    let landmarks = Array.isArray(config.landmarks) ? config.landmarks : [];
    let activeMode = 'view'; // 'view' | 'pin-block' | 'add-landmark' | 'calibrate'
    let activeFilter = 'all';
    let searchTerm = '';

    const mapEl = document.getElementById('leaflet-map');
    const mapWrapper = document.getElementById('admin-map-shell');
    const modeButtons = root.querySelectorAll('[data-map-mode]');
    const pinPanel = document.getElementById('pin-block-panel');
    const pinSelect = document.getElementById('pin-block-select');
    const pinSearchInput = document.getElementById('pin-block-search');
    const pinCombobox = document.getElementById('pin-combobox');
    const pinComboboxToggle = document.getElementById('pin-combobox-toggle');
    const pinComboboxList = document.getElementById('pin-combobox-list');
    const pinOnlyUnpinned = document.getElementById('pin-only-unpinned');
    const pinFocusSelectedBtn = document.getElementById('btn-pin-focus-selected');
    const pinClearSelectedBtn = document.getElementById('btn-pin-clear-selected');
    const pinZoneInput = document.getElementById('pin-block-zone');
    const landmarkPanel = document.getElementById('add-landmark-panel');
    const calibratePanel = document.getElementById('calibrate-panel');
    const saveBoundsBtn = document.getElementById('btn-save-calibration');
    const cancelCalibrateBtn = document.getElementById('btn-cancel-calibration');
    const basemapButtons = root.querySelectorAll('[data-admin-basemap]');
    const opacitySlider = document.getElementById('admin-drone-opacity');
    const opacityValue = document.getElementById('admin-drone-opacity-val');
    const fitBtn = document.getElementById('btn-fit-drone');
    const fullscreenBtn = document.getElementById('btn-toggle-fullscreen');
    const statusFilterEl = document.getElementById('admin-map-status-filter');
    const searchInputEl = document.getElementById('admin-map-block-search');
    const searchClearBtn = document.getElementById('admin-map-block-search-clear');
    const plottedCountEl = document.getElementById('admin-plotted-count');
    const landmarkListEl = document.getElementById('admin-landmark-list');

    const maxZoom = Math.max(24, locationData.map_max_zoom || 24);
    const focusZoom = 22.5;
    window.__timgravidAdminMapMode = activeMode;

    const map = L.map(mapEl, {
        center: [locationData.latitude, locationData.longitude],
        zoom: 20,
        maxZoom,
        zoomSnap: 0.25,
        zoomDelta: 0.5,
        zoomControl: true,
    });

    const baseLayers = createBaseLayers(L);
    let currentBase = baseLayers.satellite.addTo(map);

    let droneOverlay = null;
    let currentBounds = Array.isArray(locationData.map_bounds) ? locationData.map_bounds : null;
    let currentOpacity = typeof locationData.map_default_opacity === 'number' ? locationData.map_default_opacity : 0.95;

    if (locationData.map_type === 'overlay' && locationData.map_image_url && currentBounds) {
        droneOverlay = L.imageOverlay(locationData.map_image_url, currentBounds, {
            opacity: currentOpacity,
            interactive: false,
            zIndex: 200,
        }).addTo(map);
        map.fitBounds(currentBounds, { padding: [28, 28], maxZoom });
    } else {
        map.setView([locationData.latitude, locationData.longitude], 18);
    }

    const blockLayer = L.layerGroup().addTo(map);
    const landmarkLayer = L.layerGroup().addTo(map);
    const calibrationLayer = L.layerGroup().addTo(map);
    const blockMarkers = new Map();

    // Live registry so Alpine Grid & Detail Modal always read latest coordinates without page reload
    const blockRegistry = new Map();
    blocks.forEach((b) => blockRegistry.set(b.id, b));
    window.__timgravidAdminBlocks = blockRegistry;

    function syncGridTilePinIndicator(block) {
        const tile = document.querySelector(`[data-grid-block-id="${CSS.escape(block.id)}"]`);
        if (!tile) return;
        let dot = tile.querySelector('[data-grid-pin-dot]');
        const hasPin = block.latitude !== null && block.longitude !== null;
        if (hasPin && !dot) {
            dot = document.createElement('span');
            dot.dataset.gridPinDot = '';
            dot.className = 'absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-emerald-600 ring-2 ring-white';
            dot.title = 'Sudah memiliki pin di peta';
            tile.append(dot);
        } else if (!hasPin && dot) {
            dot.remove();
        }
    }

    async function apiJson(url, method, payload = null) {
        const res = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                ...(payload ? { 'Content-Type': 'application/json' } : {}),
            },
            ...(payload ? { body: JSON.stringify(payload) } : {}),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            throw new Error(data.message || `Gagal memproses permintaan (${res.status})`);
        }
        return data;
    }

    function toast(title, icon = 'success') {
        if (window.Swal) {
            window.Swal.fire({
                toast: true,
                position: 'top-end',
                icon,
                title,
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true,
            });
        }
    }

    function updatePlottedCount() {
        if (!plottedCountEl) return;
        const count = blocks.filter((b) => b.latitude !== null && b.longitude !== null).length;
        plottedCountEl.textContent = `${count} / ${blocks.length} blok ter-pin`;
    }

    let selectedPinBlockId = '';

    function syncPinQuickActions() {
        const blk = blocks.find((b) => b.id === selectedPinBlockId);
        const hasPin = Boolean(blk && blk.latitude !== null && blk.longitude !== null);
        pinFocusSelectedBtn?.classList.toggle('hidden', !hasPin);
        pinClearSelectedBtn?.classList.toggle('hidden', !hasPin);
    }

    function selectPinBlock(blockId, { flyToPin = false } = {}) {
        const blk = blocks.find((b) => b.id === blockId);
        if (!blk) return;
        selectedPinBlockId = blk.id;
        if (pinSelect) pinSelect.value = blk.id;
        if (pinSearchInput) {
            const statusLabel = BLOCK_STATUS_STYLES[blk.status]?.label || blk.status;
            const pinTag = blk.latitude !== null && blk.longitude !== null ? ' [Ter-pin]' : '';
            pinSearchInput.value = `${blk.id} (${statusLabel})${pinTag}`;
        }
        if (pinZoneInput) pinZoneInput.value = blk.zone || '';
        pinComboboxList?.classList.add('hidden');
        syncPinQuickActions();
        renderBlocks();

        if (flyToPin && blk.latitude !== null && blk.longitude !== null) {
            map.flyTo([blk.latitude, blk.longitude], focusZoom, { duration: 0.45 });
            blockMarkers.get(blk.id)?.openTooltip();
        }
    }

    function renderComboboxOptions(query = '') {
        if (!pinComboboxList) return;
        const q = query.trim().toLowerCase();
        const onlyUnpinned = Boolean(pinOnlyUnpinned?.checked);

        const filtered = blocks.filter((b) => {
            const isPinned = b.latitude !== null && b.longitude !== null;
            if (onlyUnpinned && isPinned) return false;
            if (!q) return true;
            return b.id.toLowerCase().includes(q) || (b.zone || '').toLowerCase().includes(q);
        });

        pinComboboxList.innerHTML = '';

        if (filtered.length === 0) {
            pinComboboxList.innerHTML = '<div class="px-3 py-2 text-slate-400 italic">Tidak ada blok yang cocok.</div>';
            return;
        }

        const shown = filtered.slice(0, 60);
        shown.forEach((b) => {
            const isPinned = b.latitude !== null && b.longitude !== null;
            const statusLabel = BLOCK_STATUS_STYLES[b.status]?.label || b.status;
            const item = document.createElement('button');
            item.type = 'button';
            item.className = `w-full px-3 py-1.5 text-left flex items-center justify-between gap-2 hover:bg-emerald-50 transition cursor-pointer ${b.id === selectedPinBlockId ? 'bg-emerald-50 font-bold text-[#274636]' : 'text-slate-700'}`;
            item.innerHTML = `
                <span class="truncate"><strong>${escapeHtml(b.id)}</strong> <span class="text-slate-400">(${escapeHtml(statusLabel)})</span></span>
                <span class="shrink-0 text-[10px] font-bold px-1.5 py-0.5 rounded ${isPinned ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500'}">${isPinned ? 'Ter-pin' : 'Belum'}</span>
            `;
            item.addEventListener('click', () => selectPinBlock(b.id, { flyToPin: true }));
            pinComboboxList.append(item);
        });

        if (filtered.length > shown.length) {
            const more = document.createElement('div');
            more.className = 'px-3 py-1.5 text-[10px] text-slate-400 border-t border-slate-100';
            more.textContent = `Menampilkan ${shown.length} dari ${filtered.length} blok. Ketik kode lebih spesifik.`;
            pinComboboxList.append(more);
        }
    }

    function populateBlockSelect(preserveId = null) {
        const targetId = preserveId ?? selectedPinBlockId;
        if (targetId && blocks.some((b) => b.id === targetId)) {
            selectPinBlock(targetId, { flyToPin: false });
        } else {
            const firstUnpinned = blocks.find((b) => b.latitude === null || b.longitude === null);
            if (firstUnpinned) {
                selectPinBlock(firstUnpinned.id, { flyToPin: false });
            } else if (blocks.length > 0) {
                selectPinBlock(blocks[0].id, { flyToPin: false });
            }
        }
    }

    pinSearchInput?.addEventListener('focus', () => {
        pinSearchInput.select();
        renderComboboxOptions('');
        pinComboboxList?.classList.remove('hidden');
    });

    pinSearchInput?.addEventListener('input', (e) => {
        renderComboboxOptions(e.target.value);
        pinComboboxList?.classList.remove('hidden');
    });

    pinSearchInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            const firstBtn = pinComboboxList?.querySelector('button');
            if (firstBtn) firstBtn.click();
        } else if (e.key === 'Escape') {
            pinComboboxList?.classList.add('hidden');
        }
    });

    pinComboboxToggle?.addEventListener('click', () => {
        if (!pinComboboxList) return;
        const willOpen = pinComboboxList.classList.contains('hidden');
        if (willOpen) {
            renderComboboxOptions('');
            pinComboboxList.classList.remove('hidden');
            pinSearchInput?.focus();
        } else {
            pinComboboxList.classList.add('hidden');
        }
    });

    pinOnlyUnpinned?.addEventListener('change', () => {
        renderComboboxOptions(pinSearchInput?.value === '' ? '' : '');
    });

    document.addEventListener('click', (e) => {
        if (pinCombobox && !pinCombobox.contains(e.target)) {
            pinComboboxList?.classList.add('hidden');
        }
    });

    pinFocusSelectedBtn?.addEventListener('click', () => {
        const blk = blocks.find((b) => b.id === selectedPinBlockId);
        if (blk && blk.latitude !== null && blk.longitude !== null) {
            map.flyTo([blk.latitude, blk.longitude], focusZoom, { duration: 0.45 });
            blockMarkers.get(blk.id)?.openTooltip();
        }
    });

    pinClearSelectedBtn?.addEventListener('click', () => {
        if (!selectedPinBlockId) return;
        window.dispatchEvent(new CustomEvent('clear-admin-block-pin', { detail: { id: selectedPinBlockId } }));
    });

    window.addEventListener('select-admin-pin-block', (e) => {
        const id = e.detail?.id;
        if (!id) return;
        selectPinBlock(id, { flyToPin: true });
        mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        toast(`Blok ${id} dipilih. Klik di atas foto drone untuk menaruh pin.`, 'info');
    });

    function renderBlocks() {
        blockLayer.clearLayers();
        blockMarkers.clear();

        blocks.forEach((block) => {
            if (block.latitude === null || block.longitude === null) return;
            if (activeFilter !== 'all' && block.status !== activeFilter) return;
            if (searchTerm && !block.id.toLowerCase().includes(searchTerm) && !(block.zone || '').toLowerCase().includes(searchTerm)) {
                return;
            }

            const isSelectedForPin = activeMode === 'pin-block' && block.id === selectedPinBlockId;
            const marker = L.marker([block.latitude, block.longitude], {
                icon: createBlockDivIcon(L, block, { selected: isSelectedForPin }),
                draggable: activeMode === 'pin-block',
                zIndexOffset: isSelectedForPin ? 700 : 300,
            });

            marker.on('click', () => {
                if (activeMode === 'pin-block') {
                    selectPinBlock(block.id, { flyToPin: true });
                    toast(`Blok ${block.id} dipilih. Geser pin atau klik lokasi baru.`, 'info');
                    return;
                }
                if (activeMode === 'view') {
                    map.flyTo([block.latitude, block.longitude], focusZoom, { duration: 0.4 });
                    window.dispatchEvent(new CustomEvent('open-admin-block-detail', { detail: block }));
                }
            });

            marker.on('dragend', async (e) => {
                const pos = e.target.getLatLng();
                try {
                    const url = config.blockCoordUrlTemplate.replace('__BLOCK__', encodeURIComponent(block.id));
                    const res = await apiJson(url, 'PATCH', {
                        latitude: Number(pos.lat.toFixed(7)),
                        longitude: Number(pos.lng.toFixed(7)),
                        zone: block.zone || null,
                    });
                    block.latitude = res.block.latitude;
                    block.longitude = res.block.longitude;
                    toast(`Posisi blok ${block.id} diperbarui`);
                } catch (err) {
                    marker.setLatLng([block.latitude, block.longitude]);
                    toast(err.message, 'error');
                }
            });

            marker.bindTooltip(
                `<strong>${escapeHtml(block.id)}</strong> · ${escapeHtml(BLOCK_STATUS_STYLES[block.status]?.label || block.status)}${block.zone ? ` (${escapeHtml(block.zone)})` : ''}`,
                { direction: 'top', offset: [0, -10] },
            );

            marker.addTo(blockLayer);
            blockMarkers.set(block.id, marker);
        });

        updatePlottedCount();
    }

    function renderLandmarkList() {
        if (!landmarkListEl) return;
        landmarkListEl.innerHTML = '';

        if (landmarks.length === 0) {
            landmarkListEl.innerHTML = '<p class="text-xs text-slate-400 italic">Belum ada penanda. Gunakan mode <strong>Penanda</strong> untuk menandai Pintu Masuk, Parkir, atau Mushola.</p>';
            return;
        }

        landmarks.forEach((lm) => {
            const style = LANDMARK_STYLES[lm.type] || LANDMARK_STYLES.landmark;
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200/80 hover:bg-slate-100/80 transition';

            const infoBtn = document.createElement('button');
            infoBtn.type = 'button';
            infoBtn.className = 'flex-1 min-w-0 flex items-center gap-2 text-left cursor-pointer';
            infoBtn.innerHTML = `<span class="w-6 h-6 rounded-md inline-flex items-center justify-center text-white shrink-0" style="background:${style.bg};">${style.svg}</span><span class="min-w-0"><span class="block text-xs font-bold text-slate-800 truncate">${escapeHtml(lm.name)}</span><span class="block text-[10px] text-slate-500">${escapeHtml(style.label)}</span></span>`;
            infoBtn.addEventListener('click', () => {
                map.flyTo([lm.latitude, lm.longitude], Math.min(maxZoom, 21), { duration: 0.5 });
            });

            const editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.title = 'Edit penanda';
            editBtn.className = 'p-1.5 rounded-lg text-slate-400 hover:text-[#274636] hover:bg-emerald-50 transition shrink-0 cursor-pointer';
            editBtn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>';
            editBtn.addEventListener('click', () => editLandmark(lm));

            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.title = 'Hapus penanda';
            delBtn.className = 'p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition shrink-0 cursor-pointer';
            delBtn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>';
            delBtn.addEventListener('click', () => deleteLandmark(lm));

            const btnWrap = document.createElement('div');
            btnWrap.className = 'flex items-center gap-0.5 shrink-0';
            btnWrap.append(editBtn, delBtn);

            row.append(infoBtn, btnWrap);
            landmarkListEl.append(row);
        });
    }

    async function editLandmark(lm) {
        if (!window.Swal) return;
        const typeOptions = Object.entries(LANDMARK_STYLES)
            .map(([key, val]) => `<option value="${key}" ${lm.type === key ? 'selected' : ''}>${val.label}</option>`)
            .join('');

        const result = await window.Swal.fire({
            title: 'Ubah Penanda Lokasi',
            html: `
                <div class="text-left space-y-3 mt-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Jenis Penanda</label>
                        <select id="swal-lm-type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">${typeOptions}</select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Nama Penanda</label>
                        <input id="swal-lm-name" type="text" maxlength="120" value="${escapeHtml(lm.name)}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Keterangan (opsional)</label>
                        <textarea id="swal-lm-desc" rows="2" maxlength="500" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">${escapeHtml(lm.description || '')}</textarea>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Simpan Perubahan',
            cancelButtonText: 'Batal',
            preConfirm: () => {
                const name = document.getElementById('swal-lm-name')?.value?.trim();
                const type = document.getElementById('swal-lm-type')?.value;
                const description = document.getElementById('swal-lm-desc')?.value?.trim() || null;
                if (!name) {
                    window.Swal.showValidationMessage('Nama penanda wajib diisi.');
                    return false;
                }
                return { name, type, description };
            },
        });

        if (!result.isConfirmed || !result.value) return;

        try {
            const url = config.landmarkUpdateUrlTemplate.replace('__LANDMARK__', encodeURIComponent(lm.id));
            const res = await apiJson(url, 'PUT', result.value);
            lm.name = res.landmark.name;
            lm.type = res.landmark.type;
            lm.description = res.landmark.description;
            renderLandmarks();
            toast(`Penanda "${lm.name}" diperbarui`);
        } catch (err) {
            toast(err.message, 'error');
        }
    }

    async function deleteLandmark(lm) {
        let confirmed = true;
        if (window.Swal) {
            const r = await window.Swal.fire({
                title: 'Hapus Penanda?',
                text: `Penanda "${lm.name}" akan dihapus dari peta.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#b91c1c',
            });
            confirmed = r.isConfirmed;
        }
        if (!confirmed) return;

        try {
            const url = config.landmarkDeleteUrlTemplate.replace('__LANDMARK__', encodeURIComponent(lm.id));
            await apiJson(url, 'DELETE');
            landmarks = landmarks.filter((item) => item.id !== lm.id);
            renderLandmarks();
            toast(`Penanda "${lm.name}" dihapus`);
        } catch (err) {
            toast(err.message, 'error');
        }
    }

    function renderLandmarks() {
        landmarkLayer.clearLayers();

        landmarks.forEach((lm) => {
            const style = LANDMARK_STYLES[lm.type] || LANDMARK_STYLES.landmark;
            const marker = L.marker([lm.latitude, lm.longitude], {
                icon: createLandmarkDivIcon(L, lm),
                draggable: activeMode === 'add-landmark',
                zIndexOffset: 600,
            });

            const popupHtml = `
                <div style="min-width:190px;font-family:Inter,sans-serif;">
                    <div style="font-size:11px;font-weight:700;color:${style.bg};text-transform:uppercase;letter-spacing:0.04em;">${escapeHtml(style.label)}</div>
                    <div style="font-size:13px;font-weight:800;color:#0f172a;margin-top:2px;">${escapeHtml(lm.name)}</div>
                    ${lm.description ? `<p style="font-size:12px;color:#475569;margin:6px 0 0;">${escapeHtml(lm.description)}</p>` : ''}
                    <div style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap;">
                        <a href="${googleMapsDirectionsUrl(lm.latitude, lm.longitude)}" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:4px;padding:4px 9px;border-radius:8px;background:#274636;color:#fff;font-size:11px;font-weight:700;text-decoration:none;">Rute Google Maps</a>
                    </div>
                </div>
            `;
            marker.bindPopup(popupHtml);

            marker.on('dragend', async (e) => {
                const pos = e.target.getLatLng();
                try {
                    const url = config.landmarkUpdateUrlTemplate.replace('__LANDMARK__', encodeURIComponent(lm.id));
                    const res = await apiJson(url, 'PUT', {
                        latitude: Number(pos.lat.toFixed(7)),
                        longitude: Number(pos.lng.toFixed(7)),
                    });
                    lm.latitude = res.landmark.latitude;
                    lm.longitude = res.landmark.longitude;
                    toast(`Posisi "${lm.name}" diperbarui`);
                } catch (err) {
                    marker.setLatLng([lm.latitude, lm.longitude]);
                    toast(err.message, 'error');
                }
            });

            marker.addTo(landmarkLayer);
        });

        renderLandmarkList();
    }

    // Calibration handles (SW and NE corners)
    let swHandle = null;
    let neHandle = null;
    let savedBoundsSnapshot = null;

    function startCalibration() {
        calibrationLayer.clearLayers();
        if (!droneOverlay || !currentBounds) {
            toast('Lokasi ini belum memiliki overlay foto drone.', 'info');
            setMode('view');
            return;
        }
        savedBoundsSnapshot = [
            [...currentBounds[0]],
            [...currentBounds[1]],
        ];

        const makeCornerIcon = (label) =>
            L.divIcon({
                className: 'timgravid-cal-handle',
                html: `<div style="padding:3px 7px;border-radius:9999px;background:#dc2626;color:#fff;border:2px solid #fff;font-size:10px;font-weight:800;box-shadow:0 3px 10px rgba(0,0,0,0.4);cursor:grab;white-space:nowrap;">${label}</div>`,
                iconSize: null,
                iconAnchor: [28, 12],
            });

        swHandle = L.marker(currentBounds[0], { draggable: true, icon: makeCornerIcon('↙ SW'), zIndexOffset: 900 }).addTo(calibrationLayer);
        neHandle = L.marker(currentBounds[1], { draggable: true, icon: makeCornerIcon('↗ NE'), zIndexOffset: 900 }).addTo(calibrationLayer);

        const syncBounds = () => {
            const sw = swHandle.getLatLng();
            const ne = neHandle.getLatLng();
            if (ne.lat > sw.lat && ne.lng > sw.lng) {
                currentBounds = [
                    [Number(sw.lat.toFixed(7)), Number(sw.lng.toFixed(7))],
                    [Number(ne.lat.toFixed(7)), Number(ne.lng.toFixed(7))],
                ];
                droneOverlay.setBounds(currentBounds);
            }
        };

        swHandle.on('drag', syncBounds);
        neHandle.on('drag', syncBounds);
    }

    function stopCalibration(revert = false) {
        calibrationLayer.clearLayers();
        if (revert && savedBoundsSnapshot && droneOverlay) {
            currentBounds = savedBoundsSnapshot;
            droneOverlay.setBounds(currentBounds);
        }
        swHandle = null;
        neHandle = null;
    }

    const ACTIVE_MODE_CLASSES = ['bg-[#274636]', 'hover:bg-[#1e382b]', 'text-white', 'border-transparent', 'shadow-sm'];
    const INACTIVE_MODE_CLASSES = ['bg-white', 'hover:bg-slate-100', 'text-slate-700', 'hover:text-slate-900', 'border-slate-200'];

    function setMode(mode) {
        if (activeMode === 'calibrate' && mode !== 'calibrate') {
            stopCalibration(true);
        }

        activeMode = mode;
        window.__timgravidAdminMapMode = mode;
        modeButtons.forEach((btn) => {
            const isActive = btn.dataset.mapMode === mode;
            btn.classList.remove(...ACTIVE_MODE_CLASSES, ...INACTIVE_MODE_CLASSES);
            btn.classList.add(...(isActive ? ACTIVE_MODE_CLASSES : INACTIVE_MODE_CLASSES));
        });

        pinPanel?.classList.toggle('hidden', mode !== 'pin-block');
        landmarkPanel?.classList.toggle('hidden', mode !== 'add-landmark');
        calibratePanel?.classList.toggle('hidden', mode !== 'calibrate');

        mapEl.style.cursor = mode === 'pin-block' || mode === 'add-landmark' ? 'crosshair' : '';

        if (mode === 'calibrate') {
            startCalibration();
        }
        renderBlocks();
        renderLandmarks();
    }

    modeButtons.forEach((btn) => {
        btn.addEventListener('click', () => setMode(btn.dataset.mapMode));
    });

    // Map click handler for pinning blocks or adding landmarks
    map.on('click', async (e) => {
        const lat = Number(e.latlng.lat.toFixed(7));
        const lng = Number(e.latlng.lng.toFixed(7));

        if (activeMode === 'pin-block') {
            const blockId = pinSelect?.value;
            if (!blockId) {
                toast('Pilih blok terlebih dahulu.', 'warning');
                return;
            }
            const zone = pinZoneInput?.value?.trim() || null;
            try {
                const url = config.blockCoordUrlTemplate.replace('__BLOCK__', encodeURIComponent(blockId));
                const res = await apiJson(url, 'PATCH', { latitude: lat, longitude: lng, zone });
                const target = blocks.find((b) => b.id === blockId);
                if (target) {
                    target.latitude = res.block.latitude;
                    target.longitude = res.block.longitude;
                    target.zone = res.block.zone;
                    syncGridTilePinIndicator(target);
                }
                renderBlocks();
                // Auto-advance to next unpinned block
                const nextUnpinned = blocks.find((b) => b.latitude === null || b.longitude === null);
                populateBlockSelect(nextUnpinned ? nextUnpinned.id : blockId);
                toast(`Blok ${blockId} berhasil di-pin!`);
            } catch (err) {
                toast(err.message, 'error');
            }
            return;
        }

        if (activeMode === 'add-landmark') {
            if (!window.Swal) return;
            const typeOptions = Object.entries(LANDMARK_STYLES)
                .map(([key, val]) => `<option value="${key}">${val.label}</option>`)
                .join('');

            const result = await window.Swal.fire({
                title: 'Tambah Penanda Lokasi',
                html: `
                    <div class="text-left space-y-3 mt-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Jenis Penanda</label>
                            <select id="swal-lm-type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">${typeOptions}</select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Nama Penanda</label>
                            <input id="swal-lm-name" type="text" maxlength="120" placeholder="Contoh: Pintu Masuk Utama Jl. Karang Anyar" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Keterangan (opsional)</label>
                            <textarea id="swal-lm-desc" rows="2" maxlength="500" placeholder="Contoh: Akses masuk mobil dan motor" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Simpan Penanda',
                cancelButtonText: 'Batal',
                preConfirm: () => {
                    const name = document.getElementById('swal-lm-name')?.value?.trim();
                    const type = document.getElementById('swal-lm-type')?.value;
                    const description = document.getElementById('swal-lm-desc')?.value?.trim() || null;
                    if (!name) {
                        window.Swal.showValidationMessage('Nama penanda wajib diisi.');
                        return false;
                    }
                    return { name, type, description };
                },
            });

            if (!result.isConfirmed || !result.value) return;

            try {
                const res = await apiJson(config.landmarkStoreUrl, 'POST', {
                    ...result.value,
                    latitude: lat,
                    longitude: lng,
                });
                landmarks.push(res.landmark);
                renderLandmarks();
                toast(`Penanda "${res.landmark.name}" ditambahkan!`);
            } catch (err) {
                toast(err.message, 'error');
            }
        }
    });

    // Save / cancel calibration
    saveBoundsBtn?.addEventListener('click', async () => {
        if (!currentBounds) return;
        try {
            await apiJson(config.mapBoundsUrl, 'PUT', {
                south: currentBounds[0][0],
                west: currentBounds[0][1],
                north: currentBounds[1][0],
                east: currentBounds[1][1],
                opacity: currentOpacity,
            });
            savedBoundsSnapshot = [
                [...currentBounds[0]],
                [...currentBounds[1]],
            ];
            stopCalibration(false);
            setMode('view');
            toast('Kalibrasi posisi foto drone tersimpan!');
        } catch (err) {
            toast(err.message, 'error');
        }
    });

    cancelCalibrateBtn?.addEventListener('click', () => {
        stopCalibration(true);
        setMode('view');
    });

    // Controls: Basemap, Opacity, Fit, Fullscreen, Filter, Search
    basemapButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.adminBasemap;
            map.removeLayer(currentBase);
            currentBase = target === 'street' ? baseLayers.street : baseLayers.satellite;
            currentBase.addTo(map);
            basemapButtons.forEach((b) => b.classList.toggle('is-active', b === btn));
        });
    });

    opacitySlider?.addEventListener('input', (e) => {
        currentOpacity = Number(e.target.value) / 100;
        if (opacityValue) opacityValue.textContent = `${e.target.value}%`;
        if (droneOverlay) droneOverlay.setOpacity(currentOpacity);
    });

    fitBtn?.addEventListener('click', () => {
        if (currentBounds) {
            map.fitBounds(currentBounds, { padding: [28, 28], maxZoom });
        } else {
            map.setView([locationData.latitude, locationData.longitude], 18);
        }
    });

    createFullscreenController({
        shellEl: mapWrapper,
        mapEl,
        buttonEl: fullscreenBtn,
        map,
        normalHeightClass: 'h-[500px]',
        layout: 'admin',
    });

    statusFilterEl?.addEventListener('change', (e) => {
        activeFilter = e.target.value;
        renderBlocks();
    });

    searchInputEl?.addEventListener('input', (e) => {
        searchTerm = e.target.value.trim().toLowerCase();
        searchClearBtn?.classList.toggle('hidden', !searchTerm);
        renderBlocks();
        if (searchTerm) {
            const exact = blocks.find((b) => b.id.toLowerCase() === searchTerm && b.latitude !== null);
            if (exact) {
                map.flyTo([exact.latitude, exact.longitude], focusZoom, { duration: 0.45 });
            }
        }
    });

    searchInputEl?.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        if (!searchTerm) return;
        const match = blocks.find(
            (b) =>
                b.latitude !== null &&
                (activeFilter === 'all' || b.status === activeFilter) &&
                (b.id.toLowerCase().includes(searchTerm) || (b.zone || '').toLowerCase().includes(searchTerm)),
        );
        if (match) {
            map.flyTo([match.latitude, match.longitude], focusZoom, { duration: 0.45 });
            blockMarkers.get(match.id)?.openTooltip();
        }
    });

    searchClearBtn?.addEventListener('click', () => {
        if (!searchInputEl) return;
        searchInputEl.value = '';
        searchTerm = '';
        searchClearBtn.classList.add('hidden');
        renderBlocks();
        searchInputEl.focus();
    });

    // Listen for "Clear Pin" action from detail modal
    window.addEventListener('clear-admin-block-pin', async (e) => {
        const blockId = e.detail?.id;
        if (!blockId) return;
        try {
            const url = config.blockCoordUrlTemplate.replace('__BLOCK__', encodeURIComponent(blockId));
            await apiJson(url, 'PATCH', { latitude: null, longitude: null });
            const target = blocks.find((b) => b.id === blockId);
            if (target) {
                target.latitude = null;
                target.longitude = null;
                syncGridTilePinIndicator(target);
            }
            renderBlocks();
            populateBlockSelect(blockId);
            toast(`Pin peta blok ${blockId} dihapus`);
        } catch (err) {
            toast(err.message, 'error');
        }
    });

    // Listen for "Focus Block on Map" from grid
    window.addEventListener('focus-admin-block-on-map', (e) => {
        const blockId = e.detail?.id;
        const target = blocks.find((b) => b.id === blockId);
        if (target && target.latitude !== null && target.longitude !== null) {
            mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            map.flyTo([target.latitude, target.longitude], focusZoom, { duration: 0.5 });
            blockMarkers.get(blockId)?.openTooltip();
        }
    });

    populateBlockSelect();
    renderBlocks();
    renderLandmarks();
    setTimeout(() => map.invalidateSize(), 200);
}

document.addEventListener('DOMContentLoaded', initAdminDroneMap);
