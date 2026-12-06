<?php

namespace App\Http\Controllers;

use App\Models\Download;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DownloadController extends Controller
{
    public function index(Request $request): View
    {
        $q = $request->filled('q') ? $request->string('q')->toString() : null;
        $cat = $request->filled('category') ? $request->string('category')->toString() : null;

        $public = Download::query()->where('is_active', true)->where('title', 'not like', '%(Sample)');

        $categories = (clone $public)
            ->whereNotNull('category')->where('category', '!=', '')
            ->distinct()->orderBy('category')->pluck('category');

        $downloads = $public->with('media')
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->where('title', 'like', '%'.$q.'%')
                ->orWhere('description', 'like', '%'.$q.'%')))
            ->when($cat, fn ($query) => $query->where('category', $cat))
            ->orderBy('priority')->orderBy('title')->get()
            ->groupBy(fn ($d) => $d->category ?: 'General');

        return view('pages.downloads.index', compact('downloads', 'categories', 'q', 'cat'));
    }
}
