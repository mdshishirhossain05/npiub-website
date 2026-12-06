<?php

namespace App\Livewire;

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Person;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Live people directory with three distinct views — Deans of Faculty, Faculty
 * Members and Staff — each with its own layout. Instant search and department
 * filtering happen without a full page reload, and the state is mirrored to the
 * URL so results stay shareable, bookmarkable and crawlable.
 */
class FacultyDirectory extends Component
{
    use WithPagination;

    public const ROLES = ['deans', 'faculty', 'staff'];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'department', except: '')]
    public string $department = '';

    /**
     * Which part of the administration to show: '' for all of it,
     * 'office:<slug>' for one office, or 'dept:<slug>' for one department's own
     * officers. Used by the staff view only, where people are grouped by the
     * office or department they belong to rather than listed flat.
     */
    #[Url(as: 'in', except: '')]
    public string $scope = '';

    /** 'deans', 'faculty' (teaching staff) or 'staff' (officers & staff). Fixed
     *  per page — each role has its own route. */
    public string $role = 'faculty';

    public function mount(string $role = 'faculty'): void
    {
        $this->role = in_array($role, self::ROLES, true) ? $role : 'faculty';
    }

    public function updating(string $name): void
    {
        if (in_array($name, ['search', 'department', 'scope'], true)) {
            $this->resetPage();
        }
    }

    public function selectDepartment(string $slug): void
    {
        $this->department = $slug;
        $this->resetPage();
    }

    public function render()
    {
        $role = in_array($this->role, self::ROLES, true) ? $this->role : 'faculty';
        $term = trim($this->search);

        // Deans: the assigned dean of each faculty (a small, curated group).
        if ($role === 'deans') {
            $deans = Faculty::query()
                ->whereNotNull('dean_person_id')
                ->with(['dean.department'])
                ->whereHas('dean', fn ($q) => $q->where('is_active', true))
                ->when($term !== '', fn ($q) => $q->whereHas('dean', fn ($d) => $d->where('name', 'like', '%'.$term.'%')))
                ->orderBy('priority')->orderBy('name')
                ->get();

            return view('livewire.faculty-directory', [
                'role' => $role,
                'deans' => $deans,
                'people' => null,
                'departments' => Department::activeNav(),
            ]);
        }

        // Administration: never a flat grid. A registrar and a departmental lab
        // officer are not peers, and listing them side by side was the one
        // screen that undid the structure the rest of the site already has.
        // People appear under the office or department they belong to.
        if ($role === 'staff') {
            return view('livewire.faculty-directory', array_merge(
                ['role' => $role, 'deans' => null, 'people' => null, 'departments' => Department::activeNav()],
                $this->administration($term),
            ));
        }

        // Faculty members — a filterable, paginated grid.
        $people = Person::query()
            ->where('type', Person::TYPE_FACULTY)
            ->where('is_active', true)
            // Every department they are listed under, not only the main one:
            // somebody teaching in three used to need three records to appear
            // in three places, and the directory showed them three times.
            ->when($this->department !== '', fn ($q) => $q->whereHas(
                'departments', fn ($d) => $d->where('slug', $this->department)
            ))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.$term.'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('designation', 'like', $like)
                    ->orWhere('position', 'like', $like));
            })
            ->orderBy('priority')->orderBy('name')
            ->paginate(12);

        return view('livewire.faculty-directory', [
            'role' => $role,
            'deans' => null,
            'people' => $people,
            'departments' => Department::activeNav(),
        ]);
    }

    /**
     * The administration, grouped the way the university is actually arranged:
     * a section per administrative office, then the officers who belong to a
     * department rather than to an office.
     *
     * Not paginated. Splitting groups across pages would hide half an office,
     * and the whole administration of a university is a page's worth of people.
     *
     * @return array<string, mixed>
     */
    private function administration(string $term): array
    {
        [$scopeKind, $scopeSlug] = array_pad(explode(':', $this->scope, 2), 2, null);

        // "in=advisers" was a choice this filter used to offer, so it is in
        // browser histories and in anything that linked to it. It names nothing
        // now, and a select holding a value none of its options have draws as an
        // empty box — so it falls back to the whole administration, which is
        // what the page shows for it anyway.
        if (! in_array($scopeKind, ['office', 'dept'], true) && $this->scope !== '') {
            $this->scope = '';
            $scopeKind = $scopeSlug = null;
        }

        $people = Person::query()
            // Office holders are administration too: an Office of the
            // Vice-Chancellor section without the Vice-Chancellor reads as a fault.
            // Advisers are not — see ADMINISTRATION_TYPES.
            ->whereIn('type', Person::ADMINISTRATION_TYPES)
            ->where('is_active', true)
            ->with(['officePage', 'department'])
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.$term.'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('designation', 'like', $like)
                    ->orWhere('position', 'like', $like));
            })
            ->when($scopeKind === 'office', fn ($q) => $q->whereHas('officePage', fn ($p) => $p->where('slug', $scopeSlug)))
            ->when($scopeKind === 'dept', fn ($q) => $q->whereNull('office_page_id')
                ->whereHas('department', fn ($d) => $d->where('slug', $scopeSlug)))
            // The head of an office leads their section, then everyone else in
            // the order an editor arranged them.
            ->orderByDesc('is_office_head')
            ->orderBy('priority')->orderBy('name')
            ->get();

        // Offices follow the order the client set on the office pages — the same
        // order the Offices menu uses, which runs Vice-Chancellor, Pro-VC,
        // Treasurer, Registrar and so on. Sorting these alphabetically would
        // open the page on the Admission Office and bury the Vice-Chancellor.
        // Sorting the people first and grouping after keeps the offices in the
        // page's order while leaving each office's own head-first order intact.
        // Two lists, and both of them in order of rank.
        //
        // The page used to be grouped by office, offices in the university's
        // own order. That put everybody in the first office above the heads of
        // every office below it — the Vice-Chancellor's PS above the Treasurer
        // and the Registrar — and, when the heads were lifted out, it still
        // put an Office Assistant in Examinations above the Additional
        // Director of the IQAC. Headings do not undo that: a page is read
        // downwards.
        //
        // So nothing is grouped by office any more. The office holders lead,
        // then everybody who serves in one, both by rank. Every card names the
        // office, so the office is still on the page; it is just no longer
        // what decides who stands above whom.
        //
        // rank() is the number an editor typed on the person, or what their
        // post is called. Not a stored column an editor drags: the
        // administration is split across two screens — University Leadership
        // holds the Vice-Chancellor, Officers & Staff holds the assistants —
        // and dragging in either can never say which of the two outranks the
        // other. That is why the Director of the IQAC sat above the
        // Vice-Chancellor.
        $inOffices = $people->whereNotNull('office_page_id')
            ->sortBy(fn (Person $p) => [$p->rank(), $p->name]);

        $holders = $inOffices->filter(fn (Person $p): bool => (bool) $p->is_office_head)->values();

        $officeStaff = $inOffices->reject(fn (Person $p): bool => (bool) $p->is_office_head)->values();

        // Departmental officers stay a section of their own. They are not a
        // rank below the central offices but a different thing — staff
        // attached to a department — and nobody has ever read them as
        // outranking anyone. Inside it, by rank like everything else.
        $departments = $people->whereNull('office_page_id')->whereNotNull('department_id')
            ->sortBy(fn (Person $p) => [$p->rank(), $p->name])
            ->groupBy(fn (Person $p) => $p->department->name)
            ->sortKeys();

        // Anyone attached to neither still has to be reachable, or adding a
        // person without picking their office would quietly lose them.
        $unplaced = $people->whereNull('office_page_id')->whereNull('department_id')->values();

        return [
            'officeHolders' => $holders,
            'officeStaff' => $officeStaff,
            'departmentGroups' => $departments,
            'unplaced' => $unplaced,
            'scopeOptions' => $this->scopeOptions(),
            'total' => $people->count(),
        ];
    }

    /**
     * Choices for the "show" filter — only the offices and departments that
     * actually have someone in them, so the list never offers an empty result.
     *
     * @return array{offices: array<string, string>, departments: array<string, string>}
     */
    private function scopeOptions(): array
    {
        $all = Person::query()
            ->whereIn('type', Person::ADMINISTRATION_TYPES)
            ->where('is_active', true)
            ->with(['officePage', 'department'])
            ->get(['id', 'office_page_id', 'department_id', 'type', 'is_active']);

        // Same order as the sections below, so the filter reads as a table of
        // contents for the page rather than a second, differently sorted list.
        $offices = $all->filter(fn (Person $p): bool => $p->office_page_id !== null)
            ->sortBy(fn (Person $p) => [$p->officePage->sort_order ?? PHP_INT_MAX, $p->officePage->title])
            ->mapWithKeys(fn (Person $p) => ['office:'.$p->officePage->slug => $p->officePage->title])
            ->all();

        $departments = $all->filter(fn (Person $p): bool => $p->office_page_id === null && $p->department_id !== null)
            ->mapWithKeys(fn (Person $p) => ['dept:'.$p->department->slug => $p->department->name])
            ->sort()->all();

        return [
            'offices' => $offices,
            'departments' => $departments,
        ];
    }
}
