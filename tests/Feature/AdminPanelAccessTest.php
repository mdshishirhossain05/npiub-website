<?php

use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Resources\Downloads\DownloadResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\FacultyMembers\FacultyMemberResource;
use App\Filament\Resources\GalleryAlbums\GalleryAlbumResource;
use App\Filament\Resources\News\NewsResource;
use App\Filament\Resources\Notices\NoticeResource;
use App\Filament\Resources\Sliders\SliderResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Department;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeUser(string $role): User
{
    $user = User::create([
        'name' => ucfirst($role),
        'email' => $role.'@npiub.edu.bd',
        'password' => Hash::make('secret'),
        'is_active' => true,
    ]);
    $user->assignRole($role);

    return $user;
}

it('lets a super admin reach every resource', function () {
    $user = makeUser('super_admin');

    $this->actingAs($user)->get(FacultyMemberResource::getUrl('index'))->assertOk();
    $this->actingAs($user)->get(UserResource::getUrl('index'))->assertOk();
    $this->actingAs($user)->get(SliderResource::getUrl('index'))->assertOk();
});

it('lets an editor manage content but not settings or users', function () {
    $user = makeUser('editor');

    $this->actingAs($user)->get(FacultyMemberResource::getUrl('index'))->assertOk();
    // Site-wide settings sit one tier up, so a change to the shape of the
    // whole site is never an editor's accident.
    $this->actingAs($user)->get(SliderResource::getUrl('index'))->assertForbidden();
    $this->actingAs($user)->get(UserResource::getUrl('index'))->assertForbidden();
});

it('lets an administrator run content, settings and staff accounts', function () {
    $user = makeUser('admin');

    $this->actingAs($user)->get(FacultyMemberResource::getUrl('index'))->assertOk();
    $this->actingAs($user)->get(SliderResource::getUrl('index'))->assertOk();
    $this->actingAs($user)->get(UserResource::getUrl('index'))->assertOk();
    $this->actingAs($user)->get(UserResource::getUrl('create'))->assertOk();
});

it('shows a department editor nothing until they have a department', function () {
    $user = makeUser('department_admin');

    // With no department there is nothing to scope to, so rather than sitting
    // in front of empty lists they see no content screens at all.
    $this->actingAs($user)->get(FacultyMemberResource::getUrl('index'))->assertForbidden();
    $this->actingAs($user)->get(UserResource::getUrl('index'))->assertForbidden();
    $this->actingAs($user)->get(SliderResource::getUrl('index'))->assertForbidden();
});

it('fences a department editor to their own department', function () {
    $department = Department::create(['name' => 'Computer Science', 'slug' => 'computer-science']);

    $user = makeUser('department_admin');
    $user->forceFill(['department_id' => $department->id])->save();

    // Their department's own content is theirs to manage...
    $this->actingAs($user)->get(FacultyMemberResource::getUrl('index'))->assertOk();
    $this->actingAs($user)->get(NoticeResource::getUrl('index'))->assertOk();

    // ...and everything institution-wide stays out of reach. Screens are hidden
    // from them unless deliberately scoped, so a resource added later cannot be
    // exposed to them by an oversight.
    $this->actingAs($user)->get(NewsResource::getUrl('index'))->assertForbidden();
    $this->actingAs($user)->get(SliderResource::getUrl('index'))->assertForbidden();
    $this->actingAs($user)->get(UserResource::getUrl('index'))->assertForbidden();
});

it('keeps one department editor out of another department\'s records', function () {
    $mine = Department::create(['name' => 'Civil Engineering', 'slug' => 'civil-engineering']);
    $theirs = Department::create(['name' => 'Pharmacy', 'slug' => 'pharmacy']);

    $outsider = Person::create([
        'name' => 'Someone Else',
        'slug' => 'someone-else',
        'position' => 'Lecturer',
        'type' => Person::TYPE_FACULTY,
        'department_id' => $theirs->id,
    ]);

    $user = makeUser('department_admin');
    $user->forceFill(['department_id' => $mine->id])->save();

    // Not merely hidden from the list — out of reach by address as well. The
    // fence is on the query, so the record simply is not found.
    $this->actingAs($user)
        ->get(FacultyMemberResource::getUrl('edit', ['record' => $outsider]))
        ->assertNotFound();
});

it('renders the media & rich-text create pages without error', function () {
    $user = makeUser('super_admin');

    $pages = [
        FacultyMemberResource::getUrl('create'),
        NewsResource::getUrl('create'),
        NoticeResource::getUrl('create'),
        EventResource::getUrl('create'),
        SliderResource::getUrl('create'),
        GalleryAlbumResource::getUrl('create'),
        DepartmentResource::getUrl('create'),
        DownloadResource::getUrl('create'),
    ];

    foreach ($pages as $url) {
        $this->actingAs($user)->get($url)->assertOk();
    }
});

it('renders the user screens for a super admin', function () {
    $user = makeUser('super_admin');

    $this->actingAs($user)->get(UserResource::getUrl('create'))->assertOk();
    $this->actingAs($user)->get(UserResource::getUrl('edit', ['record' => makeUser('editor')]))->assertOk();
});

it('keeps users without a role out of the panel entirely', function () {
    $user = User::create([
        'name' => 'No Role',
        'email' => 'norole@npiub.edu.bd',
        'password' => Hash::make('secret'),
        'is_active' => true,
    ]);

    expect($user->canAccessPanel(filament()->getPanel('admin')))->toBeFalse();
});
