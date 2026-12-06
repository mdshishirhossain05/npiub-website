<?php

use App\Filament\Pages\PageHeaderSettings;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Page;
use App\Models\Person;
use App\Models\Program;
use App\Models\SiteSetting;
use App\Models\Slider;
use App\Support\Masthead;
use App\Support\Picture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

function chooseMasthead(string $style): void
{
    SiteSetting::updateOrCreate(
        ['group' => Masthead::GROUP, 'key' => Masthead::KEY],
        ['value' => $style, 'type' => 'text'],
    );
}

function departmentWithFacts(): Department
{
    $head = Person::create([
        'type' => Person::TYPE_FACULTY,
        'name' => 'Dr. Rafiqul Islam',
        'slug' => 'rafiqul-islam-mh',
        'position' => 'Associate Professor',
        'is_active' => true,
    ]);

    $faculty = Faculty::create([
        'name' => 'Faculty of Engineering',
        'slug' => 'engineering-mh',
        'is_active' => true,
    ]);

    $department = Department::create([
        'name' => 'Computer Science & Engineering',
        'slug' => 'cse-mh',
        'faculty_id' => $faculty->id,
        'established_year' => 2015,
        'head_person_id' => $head->id,
        'summary' => 'A department that teaches computing.',
        'is_active' => true,
    ]);

    foreach (['BSc in CSE', 'MSc in CSE'] as $i => $name) {
        Program::create([
            'name' => $name,
            'slug' => 'prog-mh-'.$i,
            'department_id' => $department->id,
            'level' => 'undergraduate',
            'is_active' => true,
        ]);
    }

    return $department;
}

// Three arrangements, all full-bleed, and they differ by structure rather than
// by where a box of words sits: the frames named down the side, a column floor
// to ceiling beside the picture, the frames shown as pictures you can click.
// The earlier set moved a box around and called the result three designs.

it('opens the home page on the named index, by default', function () {
    expect(Masthead::current())->toBe('index');

    $this->get('/')->assertOk()
        ->assertSee('fh--index', false)
        ->assertSee('fh-scrim', false);

});

it('lists the frames by name, where there is more than one to list', function () {
    // Rendered rather than read off the template: the list is built from the
    // frames, so the only honest test is one that gives it frames.
    $slides = [
        ['image' => '/a.jpg', 'kicker' => 'Admissions 2026', 'title' => 'Admissions for Spring 2026 are open.'],
        ['image' => '/b.jpg', 'kicker' => 'Engineering', 'title' => 'Engineering that Bangladesh can build on.'],
    ];

    $html = $this->blade('<x-hero style="index" :slides="$slides" />', ['slides' => $slides]);

    $html->assertSee('class="fh-index"', false)
        ->assertSee('Admissions 2026', false)
        ->assertSee('Engineering', false)
        // Numbered in order, and no anonymous dots anywhere.
        ->assertSee('>01<', false)
        ->assertSee('>02<', false)
        ->assertDontSee('fh-controls', false);
});

it('falls back to the head of the headline when a slide has no short name', function () {
    $slides = [
        ['image' => '/a.jpg', 'title' => 'Admissions for Spring 2026 are open.'],
        ['image' => '/b.jpg', 'title' => 'Engineering that Bangladesh can build on.'],
    ];

    $this->blade('<x-hero style="deck" :slides="$slides" />', ['slides' => $slides])
        ->assertSee('Admissions for Spring', false);
});

it('offers exactly the arrangements it documents', function () {
    expect(array_keys(Masthead::STYLES))
        ->toBe(['index', 'curtain', 'deck']);

    // Every one of them has to be describable to somebody choosing in the
    // admin, or it has no business being on the list.
    foreach (Masthead::STYLES as $name => $s) {
        expect($s)->toHaveKeys(['label', 'note', 'covers'])
            ->and($s['note'])->not->toBe('')
            ->and($s['covers'])->not->toBe('');
    }
});

