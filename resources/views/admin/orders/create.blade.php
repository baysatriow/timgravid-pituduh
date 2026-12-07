@extends('layouts.admin')

@section('title', 'Input Pesanan Baru')

@section('content')
@php
    $locationsMapMeta = $locations->keyBy('code')->map(function ($loc) {
        return [
            'code' => $loc->code,
            'name' => $loc->name,
            'latitude' => $loc->latitude,
            'longitude' => $loc->longitude,
            'map_type' => $loc->map_type ?? 'none',
            'map_image_url' => $loc->map_image_url,
            'map_bounds' => $loc->map_bounds,
            'map_max_zoom' => $loc->map_max_zoom ?? 22,
            'map_default_opacity' => $loc->map_default_opacity ?? 0.95,
            'landmarks' => $loc->landmarks->map(function ($lm) {
                return [
                    'id' => $lm->id,
                    'name' => $lm->name,
                    'type' => $lm->type,
                    'description' => $lm->description,
                    'latitude' => $lm->latitude,
                    'longitude' => $lm->longitude,
                ];
            })->values()->all(),
        ];
    });
@endphp
<!-- Leaflet GIS Assets -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
    .map-block.status-selected {
        background: #3D614C !important;
        color: #ffffff !important;
        border-color: #B48F58 !important;
    }
</style>

{{-- 
    CATATAN: 
    Variable $theme dihapus dari class CSS tombol submit 
    untuk mencegah tombol menjadi transparan/putih.
--}}

