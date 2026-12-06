<?php

namespace App\Http\Controllers;

use App\Models\Alumnus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlumniController extends Controller
{
    public function index(Request $request): View
    {
        $year = $request->filled('year') ? $request->integer('year') : null;
        $dept = $request->filled('dept') ? $request->string('dept')->toString() : null;

        $years = Alumnus::query()->where('is_active', true)
            ->whereNotNull('graduation_year')->distinct()
            ->orderByDesc('graduation_year')->pluck('graduation_year');

        $departments = Alumnus::query()->where('is_active', true)
            ->whereNotNull('department_label')->where('department_label', '!=', '')
            ->distinct()->orderBy('department_label')->pluck('department_label');

        $alumni = Alumnus::query()->where('is_active', true)
            ->when($year, fn ($q) => $q->where('graduation_year', $year))
            ->when($dept, fn ($q) => $q->where('department_label', $dept))
            ->orderByDesc('is_featured')->orderByDesc('graduation_year')->orderBy('name')
            ->paginate(16)
            ->withQueryString();

        return view('pages.alumni.index', compact('alumni', 'years', 'year', 'departments', 'dept'));
    }

    public function show(Alumnus $alumnus): View
    {
        abort_unless($alumnus->is_active, 404);

        return view('pages.alumni.show', ['person' => $alumnus]);
    }
}