it('names every frame rather than hiding it behind a dot', function () {
    // The point of the index and the deck: a reader can see what else is here.
    // A row of identical dots says how many there are and nothing else.
    foreach (['index', 'deck'] as $style) {
        chooseMasthead($style);

        $this->get('/')->assertOk()
            ->assertSee('fh--'.$style, false)
            ->assertDontSee('fh-controls', false);
    }
});

it('gives the picture the whole frame under the column', function () {
    // The words stand beside the photograph, not on it, and the photograph runs
    // the full height of the section — the one arrangement that never trims it
    // top or bottom.
    chooseMasthead('curtain');

    $this->get('/')->assertOk()
        ->assertSee('fh--curtain', false)
        ->assertDontSee('fh-scrim', false);
});

it('measures the shade against itself, not against the photograph', function () {
    // The scrim is directional and reaches the top of the words. A flat wash
    // over the whole frame deadens the picture; no wash at all cannot promise
    // a reader anything, because photographs change and letters do not.
    $css = file_get_contents(base_path('resources/css/app.css'));

    // Opaque where the letters are, gone before the middle of the frame.
    //
    // The deck's ramp was raised after measuring it. The headline was legible
    // along the bottom only because the convocation photograph happens to be
    // dark there — 4.60:1 at worst on a desktop, 3.57:1 on a phone with 5.7%
    // of the band failing outright — and the next picture the university
    // uploads puts its bright part somewhere else. It reaches .92 a fifth of
    // the way up where it was .88 at a sixth, .78 a third of the way where it
    // was .62, and fades out at 78% rather than 72%. Measured again after the
    // build on the same image: 11.16:1 and 8.73:1, nothing under 4.5:1.
    expect($css)->toContain('rgba(3,10,7,.93) 0%')
        ->and($css)->toContain('transparent 78%')
        ->and($css)->toContain('rgba(3,10,7,.95) 0%')
        ->and($css)->toContain('rgba(3,10,7,.78) 34%');
});

// Performance. This is the largest image on the site, so it decides how fast
// the page appears to load.

it('serves the picture as an image, not as a stylesheet background', function () {
    // A background image is invisible to the browser's preload scanner and
    // cannot carry fetchpriority. Replacing one with an <img> has been measured
    // at around a third off the largest-paint time.
    $view = file_get_contents(resource_path('views/components/hero.blade.php'));

    expect($view)->toContain('class="fh-pic')
        ->and($view)->not->toContain('background-image');
});

it('marks the first frame high priority and lets the rest wait', function () {
    $department = departmentWithFacts();

    $html = $this->get('/departments/'.$department->slug)->assertOk()->getContent();

    // One high-priority image per page, and this is the one.
    expect(substr_count($html, 'fetchpriority="high"'))->toBeLessThanOrEqual(1);

    $view = file_get_contents(resource_path('views/components/hero.blade.php'));

    expect($view)->toContain('loading="lazy"');
});

// A full-width picture is cropped at every window size, and the part it drops
// is a decision somebody has to make.

it('keeps the part of the photograph the uploader chose', function () {
    expect(Masthead::focus('top'))->toBe('top')
        ->and(Masthead::focus('bottom'))->toBe('bottom')
        ->and(Masthead::focus(null))->toBe('center')
        ->and(Masthead::focus('sideways'))->toBe('center');
});

it('asks for the focal point on both kinds of upload', function () {
    $slider = file_get_contents(app_path('Filament/Resources/Sliders/Schemas/SliderForm.php'));
    $dept = file_get_contents(app_path('Filament/Resources/Departments/Schemas/DepartmentForm.php'));

    expect($slider)->toContain("Select::make('focal')")
        ->and($dept)->toContain("Select::make('hero_focal')");
});

// The slideshow.