<!-- ROOT ALPINE DATA -->
<div x-data="{ 
    ...orderForm(), 
    relationshipType: '{{ old('relationship_type', '') }}',
    relationshipOther: '{{ old('relationship_other', '') }}'
}">
    <form action="{{ route('orders.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        
        <!-- Header Halaman -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-slate-800 font-serif tracking-tight">Formulir Pesanan Baru</h1>
            <p class="text-sm text-slate-500 mt-1">Lengkapi data penanggung jawab dan jenazah/pemesan di bawah ini.</p>
        </div>
        

        <div class="space-y-10">
            
            <!-- BAGIAN 1: DATA PENANGGUNG JAWAB -->
            <div class="bg-white p-8 rounded-xl border border-slate-200 shadow-sm animate-fade-in-up overflow-visible">
                <div class="flex items-center gap-4 mb-8 pb-6 border-b border-slate-100">
                    <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">1. Data Penanggung Jawab</h2>
                        <p class="text-xs text-slate-500">Informasi kontak keluarga yang bertanggung jawab.</p>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
                    <!-- Dropdown Pilihan PJ Terdaftar (Fully Custom Searchable) -->
                    <div class="md:col-span-2 relative" @click.away="pjDropdownOpen = false" @keydown.escape.window="pjDropdownOpen = false">
                        <label class="block text-sm font-bold text-slate-700 mb-1">Pilih Penanggung Jawab Terdaftar</label>
                        
                        <!-- Toggle Button -->
                        <button type="button"
                             @click="pjDropdownOpen = !pjDropdownOpen; if (pjDropdownOpen) { pjVisibleLimit = 80; $nextTick(() => $refs.pjSearchInput?.focus()); }"
                             class="flex justify-between items-center w-full px-4 py-3 border border-[#cdd8d1] rounded-lg bg-white cursor-pointer hover:border-[#274636] focus:outline-none focus:ring-2 focus:ring-[#274636]/25 text-sm transition text-left">
                            <span class="font-semibold text-slate-800 truncate" x-text="pjSelectedName"></span>
                            <svg class="h-4 w-4 text-slate-500 transition-transform duration-150 shrink-0 ml-2" :class="pjDropdownOpen ? 'rotate-180 text-[#274636]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>

                        <!-- Dropdown Panel -->
                        <div x-show="pjDropdownOpen"
                             x-transition
                             class="absolute z-50 mt-1.5 w-full bg-white border border-[#cdd8d1] rounded-xl shadow-2xl overflow-hidden"
                             style="display: none;">
                            
                            <!-- Search Input inside dropdown -->
                            <div class="p-2.5 border-b border-[#dde5df] bg-[#f7f9f7]">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/></svg>
                                    <input type="text"
                                           x-ref="pjSearchInput"
                                           x-model="pjSearchQuery"
                                           @input="pjVisibleLimit = 80"
                                           @click.stop
                                           placeholder="Cari nama atau NIK penanggung jawab..."
                                           class="w-full h-9 pl-8 pr-8 border border-[#cdd8d1] rounded-lg text-xs focus:outline-none focus:ring-1 focus:ring-[#274636] focus:border-[#274636] bg-white">
                                    <button type="button" x-show="pjSearchQuery" @click.stop="pjSearchQuery = ''; pjVisibleLimit = 80; $refs.pjSearchInput?.focus();" class="absolute right-2 top-1/2 -translate-y-1/2 p-0.5 rounded text-slate-400 hover:text-slate-700 cursor-pointer" aria-label="Hapus pencarian">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            </div>

                            <!-- List -->
                            <div class="timgravid-dropdown-list max-h-64 overflow-y-auto divide-y divide-slate-100">
                                <!-- Option Manual Input -->
                                <button type="button" @click="selectCustomer('', '')"
                                     class="w-full text-left px-4 py-2.5 text-xs font-bold text-[#274636] bg-[#f4f8f5] hover:bg-[#e7f0ea] cursor-pointer transition">
                                    + Input Data PJ Baru (Manual)
                                </button>
                                
                                <template x-for="c in filteredCustomers().slice(0, pjVisibleLimit)" :key="c.nik">
                                    <button type="button" @click="selectCustomer(c.nik, c.name)"
                                         :class="customer.nik === c.nik ? 'bg-[#e4efe8] text-[#274636]' : 'text-slate-700 hover:bg-[#f2f6f3]'"
                                         class="w-full text-left px-4 py-2.5 text-sm cursor-pointer transition flex items-center justify-between gap-2">
                                        <span class="min-w-0">
                                            <span class="block font-bold text-slate-800 truncate" x-text="c.name"></span>
                                            <span class="block text-xs text-slate-500 font-mono mt-0.5" x-text="c.nik"></span>
                                        </span>
                                        <svg x-show="customer.nik === c.nik" class="w-4 h-4 text-[#274636] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    </button>
                                </template>

                                <button type="button"
                                    x-show="filteredCustomers().length > pjVisibleLimit"
                                    @click.stop="pjVisibleLimit += 80"
                                    class="w-full px-4 py-2 text-center text-xs font-bold text-[#274636] bg-[#f4f8f5] hover:bg-[#e7f0ea] cursor-pointer transition"
                                    x-text="'Tampilkan 80 lagi (sisa ' + (filteredCustomers().length - pjVisibleLimit) + ')'">
                                </button>

                                <div x-show="filteredCustomers().length === 0" class="px-4 py-5 text-xs text-slate-400 italic text-center">
                                    Data penanggung jawab tidak ditemukan.
                                </div>
                            </div>

                            <div class="px-4 py-1.5 bg-[#f7f9f7] border-t border-[#dde5df] text-[10px] font-semibold text-slate-500"
                                 x-text="'Total ' + filteredCustomers().length + ' penanggung jawab'">
                            </div>
                        </div>

                        <p class="text-xs text-slate-400 mt-1">Pilih dari database jika penanggung jawab sudah pernah terdaftar, atau biarkan kosong untuk input manual.</p>
                    </div>

                    <!-- NIK -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Induk Kependudukan (NIK)</label>
                        <div class="relative">
                            <input type="text" name="pj_nik" required x-ref="nikInput" 
                                   value="{{ old('pj_nik') }}"
                                   @input.debounce.500ms="customer.nik = $event.target.value; checkCustomer()" 
                                   maxlength="16" 
                                   placeholder="Contoh: 3204081234560001" 
                                   class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 bg-slate-50 font-mono transition placeholder-slate-400">
                            <!-- Loading Spinner -->
                            <div x-show="isCheckingNik" class="absolute right-3 top-1/2 -translate-y-1/2 animate-spin rounded-full h-5 w-5 border-b-2 border-slate-600"></div>
                        </div>
                        <p x-show="customerExists" class="text-xs text-green-600 mt-1 font-bold flex items-center gap-1"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Data ditemukan.</p>
                        <p x-show="isNewCustomer && !isCheckingNik" class="text-xs text-blue-600 mt-1 font-bold flex items-center gap-1"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg> Data baru.</p>
                    </div>

                    <!-- Nama -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="pj_name" required x-ref="nameInput" value="{{ old('pj_name') }}" 
                               placeholder="Contoh: Budi Santoso"
                               class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 transition placeholder-slate-400">
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Email</label>
                        <input type="email" name="pj_email" x-ref="emailInput" value="{{ old('pj_email') }}" 
                               placeholder="Contoh: budi@email.com" 
                               class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 transition placeholder-slate-400">
                    </div>

                    <!-- WhatsApp -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nomor WhatsApp</label>
                        <input type="text" name="pj_phone" required x-ref="phoneInput" value="{{ old('pj_phone') }}" 
                               placeholder="Contoh: 081234567890"
                               class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 transition placeholder-slate-400">
                    </div>

                    <!-- Alamat -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Lengkap</label>
                        <textarea name="pj_address" rows="3" required x-ref="addressInput" 
                                  placeholder="Contoh: Jl. Merdeka No. 10, RT 01/RW 02, Bandung"
                                  class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 transition placeholder-slate-400">{{ old('pj_address') }}</textarea>
                    </div>

                    <!-- KONTAK DARURAT (REVISI PDF) -->
                    <div class="md:col-span-2 pt-4 border-t border-dashed border-slate-200 mt-2">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-4">Kontak Darurat (Opsional)</span>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Kontak Darurat</label>
                                <input type="text" name="emergency_name" x-ref="emergencyNameInput" value="{{ old('emergency_name') }}" 
                                       placeholder="Contoh: Siti (Istri)"
                                       class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 transition placeholder-slate-400">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Kontak Darurat</label>
                                <input type="text" name="emergency_phone" x-ref="emergencyPhoneInput" value="{{ old('emergency_phone') }}" 
                                       placeholder="Contoh: 081987654321"
                                       class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 transition placeholder-slate-400">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BAGIAN 2: DATA PEMAKAMAN -->
            <div class="bg-white p-8 rounded-xl border border-slate-200 shadow-sm animate-fade-in-up delay-100" 
                 x-data="{ isDeceased: '{{ old('is_deceased', 'yes') }}' }">
                <div class="flex items-center gap-4 mb-8 pb-6 border-b border-slate-100">
                    <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">2. Data Pemakaman</h2>
                        <p class="text-xs text-slate-500">Pilih status jenazah dan lokasi makam.</p>
                    </div>
                </div>
                
                <!-- PILIHAN STATUS (REVISI PDF: Status Jenazah) -->
                <div class="mb-8 bg-slate-50 p-5 rounded-xl border border-slate-200">
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-3">Status Kondisi Saat Ini</label>
                    <div class="flex flex-col sm:flex-row gap-6">
                        <label class="flex items-center gap-3 cursor-pointer group p-2 hover:bg-white rounded-lg transition">
                            <input type="radio" name="is_deceased" value="yes" x-model="isDeceased" class="w-5 h-5 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                            <div>
                                <span class="font-bold text-slate-700 block group-hover:text-emerald-700 transition">Sudah Meninggal</span>
                                <span class="text-xs text-slate-500 block">Akan segera dimakamkan</span>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 cursor-pointer group p-2 hover:bg-white rounded-lg transition">
                            <input type="radio" name="is_deceased" value="no" x-model="isDeceased" class="w-5 h-5 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                            <div>
                                <span class="font-bold text-slate-700 block group-hover:text-emerald-700 transition">Belum Meninggal</span>
                                <span class="text-xs text-slate-500 block">Booking / Pemesanan Lahan</span>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Calon Jenazah / Pemilik</label>
                        <input type="text" name="deceased_name" required value="{{ old('deceased_name') }}" 
                               placeholder="Contoh: Alm. Bapak Suparman" 
                               class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 transition placeholder-slate-400">
                    </div>
                    
                    <!-- Logic Tgl Makam (REVISI PDF) -->
                    <div x-show="isDeceased === 'yes'" x-transition>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Dimakamkan</label>
                        <input type="date" name="burial_date" value="{{ old('burial_date') }}" class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 transition">
                    </div>
                    <div x-show="isDeceased === 'no'" x-transition>
                        <label class="block text-sm font-medium text-slate-400 mb-1">Tanggal Dimakamkan</label>
                        <input type="text" disabled value="-" class="block w-full px-4 py-3 border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed italic font-medium">
                        <p class="text-xs text-slate-400 mt-1">Tanggal akan diisi saat status diubah menjadi meninggal.</p>
                    </div>

                    <!-- DROPDOWN HUBUNGAN (REVISI PDF) -->
                    <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Hubungan dengan PJ</label>
                            <select name="relationship_type" x-model="relationshipType" data-custom-select data-select-size="lg" required class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 bg-white cursor-pointer">
                                <option value="" disabled selected>-- Pilih Hubungan --</option>
                                <option value="Diri Sendiri">Diri Sendiri</option>
                                <option value="Suami/Istri">Suami / Istri</option>
                                <option value="Orang Tua">Orang Tua (Ayah / Ibu)</option>
                                <option value="Anak">Anak</option>
                                <option value="Saudara Kandung">Saudara Kandung</option>
                                <option value="Kakek/Nenek">Kakek / Nenek</option>
                                <option value="Paman/Bibi">Paman / Bibi</option>
                                <option value="Lainnya">Lainnya (Isi Sendiri)</option>
                            </select>
                        </div>

                        <!-- INPUT LAINNYA (WARNA SUDAH DIPERBAIKI MENJADI PUTIH) -->
                        <div x-show="relationshipType === 'Lainnya'" x-transition>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Sebutkan Hubungan</label>
                            <input type="text" name="relationship_other" x-model="relationshipOther" 
                                   placeholder="Contoh: Sepupu, Keponakan, Rekan Kerja" 
                                   class="block w-full px-4 py-3 border border-slate-300 rounded-lg bg-white focus:ring-slate-500 focus:border-slate-500 transition placeholder-slate-400">
                        </div>
                    </div>
                </div>

                <!-- PETA -->
                <div class="mt-8 pt-6 border-t border-slate-100">
                    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8 items-start">
                        <div class="lg:col-span-1 space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Pilih Lokasi</label>
                                <select id="location-selector" x-model="selectedLocation" data-custom-select data-select-size="lg" @change="fetchBlocks()" class="block w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 bg-white cursor-pointer">
                                    <option value="" disabled>-- Pilih TPU --</option>
                                    @foreach($locations as $location)
                                        <option value="{{ $location->code }}" data-lat="{{ $location->latitude ?? 0 }}" data-lng="{{ $location->longitude ?? 0 }}">{{ $location->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Pilih / Cari Blok Makam</label>
                                <button
                                    type="button"
                                    id="order-block-picker-trigger"
                                    class="w-full h-11 px-3.5 rounded-lg border border-[#cdd8d1] bg-white hover:border-[#274636] focus:outline-none focus:ring-2 focus:ring-[#274636]/25 flex items-center justify-between gap-2 text-xs transition cursor-pointer shadow-xs"
                                    aria-haspopup="listbox"
                                ></button>
                                <input type="hidden" name="block_id" x-model="selectedBlock">
                                <p class="text-[11px] text-slate-400 mt-1">Bisa pilih langsung dari dropdown ini, klik pin di peta, atau klik petak grid.</p>
                            </div>
                            <div class="pt-2 bg-slate-50 p-4 rounded-lg border border-slate-200">
                                <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Legenda Peta</h4>
                                <div class="space-y-3">
                                    <div class="flex items-center"><div class="w-5 h-5 rounded-md mr-2 status-available border border-emerald-300"></div><span class="text-xs font-bold text-emerald-700">Tersedia</span></div>
                                    <div class="flex items-center"><div class="w-5 h-5 rounded-md mr-2 status-reserved border border-amber-300"></div><span class="text-xs font-bold text-amber-700">Milik PJ</span></div>
                                    <div class="flex items-center"><div class="w-5 h-5 rounded-md mr-2 status-occupied border border-slate-300"></div><span class="text-xs font-bold text-slate-500">Terisi</span></div>
                                </div>
                            </div>
                        </div>
                        <div class="lg:col-span-3 space-y-6">
                            <!-- TPU STATS CARDS -->
                            <div x-show="selectedLocation && blocks.length > 0" class="grid grid-cols-3 gap-4" x-transition style="display: none;">
                                <!-- Total -->
                                <div class="bg-slate-100/80 p-3 rounded-lg border border-slate-200 text-center">
                                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Total Blok</span>
                                    <span class="text-xl font-bold text-slate-800" x-text="blocks.length"></span>
                                </div>
                                <!-- Tersedia -->
                                <div class="bg-emerald-50 p-3 rounded-lg border border-emerald-250 text-center">
                                    <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider block">Tersedia</span>
                                    <span class="text-xl font-bold text-emerald-700" x-text="blocks.filter(b => b.map_status === 'available').length"></span>
                                </div>
                                <!-- Terisi / Penuh -->
                                <div class="bg-slate-100 p-3 rounded-lg border border-slate-300 text-center">
                                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Terisi / Penuh</span>
                                    <span class="text-xl font-bold text-slate-700" x-text="blocks.filter(b => b.map_status === 'occupied' || b.map_status === 'owned').length"></span>
                                </div>
                            </div>

                            <!-- Leaflet Drone Map Picker -->
                            <div
                                id="order-map-shell"
                                :class="isMapFullscreen ? 'fixed z-[25] flex flex-col rounded-none border-0 shadow-2xl' : 'rounded-xl border border-[#d5dfd8] shadow-sm'"
                                :style="isMapFullscreen ? mapExpandedStyle : ''"
                                class="bg-white overflow-hidden"
                            >
                                <div class="shrink-0 px-3.5 py-2.5 map-toolbar-surface flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-[#274636]">Peta Drone</span>
                                        <span class="text-slate-500 hidden sm:inline">Klik pin hijau atau biru untuk memilih blok</span>
                                        <span x-show="selectedBlock" x-cloak class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-[#274636] text-white font-mono text-[11px] font-bold">
                                            <span>Terpilih:</span>
                                            <span x-text="selectedBlock"></span>
                                        </span>
                                    </div>
                                    <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 w-full sm:w-auto">
                                        <div class="flex flex-col sm:flex-row sm:items-center gap-2 w-full sm:w-auto">
                                            <div class="map-segmented self-start sm:self-auto shrink-0" role="group" aria-label="Pilih tampilan peta">
                                                <button type="button" @click="setBasemap('satellite')" :class="activeBasemap === 'satellite' ? 'is-active' : ''" class="map-segmented-btn">Satelit</button>
                                                <button type="button" @click="setBasemap('street')" :class="activeBasemap === 'street' ? 'is-active' : ''" class="map-segmented-btn">Jalan</button>
                                            </div>
                                            <label x-show="hasDroneOverlay" class="inline-flex items-center gap-2 h-8 px-2.5 rounded-lg bg-white border border-[#cdd8d1] text-slate-700 w-full sm:w-auto">
                                                <span class="font-semibold text-[#274636] shrink-0">Drone</span>
                                                <input type="range" min="0" max="100" x-model="droneOpacityPercent" @input="setDroneOpacity(droneOpacityPercent / 100)" class="flex-1 sm:flex-none sm:w-20 accent-[#274636] cursor-pointer" />
                                                <span class="font-mono text-[11px] font-bold text-slate-600 w-8 text-right shrink-0" x-text="droneOpacityPercent + '%'"></span>
                                            </label>
                                        </div>
                                        <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto">
                                            <button type="button" @click="fitDroneBounds()" class="inline-flex items-center justify-center gap-1.5 h-8 px-2.5 rounded-lg bg-white border border-[#cdd8d1] text-[#274636] hover:bg-[#edf3ef] font-semibold transition cursor-pointer">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3" stroke-width="2"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2v3m0 14v3M2 12h3m14 0h3"/></svg>
                                                <span>Fokus Area</span>
                                            </button>
                                            <button
                                                type="button"
                                                @click="toggleMapFullscreen()"
                                                :class="isMapFullscreen ? 'bg-[#274636] border-[#274636] text-white hover:bg-[#1e372a]' : 'bg-white border-[#cdd8d1] text-[#274636] hover:bg-[#edf3ef]'"
                                                class="inline-flex items-center justify-center gap-1.5 h-8 px-2.5 rounded-lg border font-semibold transition cursor-pointer"
                                            >
                                                <svg x-show="!isMapFullscreen" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4"/></svg>
                                                <svg x-show="isMapFullscreen" x-cloak class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/></svg>
                                                <span x-text="isMapFullscreen ? 'Kecilkan (Esc)' : 'Perluas Peta'"></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div x-show="selectedLocation && blocks.length > 0 && !blocks.some(b => b.latitude !== null && b.longitude !== null)" x-cloak class="shrink-0 px-3.5 py-2 bg-amber-50/90 border-b border-amber-200/80 text-[11px] text-amber-900 font-medium">
                                    Belum ada pin blok yang dipetakan di lokasi ini. Silakan pilih blok dari daftar grid di bawah.
                                </div>
                                <div id="leaflet-map" :class="isMapFullscreen ? 'flex-1 min-h-0' : 'h-[380px]'" class="w-full z-10"></div>
                            </div>

                            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
                                <div x-show="selectedLocation && blocks.length > 0" class="px-3.5 py-2.5 border-b border-[#dde5df] map-toolbar-surface flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                    <input type="text" x-model="blockSearch" placeholder="Cari kode blok..." class="w-full sm:w-60 h-8 rounded-lg border border-[#cdd8d1] bg-white px-3 text-xs text-slate-700 placeholder-slate-400 focus:border-[#274636] focus:ring-1 focus:ring-[#274636]" />
                                    <select x-model="blockFilter" data-custom-select data-select-size="sm" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 cursor-pointer">
                                        <option value="all">Semua Status</option>
                                        <option value="available" data-dot-color="#10b981">Tersedia</option>
                                        <option value="owned" data-dot-color="#2563eb">Milik PJ (Tumpuk)</option>
                                        <option value="occupied" data-dot-color="#64748b">Terisi</option>
                                    </select>
                                </div>
                                <div class="relative max-h-[400px] overflow-y-auto p-1">
                                    <div x-show="isLoading" class="absolute inset-0 flex flex-col items-center justify-center bg-white/80 backdrop-blur-sm z-20 rounded-xl"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-slate-600"></div><p class="mt-3 text-sm text-slate-500 font-bold">Memuat peta...</p></div>
                                    <div id="map-container" class="map-grid-container h-full">
                                        <template x-if="!isLoading && blocks.length === 0"><div class="col-span-full flex flex-col items-center justify-center py-20 text-slate-400"><p>Pilih lokasi untuk menampilkan peta.</p></div></template>
                                        <template x-if="!isLoading && blocks.length > 0 && filteredBlocks().length === 0"><div class="col-span-full flex flex-col items-center justify-center py-12 text-sm text-slate-400"><p>Tidak ada blok yang cocok dengan pencarian.</p></div></template>
                                        <template x-for="block in filteredBlocks()" :key="block.id">
                                            <button type="button"
                                                 @click="block.is_clickable ? selectBlock(block.id) : null"
                                                 :disabled="!block.is_clickable"
                                                 :class="{ 'status-available': block.map_status === 'available', 'status-reserved': block.map_status === 'owned', 'status-occupied': block.map_status === 'occupied', 'status-selected ring-2 ring-[#B48F58] z-10 shadow-md': selectedBlock === block.id, 'cursor-pointer': block.is_clickable, 'cursor-not-allowed opacity-60': !block.is_clickable }"
                                                 class="map-block relative"
                                                 :title="block.id + (block.latitude && block.longitude ? ' (Sudah di-pin di peta)' : '')">
                                                 <span x-show="block.latitude && block.longitude" class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-emerald-600 ring-2 ring-white"></span>
                                                 <span class="w-full truncate text-center" x-text="block.id"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- BAGIAN 3: RINCIAN BIAYA & MASA BERLAKU -->
            <div class="bg-white p-8 rounded-xl border border-slate-200 shadow-sm animate-fade-in-up delay-150">
                <div class="flex items-center gap-4 mb-8 pb-6 border-b border-slate-100">
                    <div class="w-12 h-12 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">3. Rincian Biaya & Masa Berlaku</h2>
                        <p class="text-xs text-slate-500">Tentukan nominal biaya, tanggal jatuh tempo, dan masa berlaku masing-masing iuran.</p>
                    </div>
                </div>

                <div class="space-y-6">
                    <!-- Biaya Pemesanan -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 p-4 bg-slate-50 rounded-xl border border-slate-200">
                        <div class="col-span-full font-bold text-sm text-slate-700">A. Biaya Pemesanan Lahan</div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Nominal Biaya (Rp)</label>
                            <input type="number" name="booking_amount" value="{{ old('booking_amount', $defaultPemesananFee) }}" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Jatuh Tempo Tagihan</label>
                            <input type="date" name="booking_due_date" value="{{ old('booking_due_date', now()->addDays(7)->format('Y-m-d')) }}" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Masa Berlaku Pemesanan</label>
                            <input type="date" name="booking_expired_at" value="{{ old('booking_expired_at', now()->addYear()->format('Y-m-d')) }}" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 bg-white">
                        </div>
                    </div>

                    <!-- Biaya Pemakaman (Hanya jika isDeceased === 'yes') -->
                    <div x-show="isDeceased === 'yes'" x-transition class="grid grid-cols-1 md:grid-cols-2 gap-6 p-4 bg-slate-50 rounded-xl border border-slate-200">
                        <div class="col-span-full font-bold text-sm text-slate-700">B. Biaya Pelaksanaan Pemakaman</div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Nominal Biaya (Rp)</label>
                            <input type="number" name="burial_amount" value="{{ old('burial_amount', $defaultPemakamanFee) }}" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Jatuh Tempo Tagihan</label>
                            <input type="date" name="burial_due_date" value="{{ old('burial_due_date', now()->addDays(7)->format('Y-m-d')) }}" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 bg-white">
                        </div>
                    </div>

                    <!-- Biaya Pengelolaan -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 p-4 bg-slate-50 rounded-xl border border-slate-200">
                        <div class="col-span-full font-bold text-sm text-slate-700">C. Biaya Pengelolaan Makam (Iuran)</div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Nominal Biaya (Rp)</label>
                            <input type="number" name="maintenance_amount" value="{{ old('maintenance_amount', $defaultPengelolaanFee) }}" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Jatuh Tempo Tagihan</label>
                            <input type="date" name="maintenance_due_date" value="{{ old('maintenance_due_date', now()->addDays(30)->format('Y-m-d')) }}" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Masa Berlaku Pengelolaan</label>
                            <input type="date" name="maintenance_expired_at" value="{{ old('maintenance_expired_at', now()->addYears(4)->format('Y-m-d')) }}" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-500 bg-white">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- BAGIAN 4: PEMBAYARAN -->
            <div class="bg-white p-8 rounded-xl border border-slate-200 shadow-sm animate-fade-in-up delay-200" 
                 x-data="{ paymentValue: '0', get showProof() { return Number(this.paymentValue) > 0; } }">
                <div class="flex items-center gap-4 mb-8 pb-6 border-b border-slate-100">
                    <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div><h2 class="text-xl font-bold text-slate-800">4. Pembayaran Awal (Opsional)</h2><p class="text-xs text-slate-500">Jika pelanggan membayar tunai saat pendaftaran.</p></div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
                    <div class="max-w-sm">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah Bayar Tunai</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-500 font-bold">Rp</div>
                            <input type="text" 
                                   x-init="new Cleave($el, { 
                                       numeral: true, 
                                       numeralThousandsGroupStyle: 'thousand',
                                       delimiter: '.', 
                                       numeralDecimalMark: ',',
                                       numeralPositiveOnly: true 
                                   })" 
                                   @input="paymentValue = $event.target.value.replace(/\./g, '')"
                                   placeholder="0"
                                   class="block w-full pl-10 pr-4 py-3 border border-slate-300 rounded-lg bg-slate-50 font-bold text-lg focus:ring-amber-500 placeholder-slate-400">
                            <input type="hidden" name="initial_payment" :value="paymentValue">
                        </div>
                        <p class="text-xs text-slate-500 mt-2">Biarkan 0 jika belum ada. Tagihan akan otomatis dibuat.</p>
                    </div>
                    <div id="proof-upload-container" class="transition-opacity duration-300" :class="{ 'opacity-100': showProof, 'opacity-40 pointer-events-none': !showProof }">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Unggah Bukti <span class="text-red-500" x-show="showProof">* (Wajib)</span></label>
                        <label class="flex justify-center px-6 pt-5 pb-6 border-2 border-slate-300 border-dashed rounded-lg cursor-pointer hover:bg-slate-50 transition group">
                            <div class="space-y-1 text-center">
                                <svg class="mx-auto h-12 w-12 text-slate-400 group-hover:text-slate-600 transition" stroke="currentColor" fill="none" viewBox="0 0 48 48"><path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                <p class="text-sm text-slate-600 font-medium">Klik untuk pilih file</p>
                                <p id="file-name-preview" class="text-xs text-slate-500">PNG, JPG (Max 2MB)</p>
                            </div>
                            <input type="file" id="proof_file" name="proof_file" accept="image/png, image/jpeg, image/jpg" class="sr-only" :disabled="!showProof">
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-4 mt-10 pt-6 border-t border-slate-200 pb-10">
            <a href="{{ route('orders.index') }}" class="px-6 py-3 rounded-xl text-sm font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">Batal</a>
            <button type="submit" data-confirm="Apakah Anda yakin data pemesanan makam sudah benar?" data-confirm-title="Konfirmasi Pemesanan Makam" class="px-8 py-3 rounded-xl text-sm font-bold text-white bg-slate-800 hover:bg-slate-900 transition shadow-lg transform hover:-translate-y-0.5">
                Buat Pesanan
            </button>
        </div>
    </form>
</div>

<!-- SCRIPT JS LOGIKA -->
<script>
    const orderMapCtx = {
        map: null,
        baseLayers: null,
        currentBaseLayer: null,
        blockLayer: null,
        landmarkLayer: null,
        droneOverlay: null,
        currentMarker: null,
        currentCircle: null,
        activeBounds: null,
        blockDropdown: null,
        locationsMeta: @json($locationsMapMeta),
    };

    function orderForm() {
        return {
            hasDroneOverlay: false,
            isMapFullscreen: false,
            mapExpandedStyle: '',
            activeBasemap: 'satellite',
            droneOpacityPercent: 95,
            customer: { nik: '{{ old("pj_nik", "") }}' },
            isCheckingNik: false, customerExists: false, isNewCustomer: false, isLoading: false,
            selectedLocation: '{{ $locations->first()->code ?? "" }}', selectedBlock: '{{ old("block_id", "") }}', blocks: [],
            customerHasGrave: false,
            leafletMap: null,
            currentMarker: null,
            currentCircle: null,

            // Searchable Dropdown Properties
            customersList: @json($customers->map(fn($c) => ['name' => $c->name, 'nik' => $c->nik])),
            pjDropdownOpen: false,
            pjSearchQuery: '',
            pjVisibleLimit: 80,
            pjSelectedName: '-- Input Data PJ Baru (Manual) --',
            blockSearch: '',
            blockFilter: 'all',
            filteredBlocks() {
                const term = (this.blockSearch || '').trim().toLowerCase();
                return this.blocks.filter(b => {
                    if (this.blockFilter !== 'all' && b.map_status !== this.blockFilter) return false;
                    if (term && !String(b.id).toLowerCase().includes(term) && !String(b.zone || '').toLowerCase().includes(term)) return false;
                    return true;
                });
            },

            filteredCustomers() {
                if (!this.pjSearchQuery) return this.customersList;
                const q = this.pjSearchQuery.toLowerCase();
                return this.customersList.filter(c => 
                    c.name.toLowerCase().includes(q) || 
                    c.nik.includes(q)
                );
            },

            selectCustomer(nik, name) {
                this.pjSelectedName = name ? `${name} (${nik})` : '-- Input Data PJ Baru (Manual) --';
                this.pjDropdownOpen = false;
                this.pjSearchQuery = '';
                this.selectExistingCustomer(nik);
            },

            init() { 
                this.$watch('customer.nik', (value) => {
                    if (!value) {
                        this.pjSelectedName = '-- Input Data PJ Baru (Manual) --';
                    } else {
                        const found = this.customersList.find(c => c.nik === value);
                        this.pjSelectedName = found ? `${found.name} (${found.nik})` : '-- Input Data PJ Baru (Manual) --';
                    }
                });

                // Set initial name if any
                const initNik = '{{ old("pj_nik") }}';
                if (initNik) {
                    const found = this.customersList.find(c => c.nik === initNik);
                    if (found) this.pjSelectedName = `${found.name} (${found.nik})`;
                } 
                let hasOldName = '{{ old("pj_name") }}' !== '';
                if (this.$refs.nikInput.value.length === 16) { 
                    this.customer.nik = this.$refs.nikInput.value; 
                    this.checkCustomer(!hasOldName); 
                }

                // Initialize Leaflet Map
                let defaultCenter = [-6.9255, 107.6033];
                const selectEl = document.getElementById('location-selector');
                if (selectEl && selectEl.selectedIndex >= 0) {
                    const selectedOption = selectEl.options[selectEl.selectedIndex];
                    if (selectedOption) {
                        const lat = parseFloat(selectedOption.getAttribute('data-lat'));
                        const lng = parseFloat(selectedOption.getAttribute('data-lng'));
                        if (!isNaN(lat) && !isNaN(lng)) {
                            defaultCenter = [lat, lng];
                        }
                    }
                }

                try {
                    orderMapCtx.map = L.map('leaflet-map', { center: defaultCenter, zoom: 20, maxZoom: 24, zoomSnap: 0.25, zoomDelta: 0.5 });
                    orderMapCtx.baseLayers = {
                        satellite: L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', {
                            maxZoom: 24,
                            maxNativeZoom: 21,
                            attribution: '© Google Satellite'
                        }),
                        street: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 24,
                            maxNativeZoom: 19,
                            attribution: '© OpenStreetMap contributors'
                        })
                    };
                    orderMapCtx.currentBaseLayer = orderMapCtx.baseLayers.satellite.addTo(orderMapCtx.map);
                    orderMapCtx.blockLayer = L.layerGroup().addTo(orderMapCtx.map);
                    orderMapCtx.landmarkLayer = L.layerGroup().addTo(orderMapCtx.map);
                    orderMapCtx.droneOverlay = null;
                    orderMapCtx.activeBounds = null;
                    
                    this.updateGISMap();
                } catch(e) {
                    console.error("Failed to initialize Leaflet map:", e);
                }

                const blockTrigger = document.getElementById('order-block-picker-trigger');
                if (blockTrigger && typeof window.createSearchableDropdown === 'function') {
                    orderMapCtx.blockDropdown = window.createSearchableDropdown({
                        triggerEl: blockTrigger,
                        placeholder: 'Pilih atau cari kode blok...',
                        searchPlaceholder: 'Cari kode blok atau zona...',
                        emptyText: 'Tidak ada blok yang tersedia.',
                        minWidth: 300,
                        tabs: [
                            { id: 'all', label: 'Semua', predicate: () => true },
                            { id: 'available', label: 'Tersedia', predicate: (item) => item.mapStatus === 'available' },
                            { id: 'owned', label: 'Milik PJ', predicate: (item) => item.mapStatus === 'owned' },
                            { id: 'pinned', label: 'Ter-pin', predicate: (item) => item.isPinned },
                        ],
                        onSelect: (item) => {
                            this.selectBlock(item.value);
                        },
                    });
                }

                if (this.selectedLocation) this.fetchBlocks();

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && this.isMapFullscreen && !window.Swal?.isVisible() && !document.querySelector('.timgravid-dropdown-popover')) {
                        this.toggleMapFullscreen(false);
                    }
                });

                window.addEventListener('resize', () => {
                    if (this.isMapFullscreen) {
                        this.updateExpandedMapBounds();
                        if (orderMapCtx.map) requestAnimationFrame(() => orderMapCtx.map.invalidateSize());
                    }
                });
            },

            updateExpandedMapBounds() {
                const header = document.querySelector('header');
                const sidebar = document.querySelector('aside');
                const top = header ? Math.max(0, Math.round(header.getBoundingClientRect().bottom)) : 0;
                const left = window.innerWidth >= 1024 && sidebar
                    ? Math.max(0, Math.round(sidebar.getBoundingClientRect().right))
                    : 0;
                this.mapExpandedStyle = `top:${top}px;left:${left}px;right:0;bottom:0;`;
            },

            toggleMapFullscreen(forceState = null) {
                const next = typeof forceState === 'boolean' ? forceState : !this.isMapFullscreen;
                if (this.isMapFullscreen === next) return;
                if (next) this.updateExpandedMapBounds();
                this.isMapFullscreen = next;
                document.body.style.overflow = next ? 'hidden' : '';
                if (orderMapCtx.map) {
                    requestAnimationFrame(() => orderMapCtx.map.invalidateSize());
                    setTimeout(() => orderMapCtx.map.invalidateSize(), 160);
                }
            },

            setBasemap(type) {
                if (!orderMapCtx.map || !orderMapCtx.baseLayers) return;
                this.activeBasemap = type;
                if (orderMapCtx.currentBaseLayer) orderMapCtx.map.removeLayer(orderMapCtx.currentBaseLayer);
                orderMapCtx.currentBaseLayer = type === 'street' ? orderMapCtx.baseLayers.street : orderMapCtx.baseLayers.satellite;
                orderMapCtx.currentBaseLayer.addTo(orderMapCtx.map);
            },

            setDroneOpacity(val) {
                if (orderMapCtx.droneOverlay) {
                    orderMapCtx.droneOverlay.setOpacity(val);
                }
            },

            fitDroneBounds() {
                if (!orderMapCtx.map) return;
                if (orderMapCtx.activeBounds) {
                    orderMapCtx.map.fitBounds(orderMapCtx.activeBounds, { padding: [28, 28], maxZoom: 23 });
                } else {
                    const meta = orderMapCtx.locationsMeta?.[this.selectedLocation];
                    if (meta?.latitude && meta?.longitude) {
                        orderMapCtx.map.setView([meta.latitude, meta.longitude], 18);
                    }
                }
            },
            
            updateGISMap() {
                if (!orderMapCtx.map) return;
                const meta = orderMapCtx.locationsMeta?.[this.selectedLocation];
                if (!meta) return;

                if (orderMapCtx.droneOverlay) { orderMapCtx.map.removeLayer(orderMapCtx.droneOverlay); orderMapCtx.droneOverlay = null; }
                if (orderMapCtx.currentMarker) { orderMapCtx.map.removeLayer(orderMapCtx.currentMarker); orderMapCtx.currentMarker = null; }
                if (orderMapCtx.currentCircle) { orderMapCtx.map.removeLayer(orderMapCtx.currentCircle); orderMapCtx.currentCircle = null; }
                if (orderMapCtx.landmarkLayer) orderMapCtx.landmarkLayer.clearLayers();

                orderMapCtx.activeBounds = Array.isArray(meta.map_bounds) ? meta.map_bounds : null;

                if (meta.map_type === 'overlay' && meta.map_image_url && orderMapCtx.activeBounds) {
                    const defaultOpacity = meta.map_default_opacity ?? 0.95;
                    this.hasDroneOverlay = true;
                    this.droneOpacityPercent = Math.round(defaultOpacity * 100);
                    orderMapCtx.droneOverlay = L.imageOverlay(meta.map_image_url, orderMapCtx.activeBounds, {
                        opacity: defaultOpacity,
                        interactive: false,
                        zIndex: 200
                    }).addTo(orderMapCtx.map);
                    orderMapCtx.map.fitBounds(orderMapCtx.activeBounds, { padding: [28, 28], maxZoom: 23 });
                } else if (meta.latitude && meta.longitude) {
                    this.hasDroneOverlay = false;
                    const latLng = [meta.latitude, meta.longitude];
                    orderMapCtx.map.setView(latLng, 17);
                    orderMapCtx.currentMarker = L.marker(latLng).addTo(orderMapCtx.map)
                        .bindPopup(`<b>TPU ${meta.name}</b>`);
                    orderMapCtx.currentCircle = L.circle(latLng, { color: '#3D614C', fillColor: '#3D614C', fillOpacity: 0.15, radius: 80 }).addTo(orderMapCtx.map);
                } else {
                    this.hasDroneOverlay = false;
                }

                const lmBg = { entrance: '#274636', parking: '#334155', mosque: '#8b6a33', office: '#8b6a33', pathway: '#334155', landmark: '#8b6a33' };
                (meta.landmarks || []).forEach(lm => {
                    const icon = L.divIcon({
                        className: 'timgravid-landmark-pin',
                        html: `<div style="display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:7px;background:${lmBg[lm.type] || '#8b6a33'};color:#fff;border:1.5px solid #fff;font-size:10px;font-weight:700;white-space:nowrap;box-shadow:0 3px 8px rgba(0,0,0,0.3);">${lm.name}</div>`,
                        iconSize: null,
                        iconAnchor: [42, 12]
                    });
                    L.marker([lm.latitude, lm.longitude], { icon, zIndexOffset: 500 }).addTo(orderMapCtx.landmarkLayer);
                });

                setTimeout(() => { orderMapCtx.map.invalidateSize(); }, 200);
            },

            renderOrderBlockPins() {
                if (!orderMapCtx.map || !orderMapCtx.blockLayer) return;
                orderMapCtx.blockLayer.clearLayers();
                const colors = {
                    available: { bg: '#10b981', border: '#065f46' },
                    owned: { bg: '#3b82f6', border: '#1d4ed8' },
                    occupied: { bg: '#64748b', border: '#334155' }
                };
                this.blocks.forEach(block => {
                    if (block.latitude === null || block.longitude === null) return;
                    const style = colors[block.map_status] || colors.occupied;
                    const isSelected = this.selectedBlock === block.id;
                    const ring = isSelected ? 'box-shadow:0 0 0 3px #fff, 0 0 0 6px #274636;' : 'box-shadow:0 2px 5px rgba(0,0,0,0.35);';
                    const cursor = block.is_clickable ? 'cursor:pointer;' : 'cursor:not-allowed;opacity:0.6;';
                    const icon = L.divIcon({
                        className: 'timgravid-block-pin',
                        html: `<div style="display:inline-flex;align-items:center;justify-content:center;padding:2px 6px;border-radius:8px;background:${style.bg};color:#fff;border:2px solid ${style.border};font-size:10px;font-weight:800;white-space:nowrap;${ring}${cursor}">${block.id}</div>`,
                        iconSize: null,
                        iconAnchor: [24, 11]
                    });
                    const marker = L.marker([block.latitude, block.longitude], { icon, zIndexOffset: isSelected ? 700 : 300 }).addTo(orderMapCtx.blockLayer);
                    marker.bindTooltip(`${block.id} (${block.map_status === 'available' ? 'Tersedia' : (block.map_status === 'owned' ? 'Milik PJ' : 'Terisi')})`, { direction: 'top', offset: [0, -10] });
                    if (block.is_clickable) {
                        marker.on('click', () => this.selectBlock(block.id));
                    }
                });
            },
            
            checkCustomer(resetFields = true) {
                if (this.customer.nik.length !== 16) { this.isNewCustomer = false; return; }
                this.isCheckingNik = true;
                
                fetch(`{{ route('orders.api.check_customer') }}?nik=${this.customer.nik}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data && (data.id || data.name)) {
                            if (resetFields) {
                                this.$refs.nameInput.value = data.name; 
                                this.$refs.phoneInput.value = data.phone_number;
                                this.$refs.emailInput.value = data.email || ''; 
                                this.$refs.addressInput.value = data.address;
                                this.$refs.emergencyNameInput.value = data.emergency_contact_name || ''; 
                                this.$refs.emergencyPhoneInput.value = data.emergency_contact_phone || '';
                            }
                            this.customerExists = true; this.isNewCustomer = false;
                        } else {
                            if (resetFields) this.clearFields();
                            this.customerExists = false; this.isNewCustomer = true;
                        }
                        this.isCheckingNik = false; this.fetchBlocks();
                    });
            },
            
            clearFields() { 
                this.$refs.nameInput.value = ''; this.$refs.phoneInput.value = ''; 
                this.$refs.emailInput.value = ''; this.$refs.addressInput.value = ''; 
                this.$refs.emergencyNameInput.value = ''; this.$refs.emergencyPhoneInput.value = ''; 
            },

            selectExistingCustomer(nik) {
                if (!nik) {
                    this.customer.nik = '';
                    this.$refs.nikInput.value = '';
                    this.clearFields();
                    this.customerExists = false;
                    this.isNewCustomer = false;
                    this.fetchBlocks();
                } else {
                    this.customer.nik = nik;
                    this.$refs.nikInput.value = nik;
                    this.checkCustomer(true);
                }
            },
            
            fetchBlocks() {
                this.isLoading = true; this.blocks = []; this.selectedBlock = ''; this.customerHasGrave = false;
                orderMapCtx.blockDropdown?.setItems([]);
                orderMapCtx.blockDropdown?.setValue('');
                
                this.updateGISMap();

                fetch(`{{ route('orders.api.blocks') }}?location=${this.selectedLocation}&customer_nik=${this.customer.nik}`)
                    .then(res => res.json())
                    .then(data => { 
                        this.blocks = data; 
                        if (data.some(block => block.map_status === 'owned')) { this.customerHasGrave = true; }
                        if (orderMapCtx.blockDropdown) {
                            const selectable = data
                                .filter(b => b.is_clickable)
                                .map(b => {
                                    const isPinned = b.latitude !== null && b.longitude !== null;
                                    const isOwned = b.map_status === 'owned';
                                    return {
                                        value: b.id,
                                        label: b.id,
                                        subtitle: (isOwned ? 'Milik PJ (Bisa Tumpuk)' : 'Tersedia') + (b.zone ? ` · Zona ${b.zone}` : ''),
                                        dotColor: isOwned ? '#2563eb' : '#10b981',
                                        badge: isPinned ? 'Ter-pin' : null,
                                        badgeClass: 'bg-[#e3f1e8] text-[#274636]',
                                        mapStatus: b.map_status,
                                        isPinned,
                                        searchText: `${b.id} ${b.zone || ''} ${isOwned ? 'milik pj tumpuk' : 'tersedia'}`,
                                    };
                                });
                            orderMapCtx.blockDropdown.setItems(selectable);
                            orderMapCtx.blockDropdown.setValue(this.selectedBlock || '');
                        }
                        this.renderOrderBlockPins();
                        this.isLoading = false; 
                    });
            },
            
            selectBlock(blockId) {
                this.selectedBlock = blockId;
                orderMapCtx.blockDropdown?.setValue(blockId);
                this.renderOrderBlockPins();
                const picked = this.blocks.find(b => b.id === blockId);
                if (picked && picked.latitude !== null && picked.longitude !== null && orderMapCtx.map) {
                    orderMapCtx.map.setView([picked.latitude, picked.longitude], 22.5, { animate: true });
                }
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.getElementById('proof_file');
        const fileNamePreview = document.getElementById('file-name-preview');
        if (fileInput) {
            fileInput.addEventListener('change', function() {
                if(this.files.length > 0) {
                    const file = this.files[0];
                    const fileName = file.name;
                    const fileExtension = fileName.split('.').pop().toLowerCase();
                    const allowedExtensions = ['png', 'jpg', 'jpeg'];
                    
                    if (!allowedExtensions.includes(fileExtension)) {
                        this.value = '';
                        fileNamePreview.textContent = 'PNG, JPG (Max 2MB)';
                        fileNamePreview.classList.remove('font-bold', 'text-emerald-600');
                        Swal.fire({
                            title: 'Format Berkas Salah!',
                            text: 'Berkas yang dipilih harus berupa file gambar dengan format .png, .jpg, atau .jpeg.',
                            icon: 'warning',
                            confirmButtonText: 'Paham'
                        });
                        return;
                    }
                    
                    fileNamePreview.textContent = this.files[0].name;
                    fileNamePreview.classList.add('font-bold', 'text-emerald-600');
                } else {
                    fileNamePreview.textContent = 'PNG, JPG (Max 2MB)';
                    fileNamePreview.classList.remove('font-bold', 'text-emerald-600');
                }
            });
        }
    });
</script>
@endsection