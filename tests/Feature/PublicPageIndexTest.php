<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists published CMS pages in the catalogue and sitemap and excludes drafts', function () {
    Page::create(['title' => 'Library reading room', 'slug' => 'reading-room', 'is_published' => true]);
    Page::create(['title' => 'Library draft', 'slug' => 'reading-draft', 'is_published' => false]);

    $this->get('/navigation/pages?q=Library')
        ->assertOk()
        ->assertSee('Library reading room')
        ->assertDontSee('Library draft');

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('/reading-room')
        ->assertDontSee('/reading-draft');
});