it('can still be stopped, without a button in the way', function () {
    foreach (range(1, 2) as $i) {
        Slider::create(['title' => 'Slide '.$i, 'sort_order' => $i, 'is_active' => true]);
    }

    $view = file_get_contents(resource_path('views/components/hero.blade.php'));

    // The pause button was not wanted. What answers most of the objection
    // remains: the pointer holds it, choosing a frame stops the clock for
    // good, and a reader who has asked for less movement never sees it start.
    expect($view)->not->toContain('fh-play')
        ->and($view)->toContain('@mouseenter="hold()"')
        // Choosing a frame restarts the clock rather than killing it: one tap
        // stopping everything for the rest of the visit looked exactly like a
        // broken control, which is what it was reported as.
        ->and($view)->toContain('this.resume();')
        ->and($view)->not->toContain('this.playing = false; this.hold();')
        ->and($view)->toContain('prefers-reduced-motion');
});

it('does not draw slideshow controls for a single picture', function () {
    $html = $this->get('/departments/'.departmentWithFacts()->slug)->assertOk()->getContent();

    expect($html)->toContain('is-single')
        ->and($html)->not->toContain('fh-controls');
});

it('puts the first frame in the markup that arrives', function () {
    // Alpine swaps the words afterwards; the headline a search engine reads has
    // to be in the HTML itself.
    $this->get('/')->assertOk()->assertSee('<h1 class="fh-title"', false)->assertSee('The first convocation');
});

// A department page.

it('states the facts under the name instead of a slogan', function () {
    $html = $this->get('/departments/'.departmentWithFacts()->slug)->assertOk()->getContent();

    expect($html)->toContain('fh-facts')
        ->and($html)->toContain('Established 2015')
        ->and($html)->toContain('Two Programmes')
        ->and($html)->toContain('Head: Dr. Rafiqul Islam');
});

it('does not print the faculty twice, nor what it does twice', function () {
    $html = $this->get('/departments/'.departmentWithFacts()->slug)->assertOk()->getContent();

    expect(substr_count($html, 'Faculty of Engineering'))->toBe(1)
        ->and($html)->not->toContain('dabout2-lead');
});

it('makes something of the frame when nothing has been uploaded', function () {
    $bare = Department::create(['name' => 'Civil Engineering', 'slug' => 'civil-mh', 'is_active' => true]);

    $html = $this->get('/departments/'.$bare->slug)->assertOk()->getContent();

    expect($html)->toContain('no-photo')
        ->and($html)->toContain('fh-seal');
});

it('leaves a fact out rather than printing a gap', function () {
    expect(Masthead::ledger(['Faculty of Arts', null, '', '  ', 'Established 2015']))
        ->toBe(['Faculty of Arts', 'Established 2015']);
});

it('spells small numbers out the way a calendar would', function () {
    expect(Masthead::count(1, 'Programme', 'Programmes'))->toBe('One Programme')
        ->and(Masthead::count(4, 'Programme', 'Programmes'))->toBe('Four Programmes')
        ->and(Masthead::count(14, 'Programme', 'Programmes'))->toBe('14 Programmes')
        ->and(Masthead::count(0, 'Programme', 'Programmes'))->toBeNull();
});

// Everything the three replaced is gone, not merely unreachable.

it('leaves none of the ten earlier arrangements behind', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    // Including the three this set replaced: a box of words at the foot of the
    // picture, in its corner, or in a band beneath it. One idea, three margins.
    foreach ([
        '.dhero', '.xhero', '.mh--', '.rec-facts', '.fp-grid', '.hero-slide',
        '.fh--bottom', '.fh--plate', '.fh--split',
    ] as $dead) {
        expect($css)->not->toContain($dead);
    }

    foreach (['masthead.blade.php', 'front-page.blade.php', 'masthead/record.blade.php'] as $gone) {
        expect(file_exists(resource_path('views/components/'.$gone)))->toBeFalse();
    }
});

it('falls back to the shipped look for a style that no longer exists', function () {
    chooseMasthead('overlap');

    expect(Masthead::current())->toBe('index');

    $this->get('/')->assertOk()->assertSee('fh--index', false);
});

