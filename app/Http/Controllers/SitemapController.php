<?php

namespace App\Http\Controllers;

use App\Support\PublicPageIndex;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHours(6), fn () => view('sitemap', [
            'urls' => PublicPageIndex::entries(),
        ])->render());

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function directory(Request $request): View
    {
        $query = trim($request->string('q')->limit(200, '')->toString());
        $pages = collect(PublicPageIndex::entries());
        $pages->push(['loc' => route('search'), 'title' => 'Search the university', 'group' => 'University services', 'lastmod' => null, 'freq' => 'weekly', 'priority' => '0.5']);
        $matches = $pages->filter(fn ($entry) => $query === '' || Str::contains($entry['title'].' '.$entry['group'].' '.parse_url($entry['loc'], PHP_URL_PATH), $query, ignoreCase: true));

        return view('navigation.pages', [
            'query' => $query,
            'groups' => $matches->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)->groupBy('group')->sortKeys(),
            'count' => $matches->count(),
        ]);
    }
}
