<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves a valid XML sitemap', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('content-type', 'application/xml')
        ->assertSee('<urlset', false)
        ->assertSee(url('/'), false);
});

it('301-redirects legacy admission URLs', function () {
    $this->get('/apply-admission')->assertRedirect(url('/admissions'))->assertStatus(301);
    $this->get('/undergraduate-program')->assertStatus(301);
    $this->get('/location')->assertRedirect(url('/contact'));
});

it('sends security headers on public responses', function () {
    $response = $this->get('/');
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

it('renders SEO meta and organization schema', function () {
    $this->get('/')
        ->assertSee('property="og:title"', false)
        ->assertSee('rel="canonical"', false)
        ->assertSee('CollegeOrUniversity', false);
});

it('shows a 404 that belongs to the site and helps you leave it', function () {
    $response = $this->get('/definitely-not-a-real-page-xyz')
        ->assertNotFound()
        ->assertSee('We cannot find that page')
        ->assertSee('Page not found — NPI University of Bangladesh', escape: false);

    // The point of the page is that a lost visitor is not stranded: the site's
    // own chrome around them, the search that finds a moved page faster than
    // guessing its address, and a way into the main sections.
    $response->assertSee('site-foot', escape: false);
    $response->assertSee('Search programmes, people, notices and research', escape: false);
    $response->assertSee(url('/admissions'), escape: false);
});

it('keeps the 500 page standalone, so a broken site can still render it', function () {
    // It must not reach for menus or settings — those may be exactly what
    // failed. Rendering it in isolation is the check that it never will.
    $html = view('errors.500')->render();

    expect($html)->toContain('Something went wrong')
        ->and($html)->not->toContain('site-foot');
});
