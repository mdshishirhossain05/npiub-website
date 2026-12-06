<?php

use App\Http\Controllers\AcademicController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ResearchController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/navigation/pages', [SitemapController::class, 'directory'])->name('navigation.pages');
Route::view('/navigation/directory', 'navigation.directory')->name('navigation.directory');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// 301 redirects preserving legacy URLs that changed.
Route::permanentRedirect('/apply-admission', '/admissions');
Route::permanentRedirect('/undergraduate-program', '/admission-undergraduate');
Route::permanentRedirect('/graduate-program', '/admission-graduate');
Route::permanentRedirect('/location', '/contact');
Route::permanentRedirect('/gallery', '/galleries');

// Academics
Route::get('/academics', [DepartmentController::class, 'index'])->name('academics.index');
Route::get('/academic-calendar', [AcademicController::class, 'calendar'])->name('academic.calendar');
// Under /academics rather than /faculties, which belongs to a person's profile.
Route::get('/academics/{faculty:slug}', [DepartmentController::class, 'faculty'])->name('faculty.show');
Route::get('/departments/{department:slug}', [DepartmentController::class, 'show'])->name('departments.show')
    ->missing(function (Request $request) {
        $program = match ($request->route('department')) {
            'bba' => 'bachelor-of-business-administration-bba',
            'mba' => 'master-of-business-administration-mba',
            default => abort(404),
        };

        return redirect()->route('programs.show', $program, 301);
    });
Route::get('/programmes/{program:slug}', [DepartmentController::class, 'program'])->name('programs.show');

// Admissions
Route::get('/admissions', [AdmissionController::class, 'index'])->name('admissions');
Route::get('/tuition-fees', [AdmissionController::class, 'tuitionFees'])->name('admissions.fees');
Route::get('/financial-aid', [AdmissionController::class, 'financialAid'])->name('admissions.financial-aid');
Route::get('/admission-undergraduate', [AdmissionController::class, 'undergraduate'])->name('admissions.undergraduate');
Route::get('/admission-graduate', [AdmissionController::class, 'graduate'])->name('admissions.graduate');
Route::post('/admissions/inquiry', [AdmissionController::class, 'storeInquiry'])
    ->middleware('throttle:10,1')->name('admissions.inquiry');

// Faculty & people (legacy URLs preserved)
Route::get('/faculty', [FacultyController::class, 'index'])->name('faculty.index');
Route::get('/faculty/deans', [FacultyController::class, 'deans'])->name('faculty.deans');
// "/faculty/staff" was never the right address for the Registrar. The page now
// lives where it belongs; the old path keeps working for existing links.
Route::permanentRedirect('/faculty/staff', '/administration');
Route::get('/administration', [FacultyController::class, 'staff'])->name('faculty.staff');
Route::get('/faculties/{person:slug}', [FacultyController::class, 'show'])->name('faculties.show');
Route::get('/officers/{person:slug}', [FacultyController::class, 'show'])->name('officers.show');
Route::get('/offices/{person:slug}', [FacultyController::class, 'show'])->name('offices.show')
    ->missing(function (Request $request) {
        $page = match ($request->route('person')) {
            'vice-chancellor' => 'office-vice-chancellor',
            'pro-vc' => 'office-pro-vc',
            'treasurer' => 'office-treasurer',
            'registrar' => 'office-registrar',
            'controller_of_examinations' => 'office-controller',
            'director_of_accounts' => 'office-finance-accounts',
            'library' => 'library',
            'admissions' => 'office-admission',
            'iqac' => 'iqac',
            default => abort(404),
        };

        return redirect()->route('pages.show', $page, 301);
    });
Route::get('/advisers/{person:slug}', [FacultyController::class, 'show'])->name('advisers.show');

// Notices
Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
Route::get('/notices/{notice:slug}', [NoticeController::class, 'show'])->name('notices.show');

// News
Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{news:slug}', [NewsController::class, 'show'])->name('news.show');

// Events
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');

// Research
Route::get('/research', [ResearchController::class, 'index'])->name('research.index');
Route::get('/research/{research:slug}', [ResearchController::class, 'show'])->name('research.show');

// Alumni
Route::get('/alumni', [AlumniController::class, 'index'])->name('alumni.index');
Route::get('/alumni/{alumnus:slug}', [AlumniController::class, 'show'])->name('alumni.show');

// Gallery (legacy path /galleries)
Route::get('/galleries', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/galleries/{album:slug}', [GalleryController::class, 'show'])->name('gallery.show');

// Downloads
Route::get('/downloads', [DownloadController::class, 'index'])->name('downloads.index');

// Contact
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:10,1')->name('contact.store');

// Search
Route::get('/search', [SearchController::class, 'index'])->name('search');

// Editable CMS pages (About, Offices, Admissions info, policies, etc.).
// Registered last so every specific route above wins first; the controller
// 404s any slug without a published page. `admin` is excluded so it can never
// shadow the Filament panel.
Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '(?!admin)[a-z0-9][a-z0-9\-]*')
    ->name('pages.show');
