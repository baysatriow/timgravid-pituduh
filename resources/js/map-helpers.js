export const LANDMARK_STYLES = {
    entrance: {
        label: 'Pintu Masuk',
        bg: '#047857',
        border: '#a7f3d0',
        emoji: '🚪',
    },
    parking: {
        label: 'Area Parkir',
        bg: '#1d4ed8',
        border: '#bfdbfe',
        emoji: '🅿️',
    },
    mosque: {
        label: 'Mushola / Pendopo',
        bg: '#0f766e',
        border: '#99f6e4',
        emoji: '🕌',
    },
    office: {
        label: 'Kantor Pengurus',
        bg: '#b45309',
        border: '#fde68a',
        emoji: '🏢',
    },
    pathway: {
        label: 'Jalan Utama',
        bg: '#475569',
        border: '#cbd5e1',
        emoji: '🧭',
    },
    landmark: {
        label: 'Patokan Lainnya',
        bg: '#6d28d9',
        border: '#ddd6fe',
        emoji: '📍',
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
        bg: '#3b82f6',
        border: '#1d4ed8',
        text: '#ffffff',
    },
    reserved: {
        label: 'Dipesan',
        bg: '#f59e0b',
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
        'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        {
            maxZoom: 22,
            maxNativeZoom: 19,
            attribution: 'Tiles &copy; Esri',
        },
    );

    const street = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 22,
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
        html: `<div style="display:inline-flex;align-items:center;justify-content:center;padding:2px 6px;border-radius:8px;background:${style.bg};color:${style.text};border:2px solid ${style.border};font-size:10px;font-weight:800;letter-spacing:0.02em;white-space:nowrap;line-height:1.2;${ring}${cursor}">${escapeHtml(block.id)}</div>`,
        iconSize: null,
        iconAnchor: [24, 11],
    });
}

export function createLandmarkDivIcon(L, landmark) {
    const style = LANDMARK_STYLES[landmark.type] || LANDMARK_STYLES.landmark;
    return L.divIcon({
        className: 'timgravid-landmark-pin',
        html: `<div style="display:inline-flex;align-items:center;gap:4px;padding:4px 9px;border-radius:9999px;background:${style.bg};color:#ffffff;border:2px solid ${style.border};font-size:11px;font-weight:700;white-space:nowrap;box-shadow:0 4px 12px rgba(15,23,42,0.35);cursor:pointer;"><span>${style.emoji}</span><span>${escapeHtml(landmark.name)}</span></div>`,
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
