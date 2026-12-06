<?php

use App\Filament\Resources\Alumni\AlumnusResource;
use App\Filament\Resources\Downloads\DownloadResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\FacultyMembers\FacultyMemberResource;
use App\Filament\Resources\News\NewsResource;
use App\Filament\Resources\Notices\NoticeResource;
use App\Filament\Resources\Notices\Pages\ListNotices;
use App\Filament\Resources\Officers\OfficerResource;
use App\Filament\Resources\Officers\Pages\ListOfficers;
use App\Filament\Resources\Offices\OfficeResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Programs\ProgramResource;
use App\Filament\Resources\Trustees\TrusteeResource;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

// A filter that names a column or relationship wrongly does not fail quietly —
// it takes the whole list screen down. Every screen is rendered here for that
// reason, and the two filters most worth getting right are then exercised
// against real rows.

function panelUser(): User
{
    $user = User::create([
        'name' => 'Admin',
        'email' => 'filters@npiub.edu.bd',
        'password' => Hash::make('secret'),
        'is_active' => true,
    ]);
    $user->assignRole('super_admin');

    return $user;
}

it('renders every list screen with its filters', function (string $resource) {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->actingAs(panelUser())->get($resource::getUrl('index'))->assertOk();
})->with([
    FacultyMemberResource::class,
    OfficerResource::class,
    OfficeResource::class,
    TrusteeResource::class,
    NoticeResource::class,
    NewsResource::class,
    EventResource::class,
    PageResource::class,
    ProgramResource::class,
    DownloadResource::class,
    AlumnusResource::class,
]);

it('narrows the officer list to one office', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $registrar = Page::create(['title' => 'Office of the Registrar', 'slug' => 'office-registrar',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true, 'sort_order' => 1]);
    $library = Page::create(['title' => 'Central Library', 'slug' => 'library',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true, 'sort_order' => 2]);

    $inOffice = Person::create(['type' => Person::TYPE_OFFICER, 'name' => 'Registrar Person',
        'slug' => 'registrar-person', 'position' => 'Registrar', 'is_active' => true,
        'office_page_id' => $registrar->id, 'is_office_head' => true]);
    $elsewhere = Person::create(['type' => Person::TYPE_OFFICER, 'name' => 'Library Person',
        'slug' => 'library-person', 'position' => 'Librarian', 'is_active' => true,
        'office_page_id' => $library->id]);

    Livewire::actingAs(panelUser())
        ->test(ListOfficers::class)
        ->assertCanSeeTableRecords([$inOffice, $elsewhere])
        ->filterTable('office_page_id', [$registrar->id])
        ->assertCanSeeTableRecords([$inOffice])
        ->assertCanNotSeeTableRecords([$elsewhere]);
});

it('narrows a dated list to a range', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $old = Notice::create(['title' => 'Last year', 'slug' => 'last-year', 'description' => 'x',
        'category' => 'General', 'notice_date' => '2024-03-01', 'status' => 'published']);
    $recent = Notice::create(['title' => 'This year', 'slug' => 'this-year', 'description' => 'x',
        'category' => 'General', 'notice_date' => '2026-03-01', 'status' => 'published']);

    Livewire::actingAs(panelUser())
        ->test(ListNotices::class)
        ->assertCanSeeTableRecords([$old, $recent])
        ->filterTable('notice_date_range', ['from' => '2026-01-01', 'until' => '2026-12-31'])
        ->assertCanSeeTableRecords([$recent])
        ->assertCanNotSeeTableRecords([$old]);
});

it('finds the officers who belong to no office at all', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $office = Page::create(['title' => 'Office of the Registrar', 'slug' => 'office-registrar',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true]);

    $placed = Person::create(['type' => Person::TYPE_OFFICER, 'name' => 'Placed Person',
        'slug' => Str::slug('Placed Person'), 'position' => 'Registrar', 'is_active' => true,
        'office_page_id' => $office->id]);
    $unplaced = Person::create(['type' => Person::TYPE_OFFICER, 'name' => 'Unplaced Person',
        'slug' => Str::slug('Unplaced Person'), 'position' => 'PS', 'is_active' => true]);

    Livewire::actingAs(panelUser())
        ->test(ListOfficers::class)
        ->filterTable('has_office', false)
        ->assertCanSeeTableRecords([$unplaced])
        ->assertCanNotSeeTableRecords([$placed]);
});