it('moves a site off a retired arrangement rather than resetting it', function () {
    // A deployment that quietly changes how somebody's front page looks is a
    // deployment nobody trusts. Each retired arrangement goes to its nearest
    // survivor, so the site it was chosen for still resembles itself.
    foreach (['bottom' => 'index', 'plate' => 'curtain', 'split' => 'curtain'] as $was => $now) {
        DB::table('site_settings')->updateOrInsert(
            ['group' => Masthead::GROUP, 'key' => Masthead::KEY],
            ['value' => $was, 'type' => 'text', 'created_at' => now(), 'updated_at' => now()],
        );

        (require database_path('migrations/2026_09_19_000002_retire_the_three_boxed_arrangements.php'))->up();

        expect(DB::table('site_settings')
            ->where('group', Masthead::GROUP)->where('key', Masthead::KEY)
            ->value('value'))->toBe($now);
    }
});

// The panel page.

it('opens on whatever the site is currently serving, for each surface', function () {
    chooseMasthead('deck');

    $page = new PageHeaderSettings;
    $page->mount();

    expect($page->styles['home'])->toBe('deck')
        // A surface nobody has set follows the home page, so splitting one
        // setting into two changes nothing on anybody's site until they choose.
        ->and($page->styles['department'])->toBe('deck')
        ->and($page->isUnsaved())->toBeFalse();
});

it('lets the home page and the department pages differ', function () {
    // They carry different pictures: a slider of whatever the university
    // chooses, and one photograph that is often not there at all.
    chooseMasthead('index');

    $page = new PageHeaderSettings;
    $page->mount();
    $page->choose('department', 'curtain');

    expect($page->isUnsaved())->toBeTrue();

    $page->save();

    expect(Masthead::current('home'))->toBe('index')
        ->and(Masthead::current('department'))->toBe('curtain');

    // And the department page actually opens on its own choice.
    $this->get('/')->assertOk()->assertSee('fh--index', false);
    $this->get('/departments/'.departmentWithFacts()->slug)->assertOk()->assertSee('fh--curtain', false);
});

it('warns while a choice is on screen but not yet saved', function () {
    $page = new PageHeaderSettings;
    $page->mount();
    $page->choose('home', 'curtain');

    expect($page->isUnsaved())->toBeTrue();

    $page->save();

    expect($page->isUnsaved())->toBeFalse()
        ->and(Masthead::current())->toBe('curtain');
});

it('refuses a style it does not recognise', function () {
    $page = new PageHeaderSettings;
    $page->mount();
    $page->choose('home', '<script>alert(1)</script>');
    $page->choose('<script>alert(1)</script>', 'curtain');

    expect($page->styles['home'])->toBe(Masthead::DEFAULT)
        // An unknown surface is ignored rather than invented.
        ->and($page->styles)->toHaveCount(count(Masthead::SURFACES));
});

it('draws each arrangement rather than describing it', function () {
    $view = file_get_contents(resource_path('views/filament/pages/page-header-settings.blade.php'));

    // A picture of the list, of the column, and of the deck — an editor
    // choosing between three names alone is choosing blind.
    expect($view)->toContain('hs-list')
        ->and($view)->toContain('hs-column')
        ->and($view)->toContain('hs-deck')
        // And the drawing carries its own colour. Passed in through an inline
        // custom property it depended on the style attribute surviving, and a
        // panel served with a Content-Security-Policy that omits
        // 'unsafe-inline' drops exactly that — leaving three empty rectangles
        // and nothing to say why.
        ->and($view)->not->toContain('--hs-photo')
        ->and($view)->toContain('.hs-shot { position: relative; display: block; height: 158px; overflow: hidden;');
});

