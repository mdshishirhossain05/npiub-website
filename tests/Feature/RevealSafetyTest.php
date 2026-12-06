<?php

/**
 * The scroll-reveal animation hid a third of every page and then relied on a
 * script to put it back.
 *
 * `[data-reveal] { opacity: 0 }` was written unscoped, so the hiding happened
 * whatever else was true. If the bundle failed to load, or threw before
 * reaching the observer, or the browser had no IntersectionObserver, or the
 * page was drawn inside a frame that never scrolls, nothing ever added
 * `is-revealed` — and the content did not appear unanimated, it did not appear
 * at all. A section correct in the markup reads on screen as blank.
 *
 * Content is now hidden only once the browser has said, before paint, that it
 * has what is needed to show it again.
 */
it('hides nothing until something has promised to show it again', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('.js-reveal [data-reveal] { opacity: 0;')
        ->and($css)->not->toContain("\n[data-reveal] { opacity: 0;");

    // The hidden state and the reduced-motion exception are both scoped, or
    // the exception would stop applying to the rule it exists to override.
    expect($css)->toContain('@media (prefers-reduced-motion: reduce) { .js-reveal [data-reveal]');
});

it('turns the hiding on before paint, and only where it can be undone', function () {
    $layout = file_get_contents(resource_path('views/components/layouts/app.blade.php'));

    // In the head, so there is no flash of content that then disappears.
    [$head] = explode('</head>', $layout, 2);

    expect($head)->toContain("'IntersectionObserver' in window")
        ->and($head)->toContain("classList.add('js-reveal')");
});

it('un-hides everything if the bundle never runs', function () {
    // The dead man's switch. Without it, a blocked or broken bundle leaves the
    // page permanently blank rather than permanently unanimated.
    $layout = file_get_contents(resource_path('views/components/layouts/app.blade.php'));
    $js = file_get_contents(resource_path('js/app.js'));

    expect($layout)->toContain('window.__npiubReveal')
        ->and($layout)->toContain("classList.remove('js-reveal')")
        ->and($js)->toContain('window.__npiubReveal = true;');
});

it('reveals a section taller than the screen', function () {
    // threshold was a fraction of the element, so a section taller than about
    // eight screens could never show twelve per cent of itself at once.
    $js = file_get_contents(resource_path('js/app.js'));

    expect($js)->toContain('threshold: 0,')
        ->and($js)->not->toContain('threshold: 0.12');
});
