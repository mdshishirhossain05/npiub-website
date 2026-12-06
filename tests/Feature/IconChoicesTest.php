<?php

use App\Support\IconChoices;

// The icon dropdowns rendered at wildly different sizes because the markup was
// sized with utility classes. Tailwind compiles the classes it finds by reading
// source files, and this markup is assembled in a PHP string it never reads, so
// "w-5 h-5" was written and never existed. A heroicon carries no width or
// height of its own, so each icon then took whatever size it was given.

it('gives every icon the same size, in a way that cannot be compiled away', function () {
    $options = IconChoices::options();

    expect($options)->not->toBeEmpty();

    foreach ($options as $name => $html) {
        expect($html)->toContain('width:1.25rem')
            ->and($html)->toContain('height:1.25rem')
            ->and($html)->toContain('<svg');
    }
});

it('sizes the icons with styles rather than utility classes', function () {
    foreach (IconChoices::options() as $html) {
        // The exact classes that silently did nothing.
        expect($html)->not->toContain('w-5')
            ->and($html)->not->toContain('h-5');
    }
});

it('sets the label text size too, so rows do not vary in height', function () {
    foreach (IconChoices::options() as $html) {
        expect($html)->toContain('font-size:.875rem')
            ->and($html)->toContain('line-height:1.25rem');
    }
});

it('offers an option for every icon it knows about', function () {
    expect(array_keys(IconChoices::options()))->toBe(IconChoices::names());
});