it('keeps the sentence under the headline in the deck', function () {
    // Cutting it left the headline with nothing under it, and a headline alone
    // over a photograph is a caption rather than an opening. The kicker and the
    // ledger stay gone: the deck names the frame, and the numbers are in the
    // plinth a screen below.
    $css = file_get_contents(base_path('resources/css/app.css'));

    // This used to assert that no rule named `.fh--deck .fh-sub` at all, as a
    // way of saying the sentence is never hidden. That was the right intent
    // written as the wrong check: one has to style the sentence to give it
    // enough reserved lines for the length the panel permits. The check is now
    // what it always meant — the sentence is not among the things switched off.
    expect($css)->toContain(".fh--deck .fh-kicker,\n.fh--deck .fh-facts { display: none; }")
        ->and($css)->not->toContain('.fh--deck .fh-sub { display: none;')
        ->and($css)->not->toContain(".fh--deck .fh-sub,\n.fh--deck .fh-facts { display: none; }");

    // And the words stop short of the deck rather than running under it — but
    // only where the deck is beside them. Stacked, that reservation squeezed
    // the text box to two pixels on a phone. The strip came down from 340px to
    // 240px with the thumbnails themselves.
    expect($css)->toContain('.fh--deck .fh-words { max-width: min(38rem, calc(100% - 240px)); }')
        ->and($css)->toContain('.fh--deck .fh-words { max-width: none; }');
});

it('offers a conversion only when that conversion was actually generated', function () {
    // Media Library builds a conversion URL from a naming convention without
    // looking to see whether the file is there, so a conversion added after an
    // upload returns a well-formed URL to nothing and the slide draws an empty
    // frame. Every page that asks for one has to ask through the guard.
    // Every view, not only the hero's: the same call appears for news covers,
    // people's photographs and the gallery, and each one breaks the same way
    // for anything uploaded before its conversion was added.
    $views = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($f) => str_ends_with($f->getFilename(), '.blade.php'));

    $unguarded = $views
        ->filter(fn ($f) => preg_match("/getFirstMediaUrl\('[^']+',\s*'/", (string) file_get_contents($f->getPathname())))
        ->map(fn ($f) => $f->getRelativePathname())
        ->values()
        ->all();

    expect($unguarded)->toBe([]);

    expect(file_get_contents(resource_path('views/pages/home.blade.php')))
        ->toContain("Picture::from(\$s, 'image', 'web')");

    // Nothing to show is null rather than a URL to a missing file.
    expect(Picture::from(new Slider, 'image', 'web'))->toBeNull()
        ->and(Picture::from(null, 'image', 'web'))->toBeNull();
});

it('lets an editor find the featured person on a standard page', function () {
    // It was hidden behind the message layout, which made it unreachable on
    // Advisor & Dean — a standard page that uses the same field for the card
    // above the deans. A field that cannot be found is a field that is not
    // there, and that is exactly how it was reported.
    $form = file_get_contents(app_path('Filament/Resources/Pages/Schemas/PageForm.php'));

    expect($form)->toContain("Select::make('feature_person_id')")
        ->and($form)->not->toContain("->visible(fn (\$get) => \$get('template') === 'leadership-message')")
        // And it says what it does on each kind of page rather than only one.
        ->and($form)->toContain('the Adviser on Advisor & Dean');
});

