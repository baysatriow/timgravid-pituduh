export const LANDMARK_STYLES = {
    entrance: {
        label: 'Pintu Masuk',
        bg: '#274636',
        border: '#c7ddd0',
        svg: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>',
    },
    parking: {
        label: 'Area Parkir',
        bg: '#334155',
        border: '#cbd5e1',
        svg: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 17V7h4a3 3 0 0 1 0 6H9"/></svg>',
    },
    mosque: {
        label: 'Mushola / Pendopo',
        bg: '#8b6a33',
        border: '#eadbc0',
        svg: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V11l7-6 7 6v10"/><path d="M9 21v-5a3 3 0 0 1 6 0v5"/></svg>',
    },
    office: {
        label: 'Kantor Pengurus',
        bg: '#8b6a33',
        border: '#eadbc0',
        svg: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><line x1="8" y1="7" x2="16" y2="7"/><line x1="8" y1="11" x2="16" y2="11"/><line x1="8" y1="15" x2="12" y2="15"/></svg>',
    },
    pathway: {
        label: 'Jalan Utama',
        bg: '#334155',
        border: '#cbd5e1',
        svg: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>',
    },
    landmark: {
        label: 'Patokan Lainnya',
        bg: '#8b6a33',
        border: '#eadbc0',
        svg: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
    },
};

export const BLOCK_STATUS_STYLES = {
    available: {
        label: 'Tersedia',
        bg: '#10b981',
        border: '#065f46',
        text: '#ffffff',
    },
    owned: {
        label: 'Milik PJ (Bisa Tumpuk)',
        bg: '#2563eb',
        border: '#1e40af',
        text: '#ffffff',
    },
    reserved: {
        label: 'Dipesan',
        bg: '#d97706',
        border: '#92400e',
        text: '#ffffff',
    },
    occupied_1: {
        label: 'Terisi (1 Jenazah)',
        bg: '#64748b',
        border: '#334155',
        text: '#ffffff',
    },
    occupied_2: {
        label: 'Terisi (2 Jenazah)',
        bg: '#475569',
        border: '#1e293b',
        text: '#ffffff',
    },
    occupied_3: {
        label: 'Penuh / Tertutup',
        bg: '#1e293b',
        border: '#0f172a',
        text: '#ffffff',
    },
    occupied: {
        label: 'Terisi',
        bg: '#64748b',
        border: '#334155',
        text: '#ffffff',
    },
};

export function createBaseLayers(L) {
    const satellite = L.tileLayer(
        'https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',
        {
            maxZoom: 24,
            maxNativeZoom: 21,
            attribution: '&copy; Google Satellite',
        },
    );

    const street = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 24,
        maxNativeZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
    });

    return { satellite, street };
}

export function createBlockDivIcon(L, block, { selected = false, clickable = true } = {}) {
    const style = BLOCK_STATUS_STYLES[block.map_status || block.status] || BLOCK_STATUS_STYLES.occupied_1;
    const ring = selected ? 'box-shadow: 0 0 0 3px #ffffff, 0 0 0 6px #274636;' : 'box-shadow: 0 2px 6px rgba(15,23,42,0.35);';
    const cursor = clickable ? 'cursor:pointer;' : 'cursor:not-allowed;opacity:0.65;';

    return L.divIcon({
        className: 'timgravid-block-pin',
        html: `<div style="display:inline-flex;align-items:center;justify-content:center;padding:2px 7px;border-radius:6px;background:${style.bg};color:${style.text};border:1.5px solid ${style.border};font-size:10px;font-weight:700;letter-spacing:0.01em;white-space:nowrap;line-height:1.25;${ring}${cursor}">${escapeHtml(block.id)}</div>`,
        iconSize: null,
        iconAnchor: [26, 11],
    });
}

export function createLandmarkDivIcon(L, landmark) {
    const style = LANDMARK_STYLES[landmark.type] || LANDMARK_STYLES.landmark;
    return L.divIcon({
        className: 'timgravid-landmark-pin',
        html: `<div style="display:inline-flex;align-items:center;gap:5px;padding:4px 9px;border-radius:8px;background:${style.bg};color:#ffffff;border:1.5px solid ${style.border};font-size:11px;font-weight:700;white-space:nowrap;box-shadow:0 3px 10px rgba(15,23,42,0.32);cursor:pointer;">${style.svg}<span>${escapeHtml(landmark.name)}</span></div>`,
        iconSize: null,
        iconAnchor: [48, 14],
    });
}

