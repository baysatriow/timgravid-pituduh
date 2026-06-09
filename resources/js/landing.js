document.addEventListener('DOMContentLoaded', function() {
    
    // --- 1. LOGIKA PETA INTERAKTIF & GIS LEAFLET ---
    const locationSelect = document.getElementById('location-select');
    const mapContainer = document.getElementById('map-container');
    const loadingOverlay = document.getElementById('map-loading');
    const mapDiv = document.getElementById('leaflet-map');

    if(locationSelect && mapContainer && mapDiv) {
        
        // Initialize Leaflet Map dynamically
        let defaultCenter = [-6.9255, 107.6033]; // Fallback to KA
        const selectedOption = locationSelect.options[locationSelect.selectedIndex];
        if (selectedOption) {
            const lat = parseFloat(selectedOption.getAttribute('data-lat'));
            const lng = parseFloat(selectedOption.getAttribute('data-lng'));
            if (!isNaN(lat) && !isNaN(lng)) {
                defaultCenter = [lat, lng];
            }
        }

        const map = L.map('leaflet-map').setView(defaultCenter, 16);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        let currentMarker = null;
        let currentCircle = null;

        function updateGISMap(locationCode) {
            const activeOption = locationSelect.options[locationSelect.selectedIndex];
            if (!activeOption) return;

            const lat = parseFloat(activeOption.getAttribute('data-lat'));
            const lng = parseFloat(activeOption.getAttribute('data-lng'));

            if (!isNaN(lat) && !isNaN(lng) && map) {
                const latLng = [lat, lng];
                map.flyTo(latLng, 16);
                
                if (currentMarker) map.removeLayer(currentMarker);
                if (currentCircle) map.removeLayer(currentCircle);
                
                const tpuName = activeOption.text || 'Makam';

                currentMarker = L.marker(latLng).addTo(map)
                    .bindPopup(`<b>TPU ${tpuName}</b><br>Batas estimasi wilayah makam.`)
                    .openPopup();
                
                currentCircle = L.circle(latLng, {
                    color: '#3D614C',
                    fillColor: '#3D614C',
                    fillOpacity: 0.15,
                    radius: 120
                }).addTo(map);
            }
        }

        function loadMapData(locationCode) {
            if(loadingOverlay) loadingOverlay.classList.remove('hidden');
            mapContainer.innerHTML = ''; 

            // Update Leaflet Map Position
            updateGISMap(locationCode);

            fetch(`/api/block-status?location=${locationCode}`)
                .then(response => response.json())
                .then(data => {
                    // Update stats
                    const total = data.length;
                    const available = data.filter(b => b.status === 'available').length;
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

                    renderMap(data);
                })
                .catch(error => {
                    console.error('Error:', error);
                    mapContainer.innerHTML = '<p class="col-span-full text-center py-10">Gagal memuat data.</p>';
                })
                .finally(() => {
                    if(loadingOverlay) loadingOverlay.classList.add('hidden');
                });
        }

        function renderMap(blocks) {
            if(blocks.length === 0) {
                mapContainer.innerHTML = '<p class="col-span-full text-center py-20 text-gray-400">Belum ada data blok.</p>';
                return;
            }

            blocks.forEach(block => {
                const el = document.createElement('div');
                el.className = `
                    aspect-[1.3/1] flex flex-col items-center justify-content-center 
                    border-2 rounded-t-[50px] rounded-b-md 
                    text-[10px] font-bold cursor-default transition-all duration-300
                    hover:scale-105 hover:shadow-lg relative bg-white
                    flex items-center justify-center
                `;

                if (block.status === 'available') {
                    el.classList.add('bg-[#ecfdf5]', 'border-[#34d399]', 'text-[#065f46]'); 
                    el.title = "Tersedia";
                } else if (block.status === 'reserved') {
                    el.classList.add('bg-[#fffbeb]', 'border-[#fbbf24]', 'text-[#b45309]');
                    el.title = "Dipesan";
                } else {
                    el.classList.add('bg-[#f1f5f9]', 'border-[#cbd5e1]', 'text-[#64748b]');
                    el.title = "Terisi";
                }

                el.innerText = block.id; 
                mapContainer.appendChild(el);
            });
        }

        locationSelect.addEventListener('change', (e) => loadMapData(e.target.value));

        if(locationSelect.value) {
            loadMapData(locationSelect.value);
        }
    }

    // --- 2. SMOOTH SCROLL ---
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const targetEl = document.querySelector(this.getAttribute('href'));
            if (targetEl) {
                targetEl.scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });
});