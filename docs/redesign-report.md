# npiub.edu.bd — redesign pass against the Master Prompt

Seventeen pull requests, `#121` to `#137`, merged to `main`.
83 files changed, 3,717 insertions, 717 deletions. No dependency added or removed.

---

## 1. The design problems found

The site was not badly built. It was built in pieces at different times, and the
pieces had stopped agreeing with each other. Most of what follows is that, and
the rest is data the database holds and the pages never showed.

**Nine different content widths.** Twenty-four page templates each carried their
own `mx-auto max-w-… px-…`. Nothing lined up between one page and the next, and
every new page was a fresh guess at how wide a page should be.

**The Academics page was five cards in a three-column grid**, leaving a ragged
row of two. Worse: it printed the six programme names as plain text. Every one
of those programmes has a page of its own — curriculum, fees, admission
requirements — and the page whose entire job is to send a reader there linked to
none of them.

**Two article pages, one of them plainly better made.** Research had a byline
under the headline, the abstract set off with a gold rule, an author card at the
foot and a way back to the list. News had the author's name in small type at the
bottom and nothing else — and it held an `excerpt` an editor had written that
appeared on the index and nowhere else.

**Every row on Downloads carried the same outline of a page.** A prospectus, an
application form and a result sheet looked identical until the eye reached a
small grey "PDF" three lines down.

**The notice board was an unbroken run of dated rows**, and its attachment
marker said "File" — which tells a reader nothing they can act on.

**Admissions never said when applications close**, though `application_deadline`
is in the programme record and always has been.

**The phone number could not be tapped.** On the contact page, the admissions
office card and the footer it sat as plain text, on a site most people read on a
phone.

**The statistics counted up from zero** — and on the department pages the markup
printed a literal `0` for the script to overwrite, so a page whose JavaScript had
not arrived reported that the department had no students, no teachers and no
laboratories.

**The footer was still speaking the old colour.** Five hand-written blue-greys
from when the chrome was navy. The chrome is the crest green now.

**Three filled surfaces used a token that goes light in the dark**, so white text
on them measured 2.54:1 in the dark scheme.

**The announcement strip moved by itself and could only be stopped with a
mouse.**

**The home page put words in the Vice-Chancellor's mouth.** Where a leader had
written no message, the template printed one of its own — under their real
name, their real title and their photograph. Nobody wrote it.

**A faculty's summary, vision, mission and cover photograph reached no page.**
Two of them are rich editors in the panel. There was no faculty page at all, so
whoever filled them in was writing into a drawer.

**An alumnus's WhatsApp number** sat in the panel beside their email, Facebook
and LinkedIn, under a heading reading "Contact & visibility", and was the only
one of the four that was never shown.

**Nothing in the stylesheet was on a scale.** Twenty-five distinct corner
radii, seventeen transition durations, forty-four distinct box-shadows and —
worst by far — **ninety-eight distinct font sizes with no token at all**,
across three hundred and twenty-one declarations. Between .72rem and .88rem
there were ten of them. The brief opens its typography section by calling it
the most important area of the work, and it was the least systematic thing in
the file.

**The crest was served at 1,606px and 331 KB** to be drawn at 74px in the
masthead and 44px in the footer, on the first paint of every page, in
thirty-four places.

**A keyboard was told thirteen times less than a mouse.** 145 `:hover` rules
against 11 `:focus-visible`, nothing at all for `:disabled`, and no loading
state on the contact form — which could therefore be submitted three times on
a slow connection and arrive three times in the office's inbox.

---

## 2. What was implemented

### Two measures instead of nine

`.wrap` at 1200px and `.wrap-read` at 760px, one gutter that scales with the
viewport rather than stepping at a breakpoint, and a `.page` vertical rhythm.
Applied to all twenty-four page templates plus the masthead, footer, page header
and error pages.

### Academics is a prospectus

The department on the left with its code on a rail in its own colour; its
programmes on the right, each one a link, each with its degree, level, length
and credits beside it. One screen holds the whole academic offer of the
university. Nothing invented — every field is one `ProgramSeeder` already fills.

### One article page, used twice

