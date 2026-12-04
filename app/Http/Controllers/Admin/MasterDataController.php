<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GraveBlock;
use App\Models\HistoricalArticle;
use App\Models\Location;
use App\Models\LocationLandmark;
use App\Models\ArticleCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class MasterDataController extends Controller
{
    // =====================================================================
    // 1. MANAJEMEN BLOK MAKAM (PETA GRID)
    // =====================================================================

    /**
     * Menampilkan Peta Blok berdasarkan Lokasi
     */
    public function blockIndex(Request $request)
    {
        $locations = Location::orderBy('name')->get();
        $selectedLocationCode = $request->query('location', $locations->first()->code ?? null);
        $selectedLocation = $selectedLocationCode
            ? Location::with(['landmarks' => fn ($q) => $q->orderBy('type')->orderBy('name')])->find($selectedLocationCode)
            : null;
        
        $blocks = [];
        if ($selectedLocationCode) {
            $blocks = GraveBlock::where('location_code', $selectedLocationCode)
                // Load relasi order yang aktif untuk tombol detail
                ->with(['orders' => function($q) {
                    $q->where('status', 'active')->with('customer');
                }])
                ->orderBy('id', 'asc')
                ->get();
        }

        return view('admin.master.blocks.index', compact('locations', 'selectedLocationCode', 'selectedLocation', 'blocks'));
    }

    /**
     * Menambah Blok Baru Secara Manual
     */
    public function blockStore(Request $request)
    {
        $request->validate([
            'id' => 'required|unique:grave_blocks,id|max:10', // ID harus unik (misal: DK-999)
            'location_code' => 'required|exists:locations,code',
        ]);

        $block = GraveBlock::create([
            'id' => strtoupper($request->id), // Paksa huruf besar
            'location_code' => $request->location_code,
            'status' => 'available', // Default status: Tersedia
            'last_burial_date' => null
        ]);

        \App\Models\ActivityLog::log('BLOCK_CREATE', "Created block " . strtoupper($request->id) . " at TPU {$request->location_code}.");

        return back()->with('success', 'Blok makam baru berhasil ditambahkan.');
    }

    /**
     * Update Status Blok (Tersedia / Terisi / Reserved)
     */
    public function blockUpdate(Request $request, GraveBlock $block)
    {
        $request->validate([
            'status' => 'required|in:available,occupied_1,occupied_2,occupied_3,reserved',
        ]);

        $block->update([
            'status' => $request->status
        ]);

        \App\Models\ActivityLog::log('BLOCK_STATUS_UPDATE', "Updated status of block {$block->id} to '" . strtoupper($request->status) . "'.");

        return back()->with('success', 'Status blok berhasil diperbarui.');
    }

    /**
     * Hapus Blok Makam
     */
    public function blockDestroy(GraveBlock $block)
    {
        try {
            // Blok hanya bisa dihapus jika tidak terikat relasi (optional, tergantung setting database)
            \App\Models\ActivityLog::log('BLOCK_DELETE', "Deleted block {$block->id}.");
            $block->delete();
            return back()->with('success', 'Blok makam berhasil dihapus.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Gagal menghapus blok. Pastikan blok ini tidak sedang digunakan dalam pesanan.']);
        }
    }

    /**
     * Update Koordinat TPU (Latitude & Longitude)
     */
    public function updateLocationCoordinates(Request $request, Location $location)
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $location->update([
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        \App\Models\ActivityLog::log('COORDINATE_UPDATE', "Updated coordinates for TPU {$location->name} (Lat: {$request->latitude}, Lng: {$request->longitude}).");

        return back()->with('success', 'Koordinat lokasi ' . $location->name . ' berhasil diperbarui.');
    }

    /**
     * Update Pin Koordinat & Zona untuk Satu Blok Makam (AJAX)
     */
    public function updateBlockCoordinates(Request $request, GraveBlock $block): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'zone' => ['nullable', 'string', 'max:50'],
        ]);

        $hasLat = array_key_exists('latitude', $validated) && $validated['latitude'] !== null;
        $hasLng = array_key_exists('longitude', $validated) && $validated['longitude'] !== null;

        if ($hasLat !== $hasLng) {
            return response()->json(['message' => 'Latitude dan longitude harus diisi bersamaan atau dikosongkan keduanya.'], 422);
        }

        $block->update([
            'latitude' => $hasLat ? (float) $validated['latitude'] : null,
            'longitude' => $hasLng ? (float) $validated['longitude'] : null,
            'zone' => array_key_exists('zone', $validated)
                ? (trim((string) $validated['zone']) !== '' ? trim((string) $validated['zone']) : null)
                : $block->zone,
        ]);

        $action = $hasLat ? "Pinned block {$block->id} at ({$block->latitude}, {$block->longitude})." : "Cleared map pin for block {$block->id}.";
        \App\Models\ActivityLog::log('BLOCK_PIN_UPDATE', $action);

        return response()->json([
            'block' => [
                'id' => $block->id,
                'location_code' => $block->location_code,
                'status' => $block->status,
                'latitude' => $block->latitude,
                'longitude' => $block->longitude,
                'zone' => $block->zone,
            ],
        ]);
    }

    /**
     * Update Batas Kalibrasi Overlay Peta Drone (AJAX)
     */
    public function updateLocationMapBounds(Request $request, Location $location): JsonResponse
    {
        $validated = $request->validate([
            'south' => ['required', 'numeric', 'between:-90,90'],
            'west' => ['required', 'numeric', 'between:-180,180'],
            'north' => ['required', 'numeric', 'between:-90,90'],
            'east' => ['required', 'numeric', 'between:-180,180'],
            'opacity' => ['nullable', 'numeric', 'between:0.1,1'],
        ]);

        $south = (float) $validated['south'];
        $west = (float) $validated['west'];
        $north = (float) $validated['north'];
        $east = (float) $validated['east'];

        if ($north <= $south || $east <= $west) {
            return response()->json(['message' => 'Batas utara/timur harus lebih besar dari selatan/barat.'], 422);
        }

        $centerLat = round(($south + $north) / 2, 7);
        $centerLng = round(($west + $east) / 2, 7);

        $location->update([
            'latitude' => $centerLat,
            'longitude' => $centerLng,
            'map_bounds' => [[round($south, 7), round($west, 7)], [round($north, 7), round($east, 7)]],
            'map_default_opacity' => isset($validated['opacity']) ? round((float) $validated['opacity'], 2) : $location->map_default_opacity,
        ]);

        \App\Models\ActivityLog::log('MAP_BOUNDS_UPDATE', "Calibrated drone map bounds for TPU {$location->name}.");

        return response()->json([
            'location' => [
                'code' => $location->code,
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'map_bounds' => $location->map_bounds,
                'map_default_opacity' => $location->map_default_opacity,
            ],
        ]);
    }

    /**
     * Tambah Penanda / Landmark (Pintu Masuk, Parkir, Mushola, dll.)
     */
    public function storeLandmark(Request $request, Location $location): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', Rule::in(array_keys(LocationLandmark::TYPES))],
            'description' => ['nullable', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $landmark = $location->landmarks()->create([
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'description' => isset($validated['description']) && trim($validated['description']) !== '' ? trim($validated['description']) : null,
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
        ]);

        \App\Models\ActivityLog::log('LANDMARK_CREATE', "Created landmark '{$landmark->name}' ({$landmark->type}) at TPU {$location->name}.");

        return response()->json(['landmark' => $landmark], 201);
    }

    /**
     * Perbarui Penanda / Landmark
     */
    public function updateLandmark(Request $request, LocationLandmark $landmark): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'type' => ['sometimes', 'required', 'string', Rule::in(array_keys(LocationLandmark::TYPES))],
            'description' => ['nullable', 'string', 'max:500'],
            'latitude' => ['sometimes', 'required', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'required', 'numeric', 'between:-180,180'],
        ]);

        if (array_key_exists('name', $validated)) {
            $validated['name'] = trim($validated['name']);
        }
        if (array_key_exists('description', $validated)) {
            $validated['description'] = trim((string) $validated['description']) !== '' ? trim((string) $validated['description']) : null;
        }

        $landmark->update($validated);

        \App\Models\ActivityLog::log('LANDMARK_UPDATE', "Updated landmark '{$landmark->name}' (#{$landmark->id}).");

        return response()->json(['landmark' => $landmark->fresh()]);
    }

    /**
     * Hapus Penanda / Landmark
     */
    public function destroyLandmark(LocationLandmark $landmark): JsonResponse
    {
        $name = $landmark->name;
        $landmark->delete();

        \App\Models\ActivityLog::log('LANDMARK_DELETE', "Deleted landmark '{$name}'.");

        return response()->json(['deleted' => true]);
    }


    // =====================================================================
    // 2. MANAJEMEN ARTIKEL SEJARAH
    // =====================================================================

    public function articleIndex()
    {
        $articles = HistoricalArticle::latest()->paginate(10);
        return view('admin.master.articles.index', compact('articles'));
    }

    public function articleCreate()
    {
        $categories = ArticleCategory::orderBy('name')->get();
        return view('admin.master.articles.create', compact('categories'));
    }

