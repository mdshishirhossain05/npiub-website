<?php

/**
 * The crest used to hang out of the masthead and across the row of menu items
 * below it: 132px tall, which was exactly the two 66px bands added together,
 * absolutely positioned and painted on a white plate over whatever was under it.
 *
 * It cleared the menu by luck. Rename a menu item longer — "Offices" became
 * "Offices & Administration" in the admin panel — and the centred row grew, its
 * left edge moved left, and "About" went under the crest: six pixels of overlap
 * at 1280, 1368, 1440 and 1600, sixteen at 1180.
 *
 * Two fixes were tried before this one. The first reserved the crest's width in
 * the menu row between 941px and 1139px only. The second reserved it at every
 * width. Both were arithmetic keeping two overlapping things apart.
 *
 * The crest sits inside the name row now, at its own size. Nothing overhangs the
 * menu, so no menu label can reach it and there is nothing left to reserve —
 * which is why these tests check the structure rather than the measurements.
 */
function masthead(): string
{
    return file_get_contents(base_path('resources/css/app.css'));
}

it('keeps the crest inside the name row, not hanging over the menu', function () {
    $css = masthead();

    // No absolutely-positioned crest, and no plate behind it: the PNG has an
    // alpha channel, so the white box was only ever background and padding.
    expect($css)->not->toContain('.medallion')
        ->and($css)->toContain('.mast-crest { width: 74px; height: 74px;')
        ->and($css)->toMatch('/\.mast-head-in \{[^}]*display: flex/');
});

it('reserves nothing in the menu row, because nothing overhangs it', function () {
    $css = masthead();

    // Both failed fixes are gone, along with the tokens that existed only to
    // measure the gap they were keeping.
    expect($css)->not->toContain('@media (min-width: 941px) and (max-width: 1139px)')
        ->and($css)->not->toMatch('/\.mast-nav-wrap \{[^}]*padding-left/')
        ->and($css)->not->toMatch('/--crest-w:\s*\d/')
        ->and($css)->not->toMatch('/--iems-w:\s*\d/');
});

it('closes the gaps between items before the row can outgrow its line', function () {
    // A narrower desktop window shrinks the gaps rather than wrapping the row.
    $css = masthead();

    expect($css)->toContain('gap: var(--nav-gap);')
        ->and($css)->toContain('@media (max-width: 1180px) { :root { --nav-gap: 18px; } }')
        ->and($css)->toContain('@media (max-width: 1060px)');
});

it('keeps the portal button in the menu row rather than over it', function () {
    // The same fault as the crest, at the other end of the same row: the i-EMS
    // button was position:absolute pinned to the right edge, painted on top of
    // the menu with nothing reserving its space. It was never caught because
    // the mock-ups carried five or six menu items. The university has seven,
    // and with those it met "Quick Links" at 968px and overlapped it at 960px.
    //
    // In the flow the row measures it, so they cannot occupy the same place
    // whatever anybody renames a menu item to. Checked at every width from
    // 1920px down to 941px in a browser: tightest gap 21px, nothing overflows.
    $css = masthead();

    // margin-left: auto held it right while the list was its natural width.
    // The list takes the whole line now (flex: 1), so it does the pushing and
    // the button only needs the same room between itself and the last label
    // that the labels keep between each other.
    // Filled, because it is a button and the outline did not say so: a
    // 34%-white hairline on a green band reads as a link somebody has drawn a
    // box around.
    //
    // It was filled in gold first, on the reasoning that gold was the site's
    // one accent outside the green family. The owner's judgement was that a
    // gold chip in the menu row reads as decoration rather than as a control,
    // and asked for a light fill that belongs to the university's own
    // colours. It takes the site's paper (--ground) with the dark brand green
    // for its label — the two colours every page is already made of, so the
    // button sits inside the palette rather than on top of it.
    //
    // Measured on the built stylesheet against the band it sits on: the chip
    // is 7.87:1 against the nav band, past the 3:1 a control needs to read as
    // one, and its label is 14.44:1 against the chip.
    expect($css)->toMatch('/\.nav-iems \{[^}]*background: var\(--ground\)/')
        ->and($css)->toMatch('/\.nav-iems \{[^}]*color: var\(--green\)/')
        ->and($css)->not->toMatch('/\.nav-iems \{[^}]*border: 1px solid rgba\(255,255,255/')
        ->and($css)->toMatch('/\.nav-iems \{[^}]*margin-left: var\(--nav-gap\)/')
        ->and($css)->not->toMatch('/\.nav-iems \{[^}]*position: absolute/')
        // The button goes before the menu does: "i-EMS Portal" is in the
        // utility strip above at these widths, so this is the shortcut and
        // not the way in.
        //
        // 1000px from a measurement, and the first measurement was wrong in a
        // way worth keeping. .mast-nav carries min-width: 0, so under pressure
        // the list's *box* shrinks while the items inside it will not — the
        // box reports a comfortable 13px beside the button at every width
        // while the last label is already sitting under it. Measured against
        // the box the button looked safe to 941px; measured against the last
        // item it begins to overlap at 962px. Measure what is drawn, not what
        // contains it — the same mistake, somewhere new, as the crest that was
        // kept off the menu by arithmetic until somebody renamed a label.
        ->and($css)->toContain('@media (max-width: 1000px) { .nav-iems { display: none; } }');
});