`<x-ui.article-head>` and `<x-ui.article-foot>`, so news and research cannot
drift again. News gained the byline, the standfirst, the author card and the way
back. Both gained reading time and an 18px body: across 712px that is **67
characters a line**, the middle of the band a line can be followed across.

A latent bug went with it — the related-stories loop was
`@foreach ($related as $article)`, shadowing the article the page was about.

### Downloads and the notice board

The download tile is the file's extension in type, read aloud rather than
hidden, with the size and the date the file was added. PDF takes the crimson;
the rest share a quiet tile, because six colours for six formats is a legend
nobody reads. The bordered box around each group is gone.

The notice board has year landmarks — two kinds, because the board sorts
important-first and then by date, so the important run gets a heading of its own
and a year heading cannot print twice. The attachment marker says `PDF 126 KB`.

### The pages that ask you to do something

The application deadline is on each open programme (and only when it is open — a
date on a closed one reads as an invitation to apply late). The phone and email
are tappable in all three places, through `App\Support\Dial`, which takes the
first number out of a free-text field that may hold several.

### Numbers that stand still

The count-up is gone from all three places that had one, and the 1.3 kB of
JavaScript that drove it with it. The department pages now send the real figure
rather than a zero.

### Nobody speaks for the leadership but the leadership

The invented messages are gone. The section shows the leaders who have written
something and does not appear when neither has — which is the truth, and which
the panel can change in a minute.

### A faculty has a page

At `/academics/{slug}`: the cover, the summary, the vision and mission side by
side, the dean in the same card the department pages use, and the departments
as the same rows the Academics page uses. Every block is left out when the
field behind it is empty. The Academics page links to it and the sitemap
carries it.

### Scales where there were heaps

| | before | after |
|---|---|---|
| corner radii | 25 | 6 |
| transition durations | 17 | 3 |
| drop shadows | 25 distinct | 3 elevations |
| font sizes | 98 | 10 |

Every migration was measured rather than eyeballed, by resolving each rule in
both versions of the file. Radii: nothing moved more than 2px. Type: 154 of
270 uses moved less than half a pixel, and seven moved a pixel or more.
Shadows carry a tint that follows the page, so inside a department a card
lifts in that department's own colour.

What stayed off each scale is as deliberate as what went on it: `50%` where a
thing is a circle, the arched portraits' arch, the hero and ticker timings,
every display size above 1.95rem, and two sizes that say so where they are
set — the university's name in the masthead, and the article reading size
measured at 67 characters a line.

### The crest, at the size it is drawn

Two sized copies, 18 KB and 112 KB, chosen by where the mark is shown. The
masthead's copy went from 331 KB to 18 KB. The original stays for the share
card, which a link-preview service fetches once rather than every reader.

Measured from the file while in there: the crest's own colours are `#006c3c`,
`#d82418` and `#242478`, and `--green` is `#0d6b3c` — the shield to within a
few points, so that part of the palette came from the mark.

### The states a control has

A focus ring on every link, button, disclosure and `[role=button]`, turning
gold where the green would vanish into the chrome or a photograph. A disabled
control that looks disabled. And the contact form disables itself on submit
and says "Sending…", so one message arrives once.

### Accessibility and motion

Three contrast failures fixed, two unnamed search fields named, two honeypots
hidden from screen readers, one target grown past 24px, the ticker given a real
pause control and every animation in the stylesheet covered by a reduced-motion
stop. The footer's five hand-written colours replaced with the two chrome
tokens.

---

## 3. Important files and components

**New**

| file | why |
|---|---|
| `app/Support/Dial.php` | a tappable number out of a free-text field |
| `app/Support/FileKind.php` | what kind of file something is, for a reader |
| `app/Support/ReadingTime.php` | how long an article takes to read |
| `resources/views/components/ui/article-head.blade.php` | the top of a page read start to finish |
| `resources/views/components/ui/article-foot.blade.php` | who wrote it, and the way back |
| `database/migrations/2026_10_27_000001_…` | moves the Academics intro, guarded on the exact text we shipped |
| `resources/views/pages/faculty-overview.blade.php` | the faculty page that did not exist |
| `app/Support/Crest.php` | the crest at the size it is drawn |
| `public/images/logo-160.png`, `logo-640.png` | 18 KB and 112 KB, from a 331 KB original |

