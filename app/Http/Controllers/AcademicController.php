<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\Page;
use Illuminate\View\View;

class AcademicController extends Controller
{
    /**
     * Academic calendar: the editable intro prose (from the CMS page) plus the
     * structured, admin-managed list of terms and their dated events.
     */
    public function calendar(): View
    {
        $page = Page::query()->where('slug', 'academic-calendar')->first();

        return view('pages.academic-calendar', [
            'page' => $page,
            'terms' => AcademicTerm::query()->ordered()->get(),
        ]);
    }
}
