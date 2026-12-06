<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(): View
    {
        // Search is a Livewire component (live results); the controller just
        // renders the page shell. The ?q= query is read by the component.
        return view('pages.search');
    }
}