it('offers a stand-in adviser, but only when somebody asks for one', function () {
    // Not a migration. A migration runs on every deployment and every test
    // database, and content that appears without anybody asking for it is
    // content nobody can account for — which is what the repo's own demo
    // commands are built around, and what broke five unrelated tests when I
    // tried it the other way.
    Page::updateOrCreate(
        ['slug' => 'faculty-deans'],
        ['title' => 'Deans of Faculty', 'is_published' => true],
    );

    $this->artisan('npiub:demo-offices')->assertSuccessful();

    expect(Person::where('name', 'like', '%Sample Adviser%')->exists())->toBeFalse();

    $this->artisan('npiub:demo-offices', ['--apply' => true])->assertSuccessful();

    // The stand-in used to be attached to the faculty-deans page as well, so
    // a card for them stood above the deans. That card is gone at the
    // owner's request, so attaching them there would now make a link nothing
    // follows. They are still created, because they are an adviser and the
    // Advisory Body is a roster that cannot be judged empty.
    $adviser = Person::where('name', 'like', '%Sample Adviser%')->first();

    expect($adviser)->not->toBeNull()
        // The name says what it is. A made-up name that read like a real one
        // would stand on a public page as this university's Adviser.
        ->and($adviser->name)->toContain('Sample')
        ->and($adviser->type)->toBe(Person::TYPE_ADVISER);

    // And the deans page is left out of it entirely.
    expect(Page::where('slug', 'faculty-deans')->value('feature_person_id'))->toBeNull();

    // A real adviser is never clobbered, however many times it is run.
    Person::create(['name' => 'A Real Adviser', 'slug' => 'a-real-adviser', 'type' => Person::TYPE_ADVISER, 'position' => 'Advisor', 'is_active' => true]);
    $before = Person::where('type', Person::TYPE_ADVISER)->count();

    $this->artisan('npiub:demo-offices', ['--apply' => true])->assertSuccessful();

    expect(Person::where('type', Person::TYPE_ADVISER)->count())->toBe($before);
});

it('shows the deck as pictures alone, level with the button', function () {
    // A caption under each thumbnail was a column of cut-off words beside a
    // photograph that had already said it. The picture is the label.
    $view = file_get_contents(resource_path('views/components/hero.blade.php'));
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($view)->not->toContain('fh-deck-l')
        ->and($css)->not->toContain('fh-deck-l')
        // The name still reaches a screen reader, on the button itself.
        ->and($view)->toContain('aria-label="Show {{ $labels[$idx]');

    // The foot of the deck and the foot of the button are measured from the
    // bottom of the section by the same amount, so they sit on one line.
    expect($css)->toContain('.fh-deck { position: absolute; z-index: 3; display: flex; align-items: flex-end;')
        ->and($css)->toContain('bottom: clamp(40px, 4.6vw, 74px); }')
        ->and($css)->toContain('.fh--deck .fh-body { padding-block: 0 clamp(40px, 4.6vw, 74px); }');
});

it('has a stylesheet rule behind every arrangement offered', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    foreach (array_keys(Masthead::STYLES) as $style) {
        expect($css)->toContain('.fh--'.$style);
    }
});

// Two faults found by looking at the rendered page rather than at the CSS.

it('never paints the crest or the portal button over the menu', function () {
    // This test has been rewritten twice, each time to assert the shape of a
    // fix rather than the thing that has to be true. First it required the
    // crest's width to be reserved in the menu row between 941px and 1139px,
    // which held only for the menu labels of the day — "Offices" became
    // "Offices & Administration" and "About" went under the crest at 1280px
    // and above, with this test happy. Then it required that reservation at
    // every width.
    //
    // Both were arithmetic keeping two overlapping things apart. The crest sits
    // inside the name row now, so the menu row has nothing above it to clear,
    // and there is no measurement left to get wrong. See MastheadClearanceTest.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->not->toContain('.medallion')
        ->and($css)->not->toMatch('/\.mast-nav-wrap \{[^}]*padding-left/')
        ->and($css)->not->toContain('@media (min-width: 941px) and (max-width: 1139px)');
});

it('sizes the frame from the screen, not from a number in vh', function () {
    // A fixed height is small on a large monitor and pushes the words under the
    // fold on a laptop. The masthead above is roughly 170px and the hero takes
    // what is left, within bounds.
    $css = file_get_contents(base_path('resources/css/app.css'));

    foreach (['index', 'curtain', 'deck'] as $style) {
        expect($css)->toContain('.fh--'.$style.' { min-height: clamp(520px, calc(100svh - 170px), 860px);');
    }
});