export function googleMapsDirectionsUrl(lat, lng) {
    return `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(`${lat},${lng}`)}`;
}

export function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

const FULLSCREEN_BTN_IDLE = ['bg-white', 'border-[#cdd8d1]', 'text-[#274636]', 'hover:bg-[#edf3ef]'];
const FULLSCREEN_BTN_ACTIVE = ['bg-[#274636]', 'border-[#274636]', 'text-white', 'hover:bg-[#1e372a]'];

const EXPAND_ICON_SVG = '<svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4"/></svg>';
const COLLAPSE_ICON_SVG = '<svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/></svg>';

function renderExpandButton(buttonEl, expanded, idleLabel, activeLabel) {
    if (!buttonEl) return;
    buttonEl.innerHTML = `${expanded ? COLLAPSE_ICON_SVG : EXPAND_ICON_SVG}<span>${escapeHtml(expanded ? activeLabel : idleLabel)}</span>`;
    buttonEl.classList.remove(...(expanded ? FULLSCREEN_BTN_IDLE : FULLSCREEN_BTN_ACTIVE));
    buttonEl.classList.add(...(expanded ? FULLSCREEN_BTN_ACTIVE : FULLSCREEN_BTN_IDLE));
}

export function createFullscreenController({
    shellEl,
    mapEl,
    buttonEl,
    map,
    normalHeightClass = 'h-[500px]',
    layout = 'admin',
    idleLabel = 'Perluas Peta',
    activeLabel = 'Kecilkan (Esc)',
}) {
    if (!shellEl || !mapEl || !map) {
        return { isFullscreen: () => false, setFullscreen: () => {} };
    }

    let active = false;
    let placeholder = null;
    let prevBodyOverflow = '';

    function refreshMapSize() {
        requestAnimationFrame(() => map.invalidateSize());
        setTimeout(() => map.invalidateSize(), 160);
    }

    function computeBoundsStyle() {
        if (layout === 'admin') {
            const header = document.querySelector('header');
            const sidebar = document.querySelector('aside');
            const top = header ? Math.max(0, Math.round(header.getBoundingClientRect().bottom)) : 0;
            const left =
                window.innerWidth >= 1024 && sidebar
                    ? Math.max(0, Math.round(sidebar.getBoundingClientRect().right))
                    : 0;
            return { top: `${top}px`, left: `${left}px`, right: '0px', bottom: '0px', zIndex: '25' };
        }

        if (layout === 'public') {
            const navbar = document.getElementById('main-navbar') || document.querySelector('header');
            const top = navbar ? Math.max(0, Math.round(navbar.getBoundingClientRect().bottom)) : 0;
            return { top: `${top}px`, left: '0px', right: '0px', bottom: '0px', zIndex: '45' };
        }

        return { top: '0px', left: '0px', right: '0px', bottom: '0px', zIndex: '99990' };
    }

    function applyExpandedPosition() {
        if (!active) return;
        const pos = computeBoundsStyle();
        shellEl.style.position = 'fixed';
        shellEl.style.top = pos.top;
        shellEl.style.left = pos.left;
        shellEl.style.right = pos.right;
        shellEl.style.bottom = pos.bottom;
        shellEl.style.zIndex = pos.zIndex;
        shellEl.style.width = 'auto';
        shellEl.style.height = 'auto';
        shellEl.style.display = 'flex';
        shellEl.style.flexDirection = 'column';
        shellEl.style.backgroundColor = '#ffffff';
        shellEl.style.borderRadius = '0';
        shellEl.style.border = 'none';
        shellEl.style.margin = '0';
        shellEl.style.overflow = 'hidden';
        shellEl.style.boxShadow = '0 10px 30px rgba(15, 23, 42, 0.14)';
    }

    function handleResize() {
        if (!active) return;
        applyExpandedPosition();
        refreshMapSize();
    }

    function setFullscreen(enabled) {
        if (active === enabled) return;
        active = enabled;

        if (enabled) {
            placeholder = document.createComment('map-fullscreen-placeholder');
            if (shellEl.parentNode) {
                shellEl.parentNode.insertBefore(placeholder, shellEl);
            }
            document.body.appendChild(shellEl);

            prevBodyOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';

            applyExpandedPosition();

            if (normalHeightClass) mapEl.classList.remove(normalHeightClass);
            mapEl.style.flex = '1 1 0%';
            mapEl.style.minHeight = '0';
            mapEl.style.height = 'auto';

            renderExpandButton(buttonEl, true, idleLabel, activeLabel);

            window.addEventListener('resize', handleResize);
        } else {
            window.removeEventListener('resize', handleResize);

            if (placeholder && placeholder.parentNode) {
                placeholder.parentNode.insertBefore(shellEl, placeholder);
                placeholder.remove();
            }
            placeholder = null;

            document.body.style.overflow = prevBodyOverflow;

            shellEl.style.position = '';
            shellEl.style.top = '';
            shellEl.style.left = '';
            shellEl.style.right = '';
            shellEl.style.bottom = '';
            shellEl.style.zIndex = '';
            shellEl.style.width = '';
            shellEl.style.height = '';
            shellEl.style.display = '';
            shellEl.style.flexDirection = '';
            shellEl.style.backgroundColor = '';
            shellEl.style.borderRadius = '';
            shellEl.style.border = '';
            shellEl.style.margin = '';
            shellEl.style.overflow = '';
            shellEl.style.boxShadow = '';

            if (normalHeightClass) mapEl.classList.add(normalHeightClass);
            mapEl.style.flex = '';
            mapEl.style.minHeight = '';
            mapEl.style.height = '';

            renderExpandButton(buttonEl, false, idleLabel, activeLabel);
        }

        refreshMapSize();
    }

    renderExpandButton(buttonEl, false, idleLabel, activeLabel);
    buttonEl?.addEventListener('click', () => setFullscreen(!active));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && active && !window.Swal?.isVisible() && !document.querySelector('.timgravid-dropdown-popover')) {
            setFullscreen(false);
        }
    });

    return {
        isFullscreen: () => active,
        setFullscreen,
    };
}