**Changed, and most worth knowing about**

- `resources/css/app.css` — the two measures, the academics list, the downloads
  register, the notice landmarks, the article rules, the contrast fixes, the
  reduced-motion block.
- `resources/views/pages/academics.blade.php` — rewritten.
- `resources/views/pages/news/show.blade.php`, `research/show.blade.php` — both
  onto the shared head and foot.
- `resources/views/pages/downloads/index.blade.php`,
  `components/cards/notice-item.blade.php`, `pages/notices/index.blade.php`.
- `resources/views/components/site/footer.blade.php` — no hex literal left in it.
- `app/Models/Program.php` — `levelLabel()`, replacing `ucfirst($program->level)`
  written out across the templates.
- `app/Support/SectionPages.php` — the Academics introduction.
- `resources/js/app.js` — the count-up removed.

---

## 4. Dependencies

**None added, none removed.** `composer.json` and `package.json` are untouched.
Everything here is Laravel, Blade, Tailwind and the Alpine that Livewire already
bundles.

---

## 5. Build, lint, static analysis and tests

Every pull request was merged only on a green run of the project's own workflow:

On `main` at `d3656e6`, the final state:

- **Pint** (`--test`, Laravel preset) — 454 files, pass.
- **PHPStan / Larastan** level 5 — no errors.
- **Pest** — **716 passed, 2,747 assertions** at `#136`, growing with each
  change; no failures, no skips at any merge.
- **Vite build** — pass. The JavaScript bundle went from 57.30 kB to
  **56.65 kB** (gzip 21.12 kB); the stylesheet is 218.59 kB (gzip 38.99 kB).

Nine test files were added, each one holding the reasoning for the change it
covers. Three of them are audits rather than examples, so they keep working as
the site changes:

- `PaletteContrastTest` now resolves **every** rule in the stylesheet that sets a
  colour and a background, in both schemes. A new rule pairing white with a
  token that goes light in the dark fails in CI.
- `AccessiblePassTest` checks every form control in every template for a name,
  every image for `alt`, every page for a skipped heading level, and reads the
  reduced-motion blocks to confirm each animation is covered.
- `FooterSpeaksGreenTest` forbids a hex literal in the footer at all.

**This environment cannot run the suite locally** — `vendor/` cannot be
installed, because composer has no credential for github.com here. Everything
was therefore verified by CI, and the visual work by compiling the real
stylesheet with Vite and rendering the markup in Chromium.

---

## 6. Known issues and things left

**Not a bug, but worth your eye.** Running text on this site is justified, with
`hyphens: auto` as the safeguard. The headless Chromium here has no hyphenation
dictionary, so my test renders show wider word gaps than a real browser will. I
left the decision alone — it is deliberate and has its own test — but a larger
body size means fewer words per line and so more stretch per line. Worth a look
on the deployed article page; if you dislike it, those two pages can go
ragged-right.

**The contrast sweep has a stated blind spot.** It sees rules that set a colour
*and* a background. A rule that sets only a colour and inherits the background —
which is how the footer and the ticker are written — is invisible to it. Both of
those were checked by hand here (the ticker passes; the footer did not and is
fixed), but a future rule of that shape would not be caught automatically.

**`admission-eligibility`** is still a seeded page with a title and no content,
unlinked from the menu. It needs the real eligibility text or it should be
removed.

**Alumni quotes** are still the seeded placeholders.

**`people.whatsapp` and `programs.total_credits`** are columns no form writes
and no page reads — dead weight from earlier shapes of the data. Left in place;
dropping a column is a larger risk than the tidiness is worth.

**An alumnus's WhatsApp number is now public** where one has been entered. The
field has always sat under "Contact & visibility" beside the email and the two
social links, so that is plainly its intent — but a personal phone number is
more exposed than a LinkedIn URL and will be scraped. Say the word and I will
take it off the page, or out of the panel.

**Seventeen breakpoints are still scattered** (420, 479, 520, 560, 600, 640,
720, 760, 800, 820, 860, 900, 940, 1000, 1024, 1060, 1180). Folding those onto
a scale changes behaviour at real screen widths rather than by a pixel, so it
wants its own pass with its own measuring.

