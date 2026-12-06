<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\SectionPages;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $slug): View
    {
        // A section's heading row is not a page of its own, so its slug is
        // not an address. See SectionPages::isHeading().
        abort_if(SectionPages::isHeading($slug), 404);

        $page = Page::query()->where('slug', $slug)->where('is_published', true)->firstOrFail();

        // The section root is this page (if it has children) or its parent.
        $sectionRoot = $page->children()->exists() ? $page : $page->parent;

        $siblings = $sectionRoot
            ? $sectionRoot->children()->get()->prepend($sectionRoot)
            : collect();

        return view('pages.page', [
            'page' => $page,
            'sectionRoot' => $sectionRoot,
            'siblings' => $siblings,
        ]);
    }
}