export function createSearchableDropdown({
    triggerEl,
    placeholder = 'Pilih item...',
    searchPlaceholder = 'Ketik untuk mencari...',
    emptyText = 'Tidak ada data yang cocok.',
    items = [],
    value = '',
    tabs = [],
    searchable = true,
    showFooter = null,
    pageSize = 80,
    minWidth = 220,
    maxHeight = 320,
    renderTrigger = null,
    onSelect = () => {},
}) {
    if (!triggerEl) {
        return {
            setItems: () => {},
            setValue: () => {},
            open: () => {},
            close: () => {},
            refresh: () => {},
        };
    }

    const shouldShowFooter = showFooter !== null ? showFooter : searchable;

    let allItems = Array.isArray(items) ? items : [];
    let selectedValue = value ?? '';
    let activeTab = tabs.length > 0 ? tabs[0].id : null;
    let query = '';
    let visibleLimit = pageSize;
    let highlightedIndex = -1;
    let isOpen = false;
    let popoverEl = null;
    let searchInputEl = null;
    let searchClearEl = null;
    let tabsWrapEl = null;
    let listEl = null;
    let footerEl = null;
    let currentFiltered = [];

    function getSelectedItem() {
        return allItems.find((item) => String(item.value) === String(selectedValue)) || null;
    }

    function updateTriggerDisplay() {
        const selected = getSelectedItem();
        if (typeof renderTrigger === 'function') {
            renderTrigger(triggerEl, selected, isOpen);
            return;
        }

        const labelHtml = selected
            ? `<span class="inline-flex items-center gap-2 min-w-0">
                    ${selected.dotColor ? `<span class="w-2 h-2 rounded-full shrink-0" style="background:${escapeHtml(selected.dotColor)};"></span>` : ''}
                    <span class="font-bold text-slate-800 truncate">${escapeHtml(selected.label)}</span>
                    ${selected.subtitle ? `<span class="text-[11px] text-slate-400 truncate hidden sm:inline">${escapeHtml(selected.subtitle)}</span>` : ''}
               </span>`
            : `<span class="text-slate-400 font-medium truncate">${escapeHtml(placeholder)}</span>`;

        const badgeHtml = selected?.badge
            ? `<span class="shrink-0 text-[10px] font-bold px-1.5 py-0.5 rounded ${selected.badgeClass || 'bg-slate-100 text-slate-600'}">${escapeHtml(selected.badge)}</span>`
            : '';

        triggerEl.innerHTML = `
            <span class="flex items-center gap-2 min-w-0 flex-1 text-left">${labelHtml}</span>
            <span class="flex items-center gap-1.5 shrink-0">
                ${badgeHtml}
                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150 ${isOpen ? 'rotate-180 text-[#274636]' : ''}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </span>
        `;
    }

    function computeFilteredItems() {
        const q = query.trim().toLowerCase();
        const tabDef = tabs.find((t) => t.id === activeTab);

        return allItems.filter((item) => {
            if (tabDef && typeof tabDef.predicate === 'function' && !tabDef.predicate(item)) {
                return false;
            }
            if (!q) return true;
            const hay = `${item.label || ''} ${item.subtitle || ''} ${item.searchText || ''}`.toLowerCase();
            return hay.includes(q);
        });
    }

    function renderTabs() {
        if (!tabsWrapEl || tabs.length === 0) return;
        const q = query.trim().toLowerCase();
        tabsWrapEl.innerHTML = '';

        tabs.forEach((tab) => {
            const count = allItems.filter((item) => {
                if (typeof tab.predicate === 'function' && !tab.predicate(item)) return false;
                if (!q) return true;
                const hay = `${item.label || ''} ${item.subtitle || ''} ${item.searchText || ''}`.toLowerCase();
                return hay.includes(q);
            }).length;

            const btn = document.createElement('button');
            btn.type = 'button';
            const isActive = tab.id === activeTab;
            btn.className = `px-2 py-1 rounded-md text-[11px] font-bold transition cursor-pointer ${
                isActive
                    ? 'bg-[#274636] text-white shadow-xs'
                    : 'bg-white text-slate-600 border border-[#d5dfd8] hover:bg-[#edf3ef] hover:text-[#274636]'
            }`;
            btn.textContent = `${tab.label} (${count})`;
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                activeTab = tab.id;
                visibleLimit = pageSize;
                highlightedIndex = 0;
                renderTabs();
                renderList();
                searchInputEl?.focus();
            });
            tabsWrapEl.append(btn);
        });
    }

    function syncHighlight(scrollIntoView = false) {
        if (!listEl) return;
        const buttons = listEl.querySelectorAll('[data-dropdown-index]');
        buttons.forEach((btn) => {
            const idx = Number(btn.dataset.dropdownIndex);
            const active = idx === highlightedIndex;
            btn.classList.toggle('is-highlighted', active);
            if (active && scrollIntoView) {
                const top = btn.offsetTop;
                const bottom = top + btn.offsetHeight;
                if (top < listEl.scrollTop) {
                    listEl.scrollTop = top;
                } else if (bottom > listEl.scrollTop + listEl.clientHeight) {
                    listEl.scrollTop = bottom - listEl.clientHeight;
                }
            }
        });
    }

    function renderList() {
        if (!listEl) return;
        currentFiltered = computeFilteredItems();
        listEl.innerHTML = '';

        if (currentFiltered.length === 0) {
            listEl.innerHTML = `<div class="px-3.5 py-6 text-center text-xs text-slate-400 italic">${escapeHtml(emptyText)}</div>`;
            if (footerEl) {
                footerEl.textContent = '0 data ditemukan';
            }
            return;
        }

        const shown = currentFiltered.slice(0, visibleLimit);
        if (highlightedIndex >= shown.length) highlightedIndex = shown.length - 1;
        if (highlightedIndex < 0) highlightedIndex = 0;

        const frag = document.createDocumentFragment();
        shown.forEach((item, idx) => {
            const isSelected = String(item.value) === String(selectedValue);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.dataset.dropdownIndex = String(idx);
            btn.className = `timgravid-dropdown-item w-full px-3 py-2 text-left flex items-center justify-between gap-2.5 text-xs transition cursor-pointer ${
                isSelected ? 'is-selected font-bold text-[#274636]' : 'text-slate-700 hover:bg-[#f2f6f3]'
            }`;

            const checkSvg = isSelected
                ? '<svg class="w-3.5 h-3.5 text-[#274636] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>'
                : '';

            btn.innerHTML = `
                <span class="flex items-center gap-2 min-w-0 flex-1">
                    ${item.dotColor ? `<span class="w-2.5 h-2.5 rounded-full shrink-0 border border-black/10" style="background:${escapeHtml(item.dotColor)};"></span>` : ''}
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-bold text-slate-800">${escapeHtml(item.label)}</span>
                        ${item.subtitle ? `<span class="block truncate text-[11px] font-normal text-slate-500">${escapeHtml(item.subtitle)}</span>` : ''}
                    </span>
                </span>
                <span class="flex items-center gap-1.5 shrink-0">
                    ${item.badge ? `<span class="text-[10px] font-bold px-1.5 py-0.5 rounded ${item.badgeClass || 'bg-slate-100 text-slate-600'}">${escapeHtml(item.badge)}</span>` : ''}
                    ${checkSvg}
                </span>
            `;

            btn.addEventListener('mouseenter', () => {
                highlightedIndex = idx;
                syncHighlight(false);
            });
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                chooseItem(item);
            });
            frag.append(btn);
        });

        if (currentFiltered.length > shown.length) {
            const moreBtn = document.createElement('button');
            moreBtn.type = 'button';
            moreBtn.className = 'w-full px-3 py-2 text-center text-[11px] font-bold text-[#274636] bg-[#f4f8f5] hover:bg-[#e7f0ea] border-t border-[#dde5df] transition cursor-pointer';
            moreBtn.textContent = `Tampilkan ${Math.min(pageSize, currentFiltered.length - shown.length)} lagi (sisa ${currentFiltered.length - shown.length})`;
            moreBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                visibleLimit += pageSize;
                renderList();
            });
            frag.append(moreBtn);
        }

        listEl.append(frag);
        syncHighlight(false);

        if (footerEl) {
            footerEl.textContent =
                currentFiltered.length > shown.length
                    ? `Menampilkan ${shown.length} dari ${currentFiltered.length} data`
                    : `Total ${currentFiltered.length} data`;
        }
    }

    function positionPopover() {
        if (!popoverEl || !isOpen) return;
        const rect = triggerEl.getBoundingClientRect();
        const viewportW = window.innerWidth;
        const viewportH = window.innerHeight;
        const maxAllowedW = viewportW - 24;
        const width = Math.min(Math.max(rect.width, minWidth), maxAllowedW);
        const left = Math.max(12, Math.min(rect.left, viewportW - width - 12));

        const spaceBelow = viewportH - rect.bottom - 12;
        const spaceAbove = rect.top - 12;
        const openUpward = spaceBelow < 220 && spaceAbove > spaceBelow;

        popoverEl.style.position = 'fixed';
        popoverEl.style.zIndex = '60';
        popoverEl.style.left = `${left}px`;
        popoverEl.style.width = `${width}px`;

        if (openUpward) {
            popoverEl.style.top = 'auto';
            popoverEl.style.bottom = `${viewportH - rect.top + 6}px`;
            if (listEl) listEl.style.maxHeight = `${Math.max(140, Math.min(maxHeight, spaceAbove - 110))}px`;
        } else {
            popoverEl.style.bottom = 'auto';
            popoverEl.style.top = `${rect.bottom + 6}px`;
            if (listEl) listEl.style.maxHeight = `${Math.max(140, Math.min(maxHeight, spaceBelow - 110))}px`;
        }
    }

    function chooseItem(item) {
        selectedValue = item.value;
        close();
        updateTriggerDisplay();
        onSelect(item);
    }

    function handleOutsideClick(e) {
        if (!isOpen) return;
        if (triggerEl.contains(e.target) || popoverEl?.contains(e.target)) return;
        close();
    }

    function handleGlobalKeydown(e) {
        if (!isOpen) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            close();
            triggerEl.focus();
        } else if (e.key === 'ArrowDown') {
            e.preventDefault();
            const maxIdx = Math.min(currentFiltered.length, visibleLimit) - 1;
            if (maxIdx >= 0) {
                highlightedIndex = Math.min(maxIdx, highlightedIndex + 1);
                syncHighlight(true);
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (highlightedIndex > 0) {
                highlightedIndex -= 1;
                syncHighlight(true);
            }
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const chosen = currentFiltered[highlightedIndex];
            if (chosen) chooseItem(chosen);
        }
    }

    function handleViewportChange() {
        if (!isOpen) return;
        positionPopover();
    }

    function open() {
        if (isOpen) return;
        // Close any other open custom dropdowns first
        document.querySelectorAll('.timgravid-dropdown-popover').forEach((el) => el.remove());

        isOpen = true;
        query = '';
        visibleLimit = pageSize;
        highlightedIndex = 0;

        popoverEl = document.createElement('div');
        popoverEl.className = 'timgravid-dropdown-popover';

        if (searchable || tabs.length > 0) {
            const header = document.createElement('div');
            header.className = 'p-2.5 bg-[#f7f9f7] border-b border-[#dde5df] space-y-2';

            if (searchable) {
                const searchWrap = document.createElement('div');
                searchWrap.className = 'relative';
                searchWrap.innerHTML =
                    '<svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/></svg>';

                searchInputEl = document.createElement('input');
                searchInputEl.type = 'text';
                searchInputEl.autocomplete = 'off';
                searchInputEl.placeholder = searchPlaceholder;
                searchInputEl.className =
                    'w-full h-8 rounded-lg border border-[#cdd8d1] bg-white pl-8 pr-7 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#274636] focus:ring-1 focus:ring-[#274636]';

                searchClearEl = document.createElement('button');
                searchClearEl.type = 'button';
                searchClearEl.className =
                    'hidden absolute right-1.5 top-1/2 -translate-y-1/2 p-0.5 rounded text-slate-400 hover:text-slate-700 cursor-pointer';
                searchClearEl.setAttribute('aria-label', 'Hapus pencarian');
                searchClearEl.innerHTML =
                    '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';

                searchInputEl.addEventListener('input', (e) => {
                    query = e.target.value;
                    visibleLimit = pageSize;
                    highlightedIndex = 0;
                    searchClearEl.classList.toggle('hidden', !query);
                    renderTabs();
                    renderList();
                });

                searchClearEl.addEventListener('click', (e) => {
                    e.stopPropagation();
                    query = '';
                    searchInputEl.value = '';
                    searchClearEl.classList.add('hidden');
                    visibleLimit = pageSize;
                    highlightedIndex = 0;
                    renderTabs();
                    renderList();
                    searchInputEl.focus();
                });

                searchWrap.append(searchInputEl, searchClearEl);
                header.append(searchWrap);
            }

            if (tabs.length > 0) {
                tabsWrapEl = document.createElement('div');
                tabsWrapEl.className = 'flex flex-wrap items-center gap-1';
                header.append(tabsWrapEl);
            }

            popoverEl.append(header);
        }

        listEl = document.createElement('div');
        listEl.className = 'timgravid-dropdown-list overflow-y-auto divide-y divide-slate-100 py-1';
        popoverEl.append(listEl);

        if (shouldShowFooter) {
            footerEl = document.createElement('div');
            footerEl.className = 'px-3 py-1.5 bg-[#f7f9f7] border-t border-[#dde5df] text-[10px] font-semibold text-slate-500 flex items-center justify-between';
            popoverEl.append(footerEl);
        }

        popoverEl.style.position = 'fixed';
        popoverEl.style.top = '-9999px';
        popoverEl.style.left = '-9999px';
        document.body.appendChild(popoverEl);

        renderTabs();
        renderList();
        positionPopover();
        const selectedIdx = currentFiltered.findIndex((item) => String(item.value) === String(selectedValue));
        if (selectedIdx >= 0) {
            highlightedIndex = selectedIdx;
            syncHighlight(true);
        }
        updateTriggerDisplay();

        if (searchable) {
            requestAnimationFrame(() => searchInputEl?.focus({ preventScroll: true }));
        }

        document.addEventListener('mousedown', handleOutsideClick);
        document.addEventListener('keydown', handleGlobalKeydown, true);
        window.addEventListener('resize', handleViewportChange);
        window.addEventListener('scroll', handleViewportChange, true);
    }

    function close() {
        if (!isOpen) return;
        isOpen = false;
        popoverEl?.remove();
        popoverEl = null;
        searchInputEl = null;
        searchClearEl = null;
        tabsWrapEl = null;
        listEl = null;
        footerEl = null;
        document.removeEventListener('mousedown', handleOutsideClick);
        document.removeEventListener('keydown', handleGlobalKeydown, true);
        window.removeEventListener('resize', handleViewportChange);
        window.removeEventListener('scroll', handleViewportChange, true);
        updateTriggerDisplay();
    }

    triggerEl.addEventListener('click', (e) => {
        e.stopPropagation();
        if (isOpen) {
            close();
        } else {
            open();
        }
    });

    updateTriggerDisplay();

    return {
        setItems(nextItems) {
            allItems = Array.isArray(nextItems) ? nextItems : [];
            updateTriggerDisplay();
            if (isOpen) {
                renderTabs();
                renderList();
            }
        },
        setValue(nextVal) {
            selectedValue = nextVal ?? '';
            updateTriggerDisplay();
            if (isOpen) renderList();
        },
        open,
        close,
        refresh() {
            updateTriggerDisplay();
            if (isOpen) {
                renderTabs();
                renderList();
            }
        },
    };
}

