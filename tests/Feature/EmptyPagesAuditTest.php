<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Five published pages still tell every visitor "Content for X will be
 * published soon. This page is managed from the admin panel." — Admission
 * Procedure, Eligibility Criteria, International Students, Student Affairs and
 * the Accounts Office. They are in no menu, so nothing led anybody to look.
 *
 * The audit checked for *blank* content, which is the wrong test twice over:
 * it misses the placeholder, which is not blank, and it fires on every section
 * index, whose content box is never printed because a controller draws the
 * page. A report that raises the same six false alarms every run is a report
 * nobody reads the real line in.
 */
it('names the pages still promising content, so somebody can decide', function () {
    Page::updateOrCreate(['slug' => 'admission-procedure'], [
        'title' => 'Admission Procedure', 'is_published' => true,
        'content' => '<p>Content for “Admission Procedure” will be published soon. This page is managed from the admin panel.</p>',
    ]);

    $this->artisan('npiub:audit')
        ->expectsOutputToContain('will be published soon')
        ->expectsOutputToContain('admission-procedure')
        ->assertSuccessful();
});

it('says nothing about a section index whose controller draws the page', function () {
    // /academics draws the faculties and never prints its content box, so an
    // empty one there is correct rather than a fault.
    Page::updateOrCreate(['slug' => 'academics'], ['title' => 'Academics', 'is_published' => true, 'content' => null]);
    Page::updateOrCreate(['slug' => 'news'], ['title' => 'News', 'is_published' => true, 'content' => null]);

    // Nor about a section heading row, which is a title and a standfirst for a
    // section and is a 404 at its own slug by design.
    Page::updateOrCreate(['slug' => 'faculty-deans'], ['title' => 'Deans of Faculty', 'is_published' => true, 'content' => null]);

    $this->artisan('npiub:audit')
        ->doesntExpectOutputToContain('Published pages with nothing in them')
        ->assertSuccessful();
});

it('still names a page that is genuinely empty and genuinely reachable', function () {
    Page::create(['title' => 'A Real Page', 'slug' => 'a-real-page', 'is_published' => true, 'content' => null]);

    $this->artisan('npiub:audit')
        ->expectsOutputToContain('Published pages with nothing in them')
        ->expectsOutputToContain('a-real-page')
        ->assertSuccessful();
});

it('passes an unpublished draft over', function () {
    // A page taken down is the university deciding, not a fault to report.
    Page::create([
        'title' => 'A Draft', 'slug' => 'a-draft', 'is_published' => false,
        'content' => '<p>Content for “A Draft” will be published soon.</p>',
    ]);

    $this->artisan('npiub:audit')
        ->doesntExpectOutputToContain('a-draft')
        ->assertSuccessful();
});