it('spreads the menu across the row instead of leaving a hole in it', function () {
    // Seven items packed to the left filled 84% of the line and left 112px of
    // nothing before the portal button — measured in a browser at 1920px with
    // the university's own menu labels. Reading across you met the menu, then
    // a gap, then a button, which is what made the row look unfinished.
    //
    // flex: 1 hands the list the line; space-between opens the items into it;
    // --nav-gap stops being the spacing and becomes the *minimum* spacing, so
    // the labels still cannot touch once the window is too narrow to spread.
    // Checked at every width from 1920px to 941px: tightest gap 13px, nothing
    // overflows and the row never wraps.
    $css = masthead();

    expect($css)->toMatch('/\.mast-nav \{[^}]*flex: 1/')
        ->and($css)->toMatch('/\.mast-nav \{[^}]*justify-content: space-between/')
        ->and($css)->toMatch('/\.mast-nav \{[^}]*gap: var\(--nav-gap\)/');
});

it('writes the menu row against its own band, not against paper', function () {
    // The band carries the crest green now, so every colour in the row had to
    // move with it. The hover underline is the one that would have failed
    // quietly: it was var(--green) on what is now a green band.
    //
    // Three values moved again afterwards, at the owner's reading of the row
    // as too pale. The band is --action, the same green as the Apply button
    // across from it, rather than --navy: two greens a shade apart in one
    // masthead read as a mistake, and one of them being the call to action
    // decides which survives. The labels are #ffffff rather than 88% of it —
    // 88% white is how a row of menu items ends up looking switched off — and
    // the underline follows them, because gold on a green band was the one
    // accent nothing else in the row was using.
    $css = masthead();

    expect($css)->toMatch('/\.mast-nav-band \{[^}]*background: var\(--action\)/')
        ->and($css)->toMatch('/\.mast-nav > li > a \{[^}]*color: #ffffff/')
        ->and($css)->toMatch('/\.mast-nav > li > a::after \{[^}]*background: #ffffff/')
        // The portal button was white on the band when the band first went
        // green. It is filled now, so its label is the dark brand green on
        // paper rather than white on the band — see the button's own test
        // above, which is where its colours belong.
        ->and($css)->toMatch('/\.nav-iems \{[^}]*color: var\(--green\)/');
});

it('gives the utility strip the band’s colour, not the page’s darkest slab', function () {
    // This test used to require a surface token here, and the reason it gave
    // was sound: the strip once opened every page as the heaviest band on
    // the screen, for a row of secondary links.
    //
    // The owner has asked for it to carry the nav band's green, and the
    // objection does not transfer. What it was aimed at was a slab darker
    // than anything else in the header; --action is the colour the row below
    // already is, so the strip joins the header's own green rather than
    // introducing a heavier one. --navy-deep, the value that complaint was
    // actually about, is still refused.
    //
    // The text is full white, the same as the nav labels. It was 72% white
    // so the quietest row would not compete with the menu; the owner saw two
    // different whites on two rows of one green and asked for one. The strip
    // stays quieter by size and weight, not by colour.
    $css = masthead();

    expect($css)->toMatch('/\.u-bar \{[^}]*background: var\(--action\)/')
        ->and($css)->toMatch('/\.u-bar \{[^}]*color: #ffffff;/')
        ->and($css)->not->toMatch('/\.u-bar \{[^}]*background: var\(--navy-deep\)/')
        // The same green as the band below it, not a second one.
        ->and($css)->toMatch('/\.mast-nav-band \{[^}]*background: var\(--action\)/');
});

it('gives the burger a colour that exists on the row it sits in', function () {
    // Three white lines on the white name row: left from when that row was a
    // green slab. It is the only way into the menu on a phone.
    //
    // Both of these moved together once, by my misreading of a screenshot,
    // and moved back together. That is the point of asserting the pair: the
    // test fails the moment the burger and the row it sits in disagree, in
    // either direction.
    $css = masthead();

    expect($css)->toMatch('/\.mast-head \{[^}]*background: var\(--surface\)/')
        ->and($css)->toMatch('/\.burger \{[^}]*color: var\(--ink\)/');
});

it('keeps the panel under the last items inside the window', function () {
    // A 320px panel centred under the last item hangs off the right of the
    // screen, which it did at 941px and 960px before any of this.
    $css = masthead();

    expect($css)->toContain('.mast-nav > li:nth-last-child(-n+2) .mast-drop { left: auto; right: 0;');
});