it('gives the picture back the height the words were taking, on a phone', function () {
    // The words and the photograph compete for the same height and on a phone
    // the photograph was losing. The sentence goes and the frame grows.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('.fh--index .fh-sub { display: none; }')
        ->and($css)->toContain('.fh--index { min-height: clamp(560px, calc(100svh - 112px), 780px); }')
        ->and($css)->toContain('.fh--deck { min-height: clamp(560px, calc(100svh - 112px), 780px); }');
});

it('paints the frame control above the shade rather than under it', function () {
    // The fault that made this look broken twice: the controls sat inside
    // .fh-pics, which has z-index 0 and therefore opens a stacking context. The
    // shade is z-index 1 and 93% opaque at the foot of the frame, so they were
    // painted underneath it — working perfectly and all but invisible.
    $view = file_get_contents(resource_path('views/components/hero.blade.php'));

    $pics = substr($view, strpos($view, '<div class="fh-pics">'), strpos($view, '@if ($scrim)') - strpos($view, '<div class="fh-pics">'));

    expect($pics)->not->toContain('fh-controls')
        ->and($pics)->not->toContain('fh-index')
        ->and($pics)->not->toContain('fh-deck')
        // And no counter: the bars already say how many there are and which
        // one this is; a figure repeating it is the same fact twice.
        ->and($view)->not->toContain('fh-count');
});

it('meets the picture on a line, with nothing fading into it', function () {
    // The blend was tried and taken out again: the edge between the picture and
    // the words is the column's whole strength, and softening it took that away
    // without giving anything back.
    chooseMasthead('curtain');

    $this->get('/')->assertOk()->assertDontSee('fh-blend', false);

    expect(file_get_contents(base_path('resources/css/app.css')))->not->toContain('fh-blend');
});

// What actually separates a hero that looks made from one that looks
// assembled, and it is not the layout.

it('moves the picture, and lets the words arrive rather than appear', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    // A photograph held perfectly still for seven seconds reads as a
    // screenshot; the live frame drifts 5.5% closer over its time.
    expect($css)->toContain('.fh-pic.live { animation: fhDrift')
        ->and($css)->toContain('to { scale: 1.055; }')
        // Each line rises behind the one above it, so a change of frame reads
        // as a deliberate act instead of text being swapped out.
        ->and($css)->toContain('.fh-words > * { animation: fhRiseA')
        ->and($css)->toContain('.fh-words.alt > * { animation-name: fhRiseB; }')
        ->and($css)->toContain('.fh-words > *:nth-child(3) { animation-delay: .16s; }');
});

it('stops all of it for anyone who has asked for less movement', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    // There is more than one such block in the stylesheet; this is the one
    // that belongs to the hero.
    $block = substr($css, strpos($css, "@media (prefers-reduced-motion: reduce) {\n    .fh-pic"));
    $block = substr($block, 0, strpos($block, "\n}\n"));

    expect($block)->toContain('.fh-pic.live { animation: none; }')
        ->and($block)->toContain('.fh-words > * { animation: none; }')
        ->and($block)->toContain('.fh-index button.on .fh-index-r::after');
});

it('gives a slide a name of its own rather than cutting up its headline', function () {
    // "Admissions for Spring 2026 are open." is a sentence, and a sentence
    // cannot be a label. The arrangements that list the slides need one.
    $form = file_get_contents(app_path('Filament/Resources/Sliders/Schemas/SliderForm.php'));

    expect($form)->toContain("TextInput::make('kicker')")
        ->and($form)->toContain("->label('Short name')");

    $slide = Slider::create(['title' => 'Admissions for Spring 2026 are open.', 'kicker' => 'Admissions 2026', 'is_active' => true, 'sort_order' => 1]);

    expect($slide->fresh()->kicker)->toBe('Admissions 2026');
});

it('gives no room to a line no frame fills', function () {
    // The home hero carries a title, a sentence and a button. The name of the
    // university is in the masthead directly above it and the approval runs
    // along the top bar of every page, so neither is printed here again — and
    // an empty line must not hold its height where they used to be.
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('fh-kicker')
        ->and($html)->not->toContain('fh-facts');
});

