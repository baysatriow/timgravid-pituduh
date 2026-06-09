<?php

namespace App\Http\Controllers;

use App\Models\GraveBlock;
use App\Models\HistoricalArticle;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function index(): View
    {
        // 1. Data Lokasi untuk Dropdown Peta
        $locations = Location::all(); 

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

    // API Peta (Untuk JS di Landing Page)
    public function getBlockStatus(Request $request)
    {
        $blocks = GraveBlock::select('id', 'location_code', 'status')
            ->where('location_code', $request->query('location'))
            ->get();

        return response()->json($blocks);
    }
}