<?php

use App\Filament\Pages\ContactSettings;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// The same fact was written at every place it was shown, and the copies had
// drifted: the contact page offered "+880 1XXX-XXXXXX" while the admissions
// page and the automatic emails gave the real number, and the address appeared
// three different ways. A placeholder shaped like a phone number is the worst
// of them — it does not read as unfinished, it reads as the university's
// number.

it('gives the same phone number on every page that shows one', function () {
    $pages = ['/contact', '/admissions'];

    $phone = SiteSetting::DEFAULTS['contact']['phone'];

    foreach ($pages as $page) {
        $this->get($page)->assertOk()->assertSee($phone);
    }
});

it('never shows a placeholder shaped like a real phone number', function () {
    foreach (['/contact', '/admissions', '/'] as $page) {
        $this->get($page)->assertOk()->assertDontSee('XXX-XXXXXX');
    }
});

it('gives the same address in the footer and on the contact page', function () {
    $address = SiteSetting::DEFAULTS['contact']['address'];

    $this->get('/contact')->assertOk()->assertSee($address);
    // The footer is on every page, so any page proves it.
    $this->get('/')->assertOk()->assertSee($address);
});

it('prefers what somebody entered over the fallback', function () {
    SiteSetting::create(['group' => 'contact', 'key' => 'phone', 'value' => '02-9999999', 'type' => 'text']);

    $this->get('/contact')
        ->assertOk()
        ->assertSee('02-9999999')
        ->assertDontSee(SiteSetting::DEFAULTS['contact']['phone']);
});

it('still lets a caller ask for no fallback at all', function () {
    expect(SiteSetting::get('contact', 'phone', null, false))->toBeNull()
        ->and(SiteSetting::get('contact', 'phone'))->toBe(SiteSetting::DEFAULTS['contact']['phone']);
});

it('takes the footer phone numbers from the settings too', function () {
    // Both were printed straight into the footer template, so changing the
    // number in the admin panel left the old one on every page of the site.
    SiteSetting::create(['group' => 'contact', 'key' => 'phone', 'value' => '02-1111111', 'type' => 'text']);
    SiteSetting::create(['group' => 'contact', 'key' => 'phone_alt', 'value' => '02-2222222', 'type' => 'text']);

    $this->get('/')
        ->assertOk()
        ->assertSee('02-1111111')
        ->assertSee('02-2222222')
        ->assertDontSee(SiteSetting::DEFAULTS['contact']['phone'])
        ->assertDontSee(SiteSetting::DEFAULTS['contact']['phone_alt']);
});

it('offers the admin form the same defaults the site falls back to', function () {
    // The form kept its own list, with a different address and different
    // office hours, so it pre-filled one thing while the pages showed another.
    $reflected = new ReflectionMethod(ContactSettings::class, 'keys');
    $reflected->setAccessible(true);

    $keys = $reflected->invoke(null);

    foreach (SiteSetting::DEFAULTS['contact'] as $key => $value) {
        expect($keys[$key])->toBe($value);
    }
});
