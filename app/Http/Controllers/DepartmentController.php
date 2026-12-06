<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Faculty;
use App\Models\GalleryImage;
use App\Models\Person;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    /** Academics landing: faculties, their departments and all programmes. */
    public function index(Request $request): View
    {
        $term = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 200) : '';
        $level = is_string($request->query('level')) ? $request->query('level') : '';

        return view('pages.academics', [
            'term' => $term,
            'level' => $level,
            'faculties' => Faculty::activeNav(),
            'programs' => Program::query()->where('is_active', true)->with('department')
                ->when($term !== '', fn ($q) => $q->where(fn ($match) => $match
                    ->where('name', 'like', '%'.$term.'%')
                    ->orWhere('degree', 'like', '%'.$term.'%')
                    ->orWhereHas('department', fn ($dept) => $dept->where('short_name', 'like', '%'.$term.'%'))))
                ->when($level !== '', fn ($q) => $q->where('level', $level))
                ->orderByRaw("CASE level WHEN 'undergraduate' THEN 1 WHEN 'graduate' THEN 2 WHEN 'postgraduate' THEN 3 ELSE 4 END")
                ->orderBy('name')->get(),
        ]);
    }

    /**
     * A faculty's own page.
     *
     * The panel offers a faculty a summary, a vision, a mission and a cover
     * photograph — two of them rich editors — and every one of them reached
     * no page on the site. Whoever wrote them was writing into a drawer.
     */
    public function faculty(Faculty $faculty): View
    {
        abort_unless($faculty->is_active, 404);

        $faculty->load([
            'dean',
            'departments' => fn ($q) => $q->where('is_active', true)
                ->with(['programs' => fn ($p) => $p->where('is_active', true)
                    ->orderByRaw("CASE level WHEN 'undergraduate' THEN 1 WHEN 'graduate' THEN 2 WHEN 'postgraduate' THEN 3 ELSE 4 END")
                    ->orderBy('name')]),
        ]);

        return view('pages.faculty-overview', ['faculty' => $faculty]);
    }

    public function show(Department $department): View
    {
        abort_unless($department->is_active, 404);

        $department->load(['faculty', 'head']);

        // The dean stands above the grid alone.
        //
        // The head stood up there beside them for a while, and the university
        // was blunt about it: these are not two of a kind. A dean leads the
        // faculty this department belongs to; the head is of this department,
        // among the people on this page. Pairing them read as a two-person
        // committee at the top of a department that has one person in charge.
        //
        // So the head goes back into the grid, first, wearing a badge. Still
        // plainly the head, and plainly one of the department rather than
        // above it.
        $dean = $department->dean();
        $head = $department->head;

        $leaders = collect([
            $dean ? ['person' => $dean, 'role' => 'Dean, '.($department->faculty?->name ?: 'Faculty')] : null,
        ])->filter()->values();

        // Everybody listed under this department, which for most people is the
        // one on their card and for some is one of several — less the dean, so
        // that nobody is on the page twice. One person can be both dean and
        // head, which in a university this size is ordinary rather than rare.
        $faculty = Person::query()
            ->where('type', Person::TYPE_FACULTY)
            ->whereHas('departments', fn ($d) => $d->whereKey($department->id))
            ->where('is_active', true)
            ->whereNotIn('id', $leaders->pluck('person.id')->all())
            ->orderBy('priority')->get()
            // Sorted here rather than in SQL: `priority` is the university's
            // own ordering and the head is not always first in it, and this
            // is a dozen rows, not a page of them.
            ->sortBy(fn (Person $p) => $p->id === $head?->id ? 0 : 1)
            ->values();

        $officers = Person::query()
            ->where('type', Person::TYPE_OFFICER)
            ->where('department_id', $department->id)
            ->where('is_active', true)
            ->orderBy('priority')->get();

        $programs = $department->programs()->where('is_active', true)->orderBy('priority')->get();

        return view('pages.department', [
            'department' => $department,
            'faculty' => $faculty,
            'leaders' => $leaders,
            'officers' => $officers,
            'programs' => $programs,
            'dean' => $dean,
            // The grid badges whoever this is; it cannot work that out from a
            // person alone, because "head" is a fact about the department.
            'head' => $head,
            'notices' => $department->notices()->where('status', 'published')
                ->orderByDesc('is_important')->orderByDesc('notice_date')->take(5)->get(),
            'research' => $department->research()->where('status', 'published')
                ->latest('published_at')->take(3)->get(),
            'alumni' => $department->alumni()->where('is_active', true)
                ->orderByDesc('is_featured')->orderByDesc('graduation_year')->take(8)->get(),
            'galleryImages' => GalleryImage::query()
                ->whereIn('gallery_album_id', $department->galleryAlbums()->pluck('id'))
                ->latest('id')->take(10)->get(),
            'stats' => $this->departmentStats($department, $faculty->count(), $programs->count()),
        ]);
    }

    /**
     * Counter stats for the department hero — custom stats set in admin, else a
     * sensible default derived from the department's real data.
     *
     * @return array<int, array{value:int|string, suffix:string, label:string}>
     */
    private function departmentStats(Department $department, int $facultyCount, int $programCount): array
    {
        if (! empty($department->extra_stats)) {
            return collect($department->extra_stats)
                ->reject(fn ($row) => $department->established_year && in_array(strtolower(trim($row['label'] ?? '')), ['founded', 'established'], true))
                ->values()
                ->map(fn ($s) => ['value' => $s['value'] ?? '', 'suffix' => $s['suffix'] ?? '', 'label' => $s['label'] ?? '', 'count' => $s['count'] ?? true])
                ->all();
        }

        return array_values(array_filter([
            $programCount ? ['value' => $programCount, 'suffix' => '', 'label' => Str::plural('Programme', $programCount), 'count' => true] : null,
            $facultyCount ? ['value' => $facultyCount, 'suffix' => '', 'label' => 'Faculty Members', 'count' => true] : null,
            $department->established_year ? ['value' => $department->established_year, 'suffix' => '', 'label' => 'Established', 'count' => false] : null,
        ]));
    }

    public function program(Program $program): View
    {
        abort_unless($program->is_active, 404);

        $program->load('department.faculty');

        return view('pages.program', [
            'program' => $program,
            'related' => $program->department
                ? $program->department->programs()->where('is_active', true)->whereKeyNot($program->getKey())->orderBy('priority')->take(4)->get()
                : collect(),
        ]);
    }
}