public function articleStore(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required',
            'category' => 'required|string',
            'image' => 'nullable|image|max:2048',
        ]);

        $path = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            
            // FORMAT BARU: kategori_judul_tanggal
            $slugCategory = Str::slug($validated['category'], '_');
            $slugTitle = Str::slug($validated['title'], '_');
            $date = now()->format('Ymd'); // TahunBulanTanggal
            
            $fileName = "{$slugCategory}_{$slugTitle}_{$date}." . $file->getClientOriginalExtension();
            
            // Simpan ke folder: storage/app/public/images
            $path = $file->storeAs('images', $fileName, 'public'); 
        }

        $newArticle = HistoricalArticle::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']),
            'summary' => Str::limit(strip_tags($validated['content']), 150),
            'content' => $validated['content'],
            'category' => $validated['category'],
            'image' => $path, // Contoh hasil: images/sejarah_solar_20251204.jpg
            'is_published' => true,
            'is_featured' => $request->has('is_featured'),
        ]);

        \App\Models\ActivityLog::log('ARTICLE_CREATE', "Created historical article '{$newArticle->title}' under category '{$newArticle->category}'.");

        return redirect()->route('articles.index')->with('success', 'Artikel berhasil diterbitkan.');
    }

    public function articleUpdate(Request $request, HistoricalArticle $article)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required',
            'category' => 'required|string',
            'image' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('image')) {
            // Hapus gambar lama
            if ($article->image && Storage::disk('public')->exists($article->image)) {
                Storage::disk('public')->delete($article->image);
            }

            $file = $request->file('image');
            
            // FORMAT BARU: kategori_judul_tanggal
            $slugCategory = Str::slug($validated['category'], '_');
            $slugTitle = Str::slug($validated['title'], '_');
            $date = now()->format('Ymd');
            
            $fileName = "{$slugCategory}_{$slugTitle}_{$date}." . $file->getClientOriginalExtension();
            
            $path = $file->storeAs('images', $fileName, 'public');
            
            $article->image = $path;
        }

        $article->update([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']),
            'summary' => Str::limit(strip_tags($validated['content']), 150),
            'content' => $validated['content'],
            'category' => $validated['category'],
            'is_featured' => $request->has('is_featured'),
        ]);

        \App\Models\ActivityLog::log('ARTICLE_UPDATE', "Updated historical article '{$article->title}' (ID: {$article->id}).");

        return redirect()->route('articles.index')->with('success', 'Artikel berhasil diperbarui.');
    }

    public function articleEdit(HistoricalArticle $article)
    {
        $categories = ArticleCategory::orderBy('name')->get();
        return view('admin.master.articles.edit', compact('article', 'categories'));
    }

    public function articleDestroy(HistoricalArticle $article)
    {
        if ($article->image && Storage::disk('public')->exists($article->image)) {
            Storage::disk('public')->delete($article->image);
        }
        
        \App\Models\ActivityLog::log('ARTICLE_DELETE', "Deleted historical article '{$article->title}' (ID: {$article->id}).");
        
        $article->delete();
        return back()->with('success', 'Artikel berhasil dihapus.');
    }

    // =====================================================================
    // 3. MANAJEMEN KATEGORI ARTIKEL
    // =====================================================================

    public function categoryIndex()
    {
        $categories = ArticleCategory::orderBy('name')->get();
        
        // Count articles per category
        $categoryCounts = HistoricalArticle::select('category', \DB::raw('count(*) as count'))
            ->groupBy('category')
            ->pluck('count', 'category');

        foreach ($categories as $cat) {
            $cat->articles_count = $categoryCounts[$cat->name] ?? 0;
        }

        return view('admin.master.categories.index', compact('categories'));
    }

    public function categoryStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:article_categories,name',
        ]);

        $newCategory = ArticleCategory::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
        ]);

        \App\Models\ActivityLog::log('CATEGORY_CREATE', "Created article category '{$newCategory->name}'.");

        return back()->with('success', 'Kategori baru berhasil ditambahkan.');
    }

    public function categoryUpdate(Request $request, ArticleCategory $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:article_categories,name,' . $category->id,
        ]);

        $oldName = $category->name;
        $category->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
        ]);

        // Update existing articles with this category
        if ($oldName !== $category->name) {
            HistoricalArticle::where('category', $oldName)->update(['category' => $category->name]);
        }

        \App\Models\ActivityLog::log('CATEGORY_UPDATE', "Updated article category '{$oldName}' to '{$category->name}'.");

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function categoryDestroy(Request $request, ArticleCategory $category)
    {
        $articleCount = HistoricalArticle::where('category', $category->name)->count();

        if ($articleCount > 0) {
            $request->validate([
                'delete_action' => 'required|in:delete_all,move',
                'target_category' => 'required_if:delete_action,move|exists:article_categories,name',
            ]);

            if ($request->delete_action === 'delete_all') {
                // Hapus semua konten dengan kategori terkait
                $articlesToDelete = HistoricalArticle::where('category', $category->name)->get();
                foreach ($articlesToDelete as $art) {
                    if ($art->image && Storage::disk('public')->exists($art->image)) {
                        Storage::disk('public')->delete($art->image);
                    }
                    $art->delete();
                }
                \App\Models\ActivityLog::log('CATEGORY_DELETE_ALL_CONTENT', "Deleted category '{$category->name}' and all its {$articleCount} articles.");
            } else {
                // Pindahkan ke kategori lain
                HistoricalArticle::where('category', $category->name)->update(['category' => $request->target_category]);
                \App\Models\ActivityLog::log('CATEGORY_DELETE_MOVE_CONTENT', "Deleted category '{$category->name}' and moved articles to '{$request->target_category}'.");
            }
        } else {
            \App\Models\ActivityLog::log('CATEGORY_DELETE', "Deleted category '{$category->name}'.");
        }

        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}