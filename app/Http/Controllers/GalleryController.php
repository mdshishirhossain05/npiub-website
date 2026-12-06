<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\GalleryAlbum;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $deptSlug = $request->filled('department') ? $request->string('department')->toString() : null;

        // Only departments that actually have albums appear as filter options.
        $departments = Department::query()
            ->whereHas('galleryAlbums', fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $albums = GalleryAlbum::query()->where('is_active', true)
            ->when($deptSlug, fn ($q) => $q->whereHas('department', fn ($d) => $d->where('slug', $deptSlug)))
            ->withCount('images')
            ->orderBy('priority')->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('pages.gallery.index', compact('albums', 'departments', 'deptSlug'));
    }

    public function show(GalleryAlbum $album): View
    {
        abort_unless($album->is_active, 404);
        $album->load('images.media');

        return view('pages.gallery.show', compact('album'));
    }
}
