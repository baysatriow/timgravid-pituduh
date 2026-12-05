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