**Two decisions are yours, not mine.** `--gold`, the site's supporting colour,
is not in the crest — whose supporting colours are the banner red and the
ribbon blue. Changing it would change the whole site's character. And running
text is justified, which I left alone; the headless browser here has no
hyphenation dictionary, so my test renders show wider word gaps than a real
browser will.

**Still open from the brief:** §9 (photography), which waits on real images,
and the first question of §17 — "does the homepage immediately feel like an
official university website?" — which only your eye on staging can answer.

---

## 7. Photography and content that would materially improve this

1. **Hero slides 2 and 3 are still the seeded demo images** (`hero-2.jpg`,
   `hero-3.jpg`). This is the largest picture on the site and the first thing
   anybody sees. Two real campus photographs at 2560px wide would do more for
   the site than any further code.
2. **Department photographs.** The academics and department pages carry a
   department's own colour but no picture of it. One good photograph per
   department — a laboratory, a studio, a workshop in use — would turn five
   list rows into five places.
3. **Portraits of the leadership at a consistent crop.** The Deans page and the
   officers pages are built for them; what is there now is a mix of phone
   photographs taken in different rooms.
4. **Real alumni quotes**, which you said you would write.
5. **The eligibility text** for `admission-eligibility`.

I have deliberately invented none of this. Where a figure, a date or a
photograph does not exist, the page leaves the space out rather than filling it.

---

## 8. Pages and responsive states measured — and what that did *not* cover

> **Correction, 28 October.** This section was headed "actually verified", and
> it should not have been. What follows was measured in Chromium against the
> real compiled stylesheet, but the HTML in front of that stylesheet was
> **assembled by hand**, not rendered by the application. No request ever
> reached Laravel; no route, controller, Blade template or database row took
> part. So the table below is evidence about the *stylesheet* at those widths,
> and the five faults it found were real faults. It is not evidence that the
> Academics page, or any page, looks right.
>
> The rendered site has still never been opened in a browser. Both
> `staging.npiub.edu.bd` and `npiub.edu.bd` are refused by the build
> container's egress policy, and the application cannot be served locally
> because `vendor/` holds no packages. `docs/NPIUB_Visual_UX_Remediation_Report.md`
> §1 has the evidence, and `tools/inspect-site.mjs` is the inspection waiting
> to run the moment either is fixed.
>
> The distinction matters because a template can be right and the page still
> wrong: the stylesheet cannot tell you that a heading wraps onto three lines
> at 390px with the university's real heading in it, that a photograph arrives
> at a different shape than its frame expects, or that a section is empty
> because nobody has filled the field behind it.

Measured in Chromium against the compiled stylesheet, with hand-assembled
markup — not estimated, and not the rendered application:

| page | widths |
|---|---|
| Academics | 1440, 1280, 900, 820, 520, 390, 320 |
| Downloads | 1280, 820, 560, 390, 320 |
| Notices | 1280, 820, 560, 390, 320 |
| Article (news / research) | 1280, 820, 390, 320 |
| Faculty page | 1440, 1280, 900, 820, 560, 390, 320 |
| Department dean card | 1280, 390, in two accent colours, with and without a quote |
| Masthead scroll behaviour | 1500, 1100, 820, 390 — 17 scroll positions each |

At every width, **for that hand-assembled markup**: nothing past the viewport,
every interactive target at least 24 × 24px, and the two measures holding at
1200/760 with the gutter clamping 18 → 24px. Whether the real pages behave the
same way is the question `tools/inspect-site.mjs` exists to answer.

Five faults were found by that measuring and fixed before merge:

1. The arrow after a department name dropped onto its own line — the Tailwind
   preflight makes every `svg` a block.
2. The faculty count sat beside the first line of a heading that then wrapped
   underneath it, below 640px.
3. The notice metadata could not wrap and ran **58px past a 320px screen**,
   taking the whole page sideways.
4. The article's way back was 21px tall, under the 24px minimum.
5. The faculty page drew two rules a few pixels apart where the department
   list met the way back.

Contrast was computed from the tokens rather than eyeballed, in both schemes,
and is recorded in the tests.
