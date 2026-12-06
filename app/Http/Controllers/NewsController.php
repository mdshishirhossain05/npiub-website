<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->filled('category') ? $request->string('category')->toString() : null;

        $categories = News::query()->where('status', 'published')
            ->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        // A featured article to headline the page (only on the unfiltered view).
        $featured = $category
            ? null
            : News::query()->where('status', 'published')
                ->orderByDesc('is_featured')->latest('published_at')->first();

        $news = News::query()->where('status', 'published')
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($featured, fn ($q) => $q->whereKeyNot($featured->getKey()))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('pages.news.index', compact('news', 'categories', 'category', 'featured'));
    }

    public function show(News $news): View
    {
        abort_unless($news->status === 'published', 404);

        $related = News::query()->where('status', 'published')
            ->whereKeyNot($news->getKey())->latest('published_at')->take(3)->get();

        return view('pages.news.show', ['article' => $news, 'related' => $related]);
    }
}