// The hero is the university's first impression, so every frame has to take
// exactly the same room — a band that changes height every seven seconds makes
// the whole page move under the reader.

it('gives every frame the same room, without cutting a headline to fit it', function () {
    // The reserved height is what stops the button moving between slides. But
    // it was two lines at a 22ch measure, and a headline of the length the
    // panel permits wanted three at every window size — so every one of them
    // ended in an ellipsis mid-word. The measure is what had to change; the
    // clamp is only a guard against an impossible headline now.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('max-width: 32ch;')
        // Scoped to the hero: an unrelated card heading legitimately uses 22ch.
        ->and($css)->not->toContain('color: #fff; max-width: 22ch;')
        // The reserved height and the line-height were two numbers for one
        // thing, and only one of them was a variable — so a style that sets
        // the headline larger and tighter reserved the wrong number of lines
        // and the button went back to moving between slides. One number now.
        ->and($css)->toContain('--fh-lh: 1.16; line-height: var(--fh-lh);')
        // Plus the descender room below the last line, which the clamp's
        // overflow: hidden would otherwise cut off.
        ->and($css)->toContain('min-height: calc(var(--fh-lines) * var(--fh-lh) * 1em + .16em);')
        ->and($css)->toContain('padding-bottom: .16em;')
        ->and($css)->toContain('-webkit-line-clamp: var(--fh-lines);')
        ->and($css)->toContain('min-height: calc(var(--fh-sub-lines) * 1.6em);')
        ->and($css)->toContain('-webkit-line-clamp: var(--fh-sub-lines);');

    // A phone is too narrow for two lines to hold a sentence, and the rule
    // that says so has to name the column as well: `.fh--curtain .fh-title`
    // outranks a bare `.fh-title` whatever the order, which is exactly why the
    // headline went on being clipped on a phone under that one arrangement.
    expect($css)->toContain("@media (max-width: 479px) {\n    .fh-title,\n    .fh--curtain .fh-title { --fh-lines: 3; }");

    // And the panel describes the room rather than promising a length that
    // gets cut, which is what it used to do.
    $form = file_get_contents(app_path('Filament/Resources/Sliders/Schemas/SliderForm.php'));

    expect($form)->toContain('->maxLength(62)')
        ->and($form)->toContain('two lines on a computer, three on a phone')
        ->and($form)->toContain('it is not a length that gets cut off')
        ->and($form)->not->toContain('a longer one is cut');
});

it('leaves the column its own width on a wide screen', function () {
    // The column's left padding aligned its text with the site's 1240px
    // content gutter. On a wide monitor that gutter is wider than the column
    // is — at 1920px it left the headline 119 pixels to live in. A column that
    // runs off the left edge of the screen is not on that grid.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->not->toContain('max(clamp(30px, 3.4vw, 54px), calc((100vw - 1240px) / 2 + 24px))')
        ->and($css)->toContain('min(clamp(30px, 3.4vw, 54px) + clamp(0px, calc((100vw - 1240px) / 2), 40px), 33%)');
});

it('restarts the bar that has already filled once', function () {
    // A CSS animation does not run again when a class comes off an element and
    // goes back on in the same frame. The bar stayed full, the control worked,
    // and it looked broken — which is how it was reported, twice.
    $view = file_get_contents(resource_path('views/components/hero.blade.php'));
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($view)->toContain('tick: 0,')
        ->and($view)->toContain('alt: tick % 2 === 1')
        ->and($css)->toContain('.fh-controls button.on.alt::after { animation-name: fhFillB; }')
        ->and($css)->toContain('.fh-index button.on.alt .fh-index-r::after { animation-name: fhFillB; }')
        ->and($css)->toContain('.fh-deck button.on.alt .fh-deck-r::after { animation-name: fhFillB; }')
        ->and($css)->toContain('@keyframes fhFillB');
});
