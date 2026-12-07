@extends('layouts.admin')

@section('title', 'Manajemen Blok Makam')

@section('content')
<!-- Leaflet GIS Assets -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>
    /* --- CSS Grid & Tampilan Nisan --- */
    .map-grid-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(112px, 1fr)); 
        gap: 10px;
        padding: 16px;
        align-content: start;
        background-color: #fff;
        border-radius: 16px;
    }

    .map-block {
        min-height: 52px;
        width: 100%;
        padding: 10px 10px 8px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        border: 2px solid transparent;
        border-top-left-radius: 18px;
        border-top-right-radius: 18px;
        border-bottom-left-radius: 8px;
        border-bottom-right-radius: 8px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.25;
        letter-spacing: -0.01em;
        cursor: pointer;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        position: relative;
        box-shadow: 0 2px 4px rgba(15, 23, 42, 0.04);
    }

    .map-block:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(15, 23, 42, 0.1);
        z-index: 10;
    }

    .map-block:focus-visible {
        outline: 2px solid #274636;
        outline-offset: 2px;
    }

    /* --- Warna Status (SOLID FILL) --- */
    .status-available { background-color: #d1fae5; color: #065f46; border-color: #34d399; }
    .status-reserved { background-color: #fef3c7; color: #92400e; border-color: #fbbf24; }
    .status-occupied_1 { background-color: #f1f5f9; color: #475569; border-color: #cbd5e1; }
    .status-occupied_2 { background-color: #cbd5e1; color: #334155; border-color: #94a3b8; }
    .status-occupied_3 { background-color: #64748b; color: #ffffff; border-color: #475569; }

    /* --- Tombol Hapus (GLOWING) --- */
    .btn-danger-glow {
        background-color: #fff1f2; color: #e11d48; border: 1px solid #fecdd3; transition: all 0.3s ease;
    }
    .btn-danger-glow:hover {
        background-color: #e11d48; color: white; border-color: #e11d48; 
        box-shadow: 0 0 15px rgba(225, 29, 72, 0.6); transform: scale(1.02);
    }

    /* --- Utilitas --- */
    .badge-solid { padding: 4px 12px; border-radius: 99px; font-size: 12px; font-weight: bold; color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .legend-box { width: 20px; height: 20px; border-radius: 6px; border-width: 2px; }
    .loading-overlay { position: absolute; inset: 0; background: rgba(255,255,255,0.85); backdrop-filter: blur(4px); z-index: 40; display: flex; flex-direction: column; justify-content: center; align-items: center; }
</style>

<!-- MAIN ALPINE COMPONENT -->
<div x-data="{ 
    showAddModal: false, 
    showDetailModal: false,
    isLoading: false, 
    
    // Data Detail Blok
    activeBlock: { id: '', status: '', location: '', burial_date: null, latitude: null, longitude: null, zone: null, orders: [] },
    
    // Data Input Tambah Blok
    newBlockNumber: '', 
    locationPrefix: '{{ $selectedLocationCode ?? '' }}', 

    // Fungsi Buka Detail (jika sedang mode Pin Blok, klik grid memilih blok untuk di-pin)
    openDetail(blockData) {
        if (window.__timgravidAdminMapMode === 'pin-block') {
            window.dispatchEvent(new CustomEvent('select-admin-pin-block', { detail: { id: blockData.id } }));
            return;
        }
        const live = window.__timgravidAdminBlocks?.get(blockData.id);
        this.activeBlock = live
            ? { ...blockData, latitude: live.latitude, longitude: live.longitude, zone: live.zone }
            : { ...blockData };
        this.showDetailModal = true;
    },
    
    // Fungsi Buka Modal Tambah
    openAddModal() {
        this.newBlockNumber = ''; 
        this.showAddModal = true;
    },
    
    // Loading saat ganti lokasi di Sidebar
    changeLocation(event) {
        this.isLoading = true;
        event.target.form.submit();
    }
}" @open-admin-block-detail.window="openDetail($event.detail)" @keydown.escape.window="showDetailModal = false; showAddModal = false">

    <!-- HEADER: JUDUL & TOMBOL TAMBAH -->
    <div class="mb-10 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-800 font-serif">Manajemen Blok Makam</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola ketersediaan lahan TPU secara visual.</p>
        </div>
        
        <!-- Tombol Tambah (Pindah ke Sini) -->
        <button @click="openAddModal()" class="bg-slate-800 hover:bg-slate-900 text-white font-bold py-3 px-6 rounded-xl shadow-lg flex items-center gap-3 transition transform hover:-translate-y-0.5 active:scale-95 group">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Tambah Blok Baru
        </button>
    </div>

    <!-- LAYOUT GRID UTAMA -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8 items-start relative z-0">
        
        <!-- SIDEBAR KIRI (CONTROLS) -->
        <div class="lg:col-span-1 flex flex-col gap-6 sticky top-6">
            
            <!-- 1. Pilih Lokasi -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Pilih Lokasi</label>
                <form action="{{ route('blocks.index') }}" method="GET">
                    <select name="location" data-custom-select data-select-size="lg" @change="changeLocation($event)" class="block w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500 text-sm font-bold py-3 px-4 bg-slate-50 cursor-pointer hover:bg-slate-100 transition text-slate-700">
                        <option value="" disabled {{ !$selectedLocationCode ? 'selected' : '' }}>-- Pilih Lokasi --</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->code }}" {{ $selectedLocationCode == $loc->code ? 'selected' : '' }}>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <!-- 2. Pengaturan Koordinat TPU -->
            @if($selectedLocation)
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4 border-b border-slate-100 pb-2">Pengaturan Koordinat</h4>
                    <form action="{{ route('locations.update_coordinates', $selectedLocation->code) }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Latitude</label>
                            <input type="text" name="latitude" required value="{{ old('latitude', $selectedLocation->latitude) }}" class="block w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500 text-xs py-2 px-3 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Longitude</label>
                            <input type="text" name="longitude" required value="{{ old('longitude', $selectedLocation->longitude) }}" class="block w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500 text-xs py-2 px-3 bg-slate-50 font-mono">
                        </div>
                        <button type="submit" class="w-full bg-[#3D614C] hover:bg-[#32503F] text-white font-bold py-2.5 px-4 rounded-lg text-xs shadow transition transform hover:-translate-y-0.5 active:scale-95">
                            Simpan Koordinat
                        </button>
                    </form>
                </div>
            @endif

            <!-- 3. Penanda Lokasi (Pintu Masuk & Fasilitas) -->
            @if($selectedLocation)
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3 border-b border-slate-100 pb-2">Penanda Pintu Masuk &amp; Fasilitas</h4>
                    <div id="admin-landmark-list" class="space-y-2 max-h-56 overflow-y-auto">
                        <p class="text-xs text-slate-400 italic">Memuat penanda...</p>
                    </div>
                </div>
            @endif

            <!-- 4. Legenda -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-5 border-b border-slate-100 pb-2">Legenda Peta</h4>
                <div class="flex flex-col gap-3">
                    <div class="flex items-center"><div class="legend-box status-available mr-3"></div><span class="text-sm font-bold text-slate-600">Tersedia (Baru)</span></div>
                    <div class="flex items-center"><div class="legend-box status-reserved mr-3"></div><span class="text-sm font-bold text-slate-600">Milik PJ (Dipesan)</span></div>
                    <div class="flex items-center"><div class="legend-box status-occupied_1 mr-3"></div><span class="text-sm font-bold text-slate-600">Terisi (1 Jenazah)</span></div>
                    <div class="flex items-center"><div class="legend-box status-occupied_2 mr-3"></div><span class="text-sm font-bold text-slate-600">Terisi (2 Jenazah)</span></div>
                    <div class="flex items-center"><div class="legend-box status-occupied_3 mr-3"></div><span class="text-sm font-bold text-slate-800">Penuh / Closed</span></div>
                </div>
            </div>
        </div>

        <!-- AREA KANAN (MAP) -->
        <div class="lg:col-span-3 space-y-6">
            <!-- STATS CARDS BAR (5 Horizontal Cards) -->
            @if($selectedLocation && isset($blocks))
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                    <!-- 1. Total Blok -->
                    <div class="bg-gradient-to-br from-slate-50 to-slate-100/50 p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Total Blok</span>
                        <span class="text-3xl font-bold text-slate-800 mt-2 font-serif">{{ count($blocks) }}</span>
                    </div>
                    <!-- 2. Tersedia -->
                    <div class="bg-gradient-to-br from-emerald-50 to-emerald-100/30 p-4 rounded-2xl border border-emerald-200 shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] font-extrabold text-emerald-600 uppercase tracking-wider">Tersedia</span>
                        <span class="text-3xl font-bold text-emerald-700 mt-2 font-serif">{{ $blocks->where('status', 'available')->count() }}</span>
                    </div>
                    <!-- 3. Dipesan -->
                    <div class="bg-gradient-to-br from-amber-50 to-amber-100/30 p-4 rounded-2xl border border-amber-200 shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] font-extrabold text-amber-600 uppercase tracking-wider">Dipesan</span>
                        <span class="text-3xl font-bold text-amber-700 mt-2 font-serif">{{ $blocks->where('status', 'reserved')->count() }}</span>
                    </div>
                    <!-- 4. Terisi -->
                    <div class="bg-gradient-to-br from-slate-100 to-slate-200/50 p-4 rounded-2xl border border-slate-300 shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Terisi (1 & 2)</span>
                        <span class="text-3xl font-bold text-slate-700 mt-2 font-serif">{{ $blocks->whereIn('status', ['occupied_1', 'occupied_2'])->count() }}</span>
                    </div>
                    <!-- 5. Penuh -->
                    <div class="bg-gradient-to-br from-rose-50 to-rose-100/30 p-4 rounded-2xl border border-rose-200 shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] font-extrabold text-rose-600 uppercase tracking-wider">Penuh / Closed</span>
                        <span class="text-3xl font-bold text-rose-700 mt-2 font-serif">{{ $blocks->where('status', 'occupied_3')->count() }}</span>
                    </div>
                </div>
            @endif

            @if($selectedLocation && $selectedLocation->latitude && $selectedLocation->longitude)
                @php
                    $mapBlocksPayload = collect($blocks ?? [])->map(function ($block) {
                        $burialDate = $block->last_burial_date
                            ? \Carbon\Carbon::parse($block->last_burial_date)->translatedFormat('d F Y')
                            : '-';

                        return [
                            'id' => $block->id,
                            'status' => $block->status,
                            'burial_date' => $burialDate,
                            'latitude' => $block->latitude,
                            'longitude' => $block->longitude,
                            'zone' => $block->zone,
                            'orders' => $block->orders->map(fn ($order) => [
                                'id' => $order->id,
                                'deceased_name' => $order->deceased_name,
                                'pj_name' => $order->customer->name ?? '-',
                                'url' => route('orders.show', $order->id),
                            ])->values()->all(),
                        ];
                    })->values()->all();

                    $adminMapConfig = [
                        'location' => [
                            'code' => $selectedLocation->code,
                            'name' => $selectedLocation->name,
                            'latitude' => $selectedLocation->latitude,
                            'longitude' => $selectedLocation->longitude,
                            'map_type' => $selectedLocation->map_type ?? 'none',
                            'map_image_url' => $selectedLocation->map_image_url,
                            'map_bounds' => $selectedLocation->map_bounds,
                            'map_max_zoom' => $selectedLocation->map_max_zoom ?? 22,
                            'map_default_opacity' => $selectedLocation->map_default_opacity ?? 0.95,
                        ],
                        'blocks' => $mapBlocksPayload,
                        'landmarks' => $selectedLocation->landmarks->map(fn ($lm) => [
                            'id' => $lm->id,
                            'name' => $lm->name,
                            'type' => $lm->type,
                            'description' => $lm->description,
                            'latitude' => $lm->latitude,
                            'longitude' => $lm->longitude,
                        ])->values()->all(),
                        'blockCoordUrlTemplate' => url('/app/master-data/blok-makam/__BLOCK__/koordinat'),
                        'mapBoundsUrl' => route('locations.update_map_bounds', $selectedLocation->code),
                        'landmarkStoreUrl' => route('locations.landmarks.store', $selectedLocation->code),
                        'landmarkUpdateUrlTemplate' => url('/app/master-data/landmarks/__LANDMARK__'),
                        'landmarkDeleteUrlTemplate' => url('/app/master-data/landmarks/__LANDMARK__'),
                    ];
                @endphp

                <!-- PETA DRONE INTERAKTIF & TOOL PLOTTING -->
                <div id="admin-drone-map-root" data-csrf="{{ csrf_token() }}" data-config='@json($adminMapConfig)'>
                    <div id="admin-map-shell" class="bg-white rounded-2xl border border-[#d5dfd8] shadow-sm overflow-hidden">
                        <!-- Toolbar Mode & Kontrol -->
                        <div class="shrink-0 p-3.5 sm:p-4 map-toolbar-surface space-y-3">
                            <div class="flex flex-col lg:flex-row lg:flex-wrap lg:items-center lg:justify-between gap-2">
                                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5 w-full lg:w-auto">
                                    <button type="button" data-map-mode="view" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg text-xs font-bold border border-transparent bg-[#274636] hover:bg-[#1e382b] text-white shadow-sm transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Peta</span>
                                    </button>
                                    <button type="button" data-map-mode="pin-block" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg text-xs font-bold border border-[#cdd8d1] bg-white text-slate-700 hover:bg-[#edf3ef] hover:text-[#274636] transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><circle cx="12" cy="11" r="3" stroke-width="2"/></svg>
                                        <span>Pin Blok</span>
                                    </button>
                                    <button type="button" data-map-mode="add-landmark" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg text-xs font-bold border border-[#cdd8d1] bg-white text-slate-700 hover:bg-[#edf3ef] hover:text-[#274636] transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 21V5m0 0h11l-1.5 4.5L15 14H4"/></svg>
                                        <span>Tambah Penanda</span>
                                    </button>
                                    @if($selectedLocation->map_type === 'overlay' && $selectedLocation->map_image_url)
                                        <button type="button" data-map-mode="calibrate" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg text-xs font-bold border border-[#cdd8d1] bg-white text-slate-700 hover:bg-[#edf3ef] hover:text-[#274636] transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4M9 12h6M12 9v6"/></svg>
                                            <span>Kalibrasi Foto</span>
                                        </button>
                                    @endif
                                </div>

                                <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 w-full lg:w-auto">
                                    <span id="admin-plotted-count" class="inline-flex items-center justify-center h-8 text-[11px] font-bold px-2.5 rounded-lg bg-[#e9f2ec] text-[#274636] border border-[#c5d9cc] w-full sm:w-auto">0 / {{ count($blocks) }} blok ter-pin</span>
                                    <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto">
                                        <button type="button" id="btn-fit-drone" class="inline-flex items-center justify-center gap-1.5 h-8 px-2.5 rounded-lg text-xs font-semibold bg-white border border-[#cdd8d1] text-[#274636] hover:bg-[#edf3ef] transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3" stroke-width="2"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2v3m0 14v3M2 12h3m14 0h3"/></svg>
                                            <span>Fokus Area</span>
                                        </button>
                                        <button type="button" id="btn-toggle-fullscreen" class="inline-flex items-center justify-center gap-1.5 h-8 px-2.5 rounded-lg text-xs font-semibold bg-white border border-[#cdd8d1] text-[#274636] hover:bg-[#edf3ef] transition cursor-pointer">Perluas Peta</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Bar Filter, Cari, Basemap & Transparansi -->
                            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 pt-2.5 border-t border-[#dde5df]">
                                <div class="relative w-full sm:w-auto">
                                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/></svg>
                                    <input type="text" id="admin-map-block-search" placeholder="Cari kode blok / zona..." class="w-full sm:w-52 h-8 rounded-lg border border-[#cdd8d1] bg-white pl-8 pr-7 text-xs text-slate-700 placeholder-slate-400 focus:border-[#274636] focus:ring-1 focus:ring-[#274636]" />
                                    <button type="button" id="admin-map-block-search-clear" class="hidden absolute right-1.5 top-1/2 -translate-y-1/2 p-0.5 rounded text-slate-400 hover:text-slate-700 cursor-pointer" aria-label="Hapus pencarian">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                                <div class="flex items-center gap-2 w-full sm:w-auto">
                                    <select id="admin-map-status-filter" data-custom-select data-select-size="sm" class="h-8 rounded-lg border border-[#cdd8d1] bg-white px-2.5 text-xs font-semibold text-slate-700 focus:border-[#274636] focus:ring-1 focus:ring-[#274636] cursor-pointer">
                                        <option value="all">Semua Status</option>
                                        <option value="available" data-dot-color="#10b981">Tersedia</option>
                                        <option value="reserved" data-dot-color="#d97706">Dipesan</option>
                                        <option value="occupied_1" data-dot-color="#64748b">Terisi 1</option>
                                        <option value="occupied_2" data-dot-color="#475569">Terisi 2</option>
                                        <option value="occupied_3" data-dot-color="#1e293b">Penuh</option>
                                    </select>
                                    <div class="map-segmented shrink-0" role="group" aria-label="Pilih tampilan peta">
                                        <button type="button" data-admin-basemap="satellite" class="map-segmented-btn is-active">Satelit</button>
                                        <button type="button" data-admin-basemap="street" class="map-segmented-btn">Jalan</button>
                                    </div>
                                </div>
                                @if($selectedLocation->map_type === 'overlay' && $selectedLocation->map_image_url)
                                    <label class="inline-flex items-center gap-2 h-8 px-2.5 rounded-lg bg-white border border-[#cdd8d1] text-xs text-slate-700 w-full sm:w-auto sm:ml-auto">
                                        <span class="font-semibold text-[#274636] shrink-0">Drone</span>
                                        <input type="range" id="admin-drone-opacity" min="0" max="100" value="{{ (int) round(($selectedLocation->map_default_opacity ?? 0.95) * 100) }}" class="flex-1 sm:flex-none sm:w-24 accent-[#274636] cursor-pointer" />
                                        <span id="admin-drone-opacity-val" class="font-mono text-[11px] font-bold text-slate-600 w-8 text-right shrink-0">{{ (int) round(($selectedLocation->map_default_opacity ?? 0.95) * 100) }}%</span>
                                    </label>
                                @endif
                            </div>

                            <!-- Panel Kontekstual: Mode Pin Blok (Fully Custom Searchable Dropdown + Quick Actions) -->
                            <div id="pin-block-panel" class="hidden p-3 rounded-xl bg-[#edf4ef] border border-[#c5d9cc] space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[#274636]">Pilih blok dari dropdown di bawah (atau klik langsung dari Grid), lalu klik di atas foto drone untuk menaruh pin:</span>
                                    <button type="button" id="btn-pin-next-unpinned" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-[#c5d9cc] text-[11px] font-bold text-[#274636] hover:bg-[#e1ece5] transition cursor-pointer">
                                        <span>Blok Belum Ter-pin Berikutnya</span>
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </button>
                                </div>
                                <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2">
                                    <!-- Fully Custom Portaled Searchable Dropdown -->
                                    <button
                                        type="button"
                                        id="pin-block-trigger"
                                        class="w-full sm:w-72 h-9 px-3 rounded-lg border border-[#b9cfc1] bg-white hover:border-[#274636] focus:outline-none focus:ring-2 focus:ring-[#274636]/25 flex items-center justify-between gap-2 text-xs transition cursor-pointer shadow-xs"
                                        aria-haspopup="listbox"
                                    ></button>
                                    <input type="hidden" id="pin-block-select" value="" />
                                    <input type="text" id="pin-block-zone" maxlength="50" placeholder="Zona (opsional, mis. Utara)" class="w-full sm:w-44 h-9 rounded-lg border border-[#b9cfc1] bg-white px-3 text-xs text-slate-700 focus:border-[#274636] focus:ring-1 focus:ring-[#274636]" />
                                    <div class="flex items-center gap-2">
                                        <button type="button" id="btn-pin-focus-selected" class="hidden flex-1 sm:flex-none inline-flex items-center justify-center gap-1 h-9 px-2.5 rounded-lg bg-white border border-[#b9cfc1] text-[#274636] hover:bg-[#e1ece5] text-xs font-bold transition cursor-pointer">Fokus Pin</button>
                                        <button type="button" id="btn-pin-clear-selected" class="hidden flex-1 sm:flex-none inline-flex items-center justify-center gap-1 h-9 px-2.5 rounded-lg bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-bold transition cursor-pointer">Hapus Pin</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Panel Kontekstual: Mode Tambah Penanda -->
                            <div id="add-landmark-panel" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 font-medium">
                                Klik titik mana saja di atas peta untuk menambahkan <strong>Pintu Masuk, Area Parkir, Mushola, atau Patokan</strong>. Penanda yang sudah ada juga bisa digeser (drag).
                            </div>

                            <!-- Panel Kontekstual: Mode Kalibrasi Foto Drone -->
                            <div id="calibrate-panel" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-200 flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs text-rose-900 font-medium">Geser dua penanda merah <strong>↙ SW</strong> dan <strong>↗ NE</strong> hingga foto drone sejajar pas di atas peta satelit, lalu klik simpan.</span>
                                <div class="flex items-center gap-2">
                                    <button type="button" id="btn-cancel-calibration" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-rose-200 text-rose-700 hover:bg-rose-100 cursor-pointer">Batal</button>
                                    <button type="button" id="btn-save-calibration" class="px-3.5 py-1.5 rounded-lg text-xs font-bold bg-[#274636] text-white hover:bg-[#1d382a] cursor-pointer">Simpan Kalibrasi</button>
                                </div>
                            </div>
                        </div>

                        <!-- Leaflet Canvas -->
                        <div id="leaflet-map" class="w-full h-[500px] z-10"></div>
                    </div>
                </div>
            @endif

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm max-h-[400px] overflow-y-auto relative p-2">
                
                <!-- Loading Animation -->
                <div x-show="isLoading" class="loading-overlay" x-transition.opacity>
                    <div class="animate-spin rounded-full h-14 w-14 border-[5px] border-slate-200 border-t-slate-800 mb-4"></div>
                    <p class="text-slate-800 font-bold animate-pulse text-lg tracking-wide">Sedang Memuat Peta...</p>
                </div>

                @if(isset($blocks) && count($blocks) > 0)
                    <div class="map-grid-container">
                        @foreach($blocks as $block)
                            @php
                                $cssClass = match($block->status) {
                                    'available' => 'status-available',
                                    'reserved' => 'status-reserved',
                                    'occupied_1' => 'status-occupied_1',
                                    'occupied_2' => 'status-occupied_2',
                                    'occupied_3' => 'status-occupied_3',
                                    default => 'status-occupied_1'
                                };
                                $burialDate = $block->last_burial_date ? \Carbon\Carbon::parse($block->last_burial_date)->translatedFormat('d F Y') : '-';
                                
                                $blockData = [
                                    'id' => $block->id,
                                    'status' => $block->status,
                                    'burial_date' => $burialDate,
                                    'latitude' => $block->latitude,
                                    'longitude' => $block->longitude,
                                    'zone' => $block->zone,
                                    'orders' => $block->orders->map(function($order) {
                                        return [
                                            'id' => $order->id,
                                            'deceased_name' => $order->deceased_name,
                                            'pj_name' => $order->customer->name,
                                            'url' => route('orders.show', $order->id)
                                        ];
                                    })
                                ];
                            @endphp
                            
                            <button type="button"
                                 @click='openDetail(@json($blockData))' 
                                 data-grid-block-id="{{ $block->id }}"
                                 class="map-block {{ $cssClass }}" 
                                 title="Kode Blok: {{ $block->id }}{{ $block->latitude ? ' (Sudah di-pin di peta)' : '' }}">
                                @if($block->latitude && $block->longitude)
                                    <span data-grid-pin-dot class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-emerald-600 ring-2 ring-white" title="Sudah memiliki pin di peta"></span>
                                @endif
                                <span class="w-full truncate text-center">{{ $block->id }}</span>
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-slate-400">
                        <div class="w-24 h-24 bg-slate-50 rounded-full flex items-center justify-center mb-6">
                            <svg class="w-12 h-12 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        </div>
                        <p class="font-bold text-lg">Pilih lokasi atau belum ada blok data.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- =============================================
         MODAL 1: DETAIL BLOK (HEADER HITAM)
    ============================================= -->
    <div x-show="showDetailModal" style="display: none;" class="fixed inset-0 z-[9999] overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <!-- BACKDROP ANIMATION -->
            <div class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm transition-opacity" 
                 @click="showDetailModal = false" 
                 x-show="showDetailModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            
            <!-- MODAL CONTENT ANIMATION -->
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full border border-slate-100"
                 x-show="showDetailModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                 
                <!-- HEADER HITAM -->
                <div class="bg-slate-800 px-8 py-6 flex justify-between items-center">
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">DETAIL BLOK</p>
                        <h3 class="text-4xl font-serif font-bold text-white" x-text="activeBlock.id"></h3>
                    </div>
                    <!-- Badge Status Solid (Text White) -->
                    <div class="px-4 py-1.5 rounded-full text-xs font-bold bg-white/10 text-white border border-white/20">
                        <span x-text="activeBlock.status === 'available' ? 'Tersedia' : (activeBlock.status === 'reserved' ? 'Dipesan' : 'Terisi')"></span>
                    </div>
                </div>

                <div class="p-8">
                    <!-- Info Penghuni -->
                    <div x-show="activeBlock.status !== 'available'" class="bg-slate-50 p-5 rounded-xl border border-slate-200 mb-6 flex items-center gap-4">
                        <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center text-slate-400 border border-slate-200 shadow-sm shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">Terakhir Diisi</p>
                            <p class="text-xl font-bold text-slate-800 mt-0.5 font-serif" x-text="activeBlock.burial_date"></p>
                        </div>
                    </div>

                    <!-- List Orders -->
                    <div x-show="activeBlock.orders.length > 0" class="mb-8 space-y-3">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wide mb-2">Data Penghuni Makam</p>
                        <template x-for="(order, index) in activeBlock.orders" :key="order.id">
                            <a :href="order.url" class="block bg-white border border-slate-200 hover:border-slate-400 hover:shadow-md rounded-xl p-4 transition group">
                                <div class="flex justify-between items-center">
                                    <div class="flex items-center gap-3">
                                        <span class="w-6 h-6 rounded-full bg-slate-800 text-white flex items-center justify-center text-xs font-bold" x-text="index + 1"></span>
                                        <div>
                                            <p class="text-sm font-bold text-slate-800 group-hover:text-slate-900 transition" x-text="order.deceased_name"></p>
                                            <p class="text-[10px] text-slate-500 uppercase font-bold tracking-wide">PJ: <span x-text="order.pj_name"></span></p>
                                        </div>
                                    </div>
                                    <div class="text-slate-500 text-xs font-bold flex items-center gap-1 group-hover:gap-2 transition-all">
                                        Detail <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                    </div>
                                </div>
                            </a>
                        </template>
                    </div>

                    <!-- Info Pin Peta -->
                    <div x-show="activeBlock.latitude && activeBlock.longitude" class="bg-emerald-50/70 p-4 rounded-xl border border-emerald-200 mb-6 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-bold text-emerald-700 uppercase tracking-wide">Lokasi Pin di Peta Drone</p>
                            <p class="text-xs font-mono text-slate-700 mt-0.5" x-text="activeBlock.latitude + ', ' + activeBlock.longitude + (activeBlock.zone ? ' · Zona ' + activeBlock.zone : '')"></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a :href="'https://www.google.com/maps/dir/?api=1&destination=' + activeBlock.latitude + ',' + activeBlock.longitude" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-lg bg-[#274636] hover:bg-[#1d382a] text-white text-xs font-bold transition">Rute Maps</a>
                            <button type="button" @click="window.dispatchEvent(new CustomEvent('focus-admin-block-on-map', { detail: { id: activeBlock.id } })); showDetailModal = false;" class="px-3 py-1.5 rounded-lg bg-white border border-emerald-300 text-emerald-800 hover:bg-emerald-100 text-xs font-bold transition cursor-pointer">Lihat di Peta</button>
                            <button type="button" @click="window.dispatchEvent(new CustomEvent('clear-admin-block-pin', { detail: { id: activeBlock.id } })); activeBlock.latitude = null; activeBlock.longitude = null;" class="px-2.5 py-1.5 rounded-lg bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-bold transition cursor-pointer">Hapus Pin</button>
                        </div>
                    </div>

                    <!-- Form Update Status -->
                    <form x-bind:action="'/app/master-data/blok-makam/' + activeBlock.id" method="POST">
                        @csrf @method('PUT')
                        <label class="block text-sm font-bold text-slate-700 mb-3">Ubah Status Blok</label>
                        <div class="flex gap-3">
                            <select name="status" x-model="activeBlock.status" class="flex-1 border-slate-300 rounded-xl shadow-sm focus:border-slate-800 focus:ring-slate-800 py-3 px-4 font-medium text-slate-700 bg-white cursor-pointer">
                                <option value="available">Tersedia</option>
                                <option value="reserved">Reserved (Dipesan)</option>
                                <option value="occupied_1">Terisi (Lapis 1)</option>
                                <option value="occupied_2">Terisi (Lapis 2)</option>
                                <option value="occupied_3">Terisi (Lapis 3)</option>
                            </select>
                            <button type="submit" class="bg-slate-800 text-white font-bold px-6 py-3 rounded-xl hover:bg-slate-900 transition shadow-lg transform hover:-translate-y-0.5">Update</button>
                        </div>
                    </form>

                    <!-- Form Delete -->
                    <div class="mt-10 pt-6 border-t border-slate-100">
                        <form x-bind:action="'/app/master-data/blok-makam/' + activeBlock.id" method="POST">
                            @csrf @method('DELETE')
                            <button type="submit" data-confirm="Apakah Anda yakin ingin menghapus blok ini secara permanen?" data-confirm-title="Hapus Blok Makam" class="w-full btn-danger-glow font-bold px-4 py-3.5 rounded-xl flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                Hapus Blok Ini Secara Permanen
                            </button>
                        </form>
                    </div>
                </div>
                <div class="bg-slate-50 px-8 py-4 flex justify-end border-t border-slate-200">
                    <button type="button" @click="showDetailModal = false" class="text-sm font-bold text-slate-500 hover:text-slate-800 transition">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- =============================================
         MODAL 2: TAMBAH BLOK BARU (HEADER HITAM & ANIMASI)
    ============================================= -->
    <div x-show="showAddModal" style="display: none;" class="fixed inset-0 z-[9999] overflow-y-auto" role="dialog" aria-modal="true">
        
        <!-- BACKDROP ANIMATION -->
        <div class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm transition-opacity" 
             @click="showAddModal = false"
             x-show="showAddModal"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"></div>

        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <!-- MODAL CONTENT ANIMATION -->
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full border border-slate-100 relative z-50"
                 x-show="showAddModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                
                <form action="{{ route('blocks.store') }}" method="POST">
                    @csrf
                    
                    <!-- HEADER MODAL (HITAM) -->
                    <div class="bg-slate-800 px-8 py-6 flex justify-between items-center">
                        <h3 class="text-2xl font-serif font-bold text-white">Tambah Blok Baru</h3>
                        <button type="button" @click="showAddModal = false" class="text-slate-400 hover:text-white transition">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <!-- BODY MODAL (SPACING LEBIH LUAS) -->
                    <div class="p-8 space-y-8">
                        
                        <!-- DROPDOWN PILIH LOKASI -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Lokasi Lahan</label>
                            <div class="relative">
                                <select x-model="locationPrefix" class="block w-full border-slate-300 rounded-xl shadow-sm focus:border-slate-800 focus:ring-slate-800 font-bold text-slate-700 py-3.5 px-4 bg-slate-50 cursor-pointer hover:bg-slate-100 transition appearance-none">
                                    <option value="" disabled>-- Pilih Lokasi --</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->code }}">{{ $loc->name }} (Kode: {{ $loc->code }})</option>
                                    @endforeach
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-500">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </div>
                            </div>
                        </div>

                        <!-- INPUT ID BLOK YANG DIPERBAIKI (TIDAK MEPET) -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Nomor Blok</label>
                            <div class="flex items-stretch rounded-xl border border-slate-300 overflow-hidden focus-within:border-slate-800 focus-within:ring-1 focus-within:ring-slate-800 transition group shadow-sm">
                                <div class="bg-slate-100 px-5 flex items-center border-r border-slate-300 group-focus-within:bg-slate-200 transition">
                                    <!-- Menampilkan Prefix -->
                                    <span class="text-slate-500 font-extrabold text-lg select-none" x-text="locationPrefix ? locationPrefix + '-' : '???-'"></span>
                                </div>
                                <input type="text" 
                                       x-model="newBlockNumber" 
                                       required 
                                       maxlength="4"
                                       placeholder="001" 
                                       class="flex-1 block w-full border-none focus:ring-0 focus:outline-none font-bold text-xl text-slate-800 placeholder-slate-300 uppercase tracking-widest py-4 px-4"
                                       oninput="this.value = this.value.replace(/[^0-9]/g, '')"> 
                            </div>
                            <p class="text-xs text-slate-500 mt-2 ml-1">Masukkan nomor urut saja. Sistem otomatis menggabungkan.</p>
                        </div>

                        <!-- HIDDEN INPUTS -->
                        <input type="hidden" name="id" :value="locationPrefix + '-' + newBlockNumber">
                        <input type="hidden" name="location_code" :value="locationPrefix">
                        <input type="hidden" name="status" value="available">
                    </div>

                    <!-- FOOTER MODAL -->
                    <div class="bg-slate-50 px-8 py-6 flex justify-end gap-3 border-t border-slate-200">
                        <button type="button" @click="showAddModal = false" class="px-6 py-3 bg-white border border-slate-300 rounded-xl text-slate-700 font-bold hover:bg-slate-100 transition shadow-sm text-sm">
                            Batal
                        </button>
                        
                        <button type="submit" 
                                :disabled="!newBlockNumber || !locationPrefix"
                                class="px-6 py-3 rounded-xl font-bold transition transform shadow-lg text-sm flex items-center gap-2 bg-slate-800 text-white hover:bg-slate-900 active:scale-95 disabled:bg-slate-200 disabled:text-slate-400 disabled:shadow-none disabled:transform-none">
                            Simpan Blok
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection