<?php

namespace App\Http\Controllers;

use App\Models\Research;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResearchController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->filled('category') ? $request->string('category')->toString() : null;

        $categories = Research::query()->where('status', 'published')
            ->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        // A featured item to headline the page (only on the unfiltered view).
        $featured = $category
            ? null
            : Research::query()->where('status', 'published')->latest('published_at')->first();

        $items = Research::query()->where('status', 'published')
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($featured, fn ($q) => $q->whereKeyNot($featured->getKey()))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('pages.research.index', compact('items', 'categories', 'category', 'featured'));
    }

    public function show(Research $research): View
    {
        abort_unless($research->status === 'published', 404);

        // Prefer items in the same category, then fall back to the latest.
        $related = Research::query()->where('status', 'published')
            ->whereKeyNot($research->getKey())
            ->when($research->category, fn ($q) => $q->orderByRaw('category = ? desc', [$research->category]))
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('pages.research.show', ['article' => $research, 'related' => $related]);
    }
}