const SELECT_SIZE_CLASSES = {
    sm: 'h-8 px-2.5 text-xs min-w-[132px]',
    md: 'h-10 px-3.5 text-sm w-full',
    lg: 'h-[46px] px-4 text-sm w-full',
};

export function enhanceNativeSelect(selectEl) {
    if (!selectEl || selectEl.dataset.customSelectEnhanced === '1') return null;
    selectEl.dataset.customSelectEnhanced = '1';

    const size = selectEl.dataset.selectSize || 'md';
    const searchable = selectEl.dataset.selectSearchable === 'true';
    const sizeClass = SELECT_SIZE_CLASSES[size] || SELECT_SIZE_CLASSES.md;

    const options = Array.from(selectEl.options);
    const placeholderOpt = options.find((opt) => opt.disabled && opt.value === '');
    const placeholder = selectEl.dataset.selectPlaceholder || placeholderOpt?.textContent?.trim() || 'Pilih...';

    const items = options
        .filter((opt) => !(opt.disabled && opt.value === ''))
        .map((opt) => ({
            value: opt.value,
            label: opt.textContent.trim(),
            dotColor: opt.dataset.dotColor || null,
        }));

    const wrapper = document.createElement('div');
    wrapper.className = size === 'sm' ? 'relative flex-1 sm:flex-none sm:inline-block min-w-0' : 'relative w-full';
    selectEl.parentNode.insertBefore(wrapper, selectEl);
    wrapper.appendChild(selectEl);

    // Keep native select in DOM (focusable for HTML5 required validation & Alpine x-model)
    selectEl.className = 'sr-only';
    selectEl.tabIndex = -1;
    selectEl.setAttribute('aria-hidden', 'true');

    const triggerBtn = document.createElement('button');
    triggerBtn.type = 'button';
    triggerBtn.className = `${sizeClass} ${size === 'sm' ? 'w-full sm:w-auto' : ''} rounded-lg border border-[#cdd8d1] bg-white hover:border-[#274636] focus:outline-none focus:ring-2 focus:ring-[#274636]/25 flex items-center justify-between gap-2 transition cursor-pointer shadow-xs`;
    triggerBtn.setAttribute('aria-haspopup', 'listbox');
    wrapper.appendChild(triggerBtn);

    const dropdown = createSearchableDropdown({
        triggerEl: triggerBtn,
        placeholder,
        items,
        value: selectEl.value,
        searchable,
        showFooter: searchable,
        minWidth: size === 'sm' ? 175 : 220,
        onSelect: (item) => {
            if (selectEl.value !== item.value) {
                selectEl.value = item.value;
                selectEl.dispatchEvent(new Event('input', { bubbles: true }));
                selectEl.dispatchEvent(new Event('change', { bubbles: true }));
            }
        },
    });

    selectEl.addEventListener('change', () => {
        dropdown.setValue(selectEl.value);
    });

    // Sync once after Alpine initializes x-model values
    requestAnimationFrame(() => dropdown.setValue(selectEl.value));
    setTimeout(() => dropdown.setValue(selectEl.value), 120);

    return dropdown;
}

export function initCustomSelects(root = document) {
    root.querySelectorAll('select[data-custom-select]').forEach((el) => enhanceNativeSelect(el));
}
