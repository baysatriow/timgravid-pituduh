<?php

namespace App\Http\Controllers;

use App\Models\GraveBlock;
use App\Models\HistoricalArticle;
use App\Models\Location;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function index(): View
    {
        // 1. Data Lokasi untuk Dropdown Peta
        $locations = Location::with(['landmarks' => fn ($q) => $q->orderBy('type')->orderBy('name')])
            ->orderBy('name')
            ->get(); 

        // 2. Artikel Unggulan (Featured & Published Only)
        $featuredArticles = HistoricalArticle::where('is_published', true)
            ->latest()
            ->take(3)
            ->get();

        return view('landing.index', compact('locations', 'featuredArticles'));
    }

    public function historyIndex(Request $request): View
    {
        $query = HistoricalArticle::where('is_published', true)->latest();

        // Search filter
        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                  ->orWhere('content', 'like', '%' . $search . '%')
                  ->orWhere('summary', 'like', '%' . $search . '%');
            });
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        $articles = $query->paginate(6);
        
        // Load categories dynamically from ArticleCategory
        $categories = \App\Models\ArticleCategory::orderBy('name')->get();

        return view('landing.history', compact('articles', 'categories'));
    }

    public function showArticle(HistoricalArticle $article): View
    {
        // Cegah akses artikel draft via URL langsung
        if (!$article->is_published) {
            abort(404);
        }

        // Get latest 5 articles excluding the current one
        $latestArticles = HistoricalArticle::where('is_published', true)
            ->where('id', '!=', $article->id)
            ->latest()
            ->take(5)
            ->get();

        return view('landing.article', compact('article', 'latestArticles'));
    }

    public function approvedAssistantGrave(Order $order): Response
    {
        abort_unless(
            $order->assistant_public_approved
                && $order->burial_date !== null
                && $order->status !== 'cancelled',
            404,
        );

        $order->load('block.location', 'publicApprover');

        return response()->view('landing.approved-grave', compact('order'))
            ->header('Cache-Control', 'private, no-store, no-cache, must-revalidate')
            ->header('Pragma', 'no-cache');
    }

    // API Peta (Untuk JS di Landing Page)
    public function getBlockStatus(Request $request)
    {
        $blocks = GraveBlock::select('id', 'location_code', 'status', 'latitude', 'longitude', 'zone')
            ->where('location_code', $request->query('location'))
            ->orderBy('id')
            ->get();

        return response()->json($blocks);
    }

    // API Peta Interaktif Publik (Lokasi + Overlay Drone + Blok + Landmark; tanpa data pribadi)
    public function getMapData(Request $request)
    {
        $locationCode = $request->query('location');
        $location = $locationCode
            ? Location::with(['landmarks' => fn ($q) => $q->orderBy('type')->orderBy('name')])->find($locationCode)
            : Location::with(['landmarks' => fn ($q) => $q->orderBy('type')->orderBy('name')])->orderBy('name')->first();

        if (! $location) {
            return response()->json(['location' => null, 'blocks' => [], 'landmarks' => []]);
        }

        $blocks = GraveBlock::select('id', 'location_code', 'status', 'latitude', 'longitude', 'zone')
            ->where('location_code', $location->code)
            ->orderBy('id')
            ->get();

        return response()->json([
            'location' => [
                'code' => $location->code,
                'name' => $location->name,
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'map_type' => $location->map_type,
                'map_image_url' => $location->map_image_url,
                'map_bounds' => $location->map_bounds,
                'map_max_zoom' => $location->map_max_zoom ?? 22,
                'map_default_opacity' => $location->map_default_opacity ?? 0.95,
            ],
            'blocks' => $blocks,
            'landmarks' => $location->landmarks->map(fn ($lm) => [
                'id' => $lm->id,
                'name' => $lm->name,
                'type' => $lm->type,
                'description' => $lm->description,
                'latitude' => $lm->latitude,
                'longitude' => $lm->longitude,
            ])->values(),
        ]);
    }
}
