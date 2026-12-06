# NPIUB Website — Visual Quality, UX and Production Readiness

**Date:** 28 October 2026
**Repository state:** `main` at `28ff0f6` ("The last two leftovers", #137)
**Scope of this task:** inspect the rendered site, produce evidence-based findings, implement the highest-priority safe fixes.

---

## 1. The headline: Phase One could not be run, and this report says so on every page of itself

The brief's first phase was to open `https://staging.npiub.edu.bd` in a real
browser at 1440, 1280, 900, 768, 390 and 320 pixels across nine pages, and to
capture screenshots as evidence. **That did not happen, and no part of this
report pretends otherwise.**

Two independent walls, both verified rather than assumed:

**Wall one — the staging and production hosts are refused by this
environment's egress policy.**

```
$ curl -sS -o /dev/null -w "%{http_code}\n" https://staging.npiub.edu.bd/
curl: (56) CONNECT tunnel failed, response 403
000

$ curl -sS http://127.0.0.1:36113/__agentproxy/status
"recentRelayFailures": [
  { "kind": "connect_rejected",
    "host": "staging.npiub.edu.bd:443",
    "detail": "gateway answered 403 to CONNECT (policy denial or upstream failure)" },
  { "kind": "connect_rejected",
    "host": "npiub.edu.bd:443",
    "detail": "gateway answered 403 to CONNECT (policy denial or upstream failure)" }
]
```

The proxy reports `enabled: true, selective: false`, and neither host is in its
`noProxy` list. A 403 to CONNECT is a policy decision, not a TLS fault, not a
certificate fault and not a transient one. Retrying does not change it, and the
documented instruction for this class of failure is to report the blocked host
rather than route around it.

**Wall two — the application cannot be served locally either.**

`vendor/` was not a working install. It was 171 empty directories and ten
files — the skeleton left by an install that failed on 8 October:

```
$ find vendor -type f | wc -l
10
$ ls -la vendor/laravel/framework
total 8          # two directory entries and nothing else
```

Composer's own manifest, `vendor/composer/installed.json`, was absent, so
`composer dump-autoload` saw no packages at all. Reconstructing the manifest
from `composer.lock` and re-dumping produced an autoloader that then could not
find `Illuminate\Foundation\Application`, because the class genuinely is not on
disk. A real install was attempted and failed on authentication:

```
Failed to download laravel/framework from dist: Could not authenticate against github.com
In AuthHelper.php line 132:  Could not authenticate against github.com
```

`repo.packagist.org` answers 200, so Composer can read metadata; the archives
themselves live on GitHub, and this session's GitHub credential is scoped to
`mdshishirhossain05/npiubweb` alone:

| Host | Result |
| --- | --- |
| `repo.packagist.org/packages.json` | 200 |
| `api.github.com/rate_limit` | 200 |
| `api.github.com/repos/laravel/framework/zipball/f7e61eb…` | **403** |
| `codeload.github.com/laravel/framework/tar.gz/…` | **403** |
| `mirrors.aliyun.com`, `packagist.jp`, `mirrors.tencent.com` | refused (000) |

No `vendor/` means no `php artisan serve`, and it also means **the test suite
could not be run in this container.** The 718 passing tests quoted elsewhere
are CI's result at `28ff0f6`, not this session's.

**One thing does run: the front-end build.** `node_modules` is intact and
`npm run build` completes in about three seconds, which is how F-08 below is
the single finding in this report verified by execution rather than by
reading. It also gives the compressed figures that matter more than the raw
ones: the stylesheet is 204.96 kB but **34.84 kB gzipped**, and the JavaScript
56.65 kB raw, **21.12 kB gzipped**. Neither is a problem, and neither was
measurable before.

### What this costs, stated plainly

Everything in Section 3 below is **source-level evidence**: file contents,
counts, measurements of files on disk. Source-level evidence is enough to
establish that an attribute is absent, that a number is published, that 47
images carry no dimensions. It is **not** enough to establish how anything
looks. It cannot tell you whether the hero reads well at 390px, whether a
heading wraps badly at 320px, whether a card's proportions are right, whether
the photography carries the page. Those were the brief's central questions and
they remain open.

### How to unblock it

Either one is enough:

1. **Allow the host.** In the session's title bar, open the cloud environment
   menu → Edit → Network access, and either raise the access level or add
   `staging.npiub.edu.bd` under Allowed domains with "Allow package managers"
   left ticked. Steps:
   <https://code.claude.com/docs/en/cloud-environments#network-access>
2. **Send the screenshots yourself** — the nine pages at the six widths.

The inspection itself is already written and already tested: see Section 2.

---

## 2. The inspection harness — written, and proven to work

`tools/inspect-site.mjs` is the Phase One inspection, ready to run against
whichever target becomes reachable first:

```bash
node tools/inspect-site.mjs https://staging.npiub.edu.bd   # once the host is allowed
node tools/inspect-site.mjs http://127.0.0.1:8000          # once php artisan serve works
```

It walks nine pages across the six required widths — 54 page loads — and for
each one writes a full-page screenshot to `docs/evidence/<page>-<width>.png`
plus a row in `docs/evidence/findings.json` recording:

- whether the document scrolls sideways, and the twelve elements furthest past
  the viewport edge;
- every interactive target under 24×24 (WCAG 2.5.8);
- every image's drawn size against its natural size, whether it is distorted by
  more than 2%, whether it is more than twice the pixels it needs, and whether
  it carries `width`/`height`;
- console errors and failed requests;
- sections that render almost empty — the shape of a database field nobody has
  filled in;
- at 768px and below, **a keyboard-only walk of the mobile drawer**: open it
  with Enter, press Tab up to forty times, and record the first stop that lands
  outside the drawer, then press Escape and check whether focus came back to
  the burger.

It reads only. No form is submitted and nothing that changes state is clicked.

**It was validated, not just written.** Run against a local static page built
with four deliberate faults, it caught all four:

| Planted fault | What the harness reported |
| --- | --- |
| a 1600px-wide block | `scrollsSideways: true`, `{past: 160, cls: "wide"}` at 1440; `past: 1210` at 390 |
| a 14×14 link | `{size: "14x14", tag: "a", cls: "tiny"}` |
| a 49×21 button | `{size: "49x21", tag: "button", text: "Menu"}` |
| an `<img>` with no dimensions | `hasDimAttrs: false` |
| an empty `<section>` | `emptySections: ["empty-probe"]` |

54 screenshots and `findings.json` were written. The validation run was done in
a scratch directory and deleted afterwards, so no screenshot of a test page is
sitting in `docs/evidence/` pretending to be NPIUB.

One thing the harness exposed before it ever reaches staging: **there is no
`/leadership` route.** The brief names a leadership page; this application
serves `/administration` and `/faculty/deans`. The harness maps `leadership` →
`/administration`; whether that is the right information architecture is a
question for the university (F-09).

---

## 3. Findings

Severity: **High** — fails an accessibility or Core Web Vitals requirement, or
exposes personal data. **Medium** — degrades quality or maintainability.
**Low** — housekeeping.

Every "Evidence" entry is a command that was run in this session and whose
output is reproducible.

### F-01 · No image declares its dimensions — Low · **and the first version of this finding was wrong**

> **Correction, 28 October.** The first version of F-01 called this High and
> said that "every image on every page pushes the content below it down as it
> loads". The count was right and the consequence was invented. I inferred
> layout shift from a missing attribute without reading the CSS that sizes
> these images. The CSS says otherwise, and this entry now says what the
> measurement supports. Nearly fixing 47 templates for no benefit was the
> near-miss; it is recorded here rather than quietly rewritten.

| | |
| --- | --- |
| **Page / component** | All of them: 47 `<img>` tags across `resources/views` |
| **Problem** | Not one image declares `width` or `height`. In most of the places that would matter, it turns out not to: the frames fix their own size, so there is no layout shift to prevent. |
| **Evidence** | Two scans. First, the tags: 47 `<img>`, **0 with `width`, 0 with `height`**. Second, the CSS that sizes them — 27 of the 30 rules that define an image's box do so completely, by `position: absolute` with `inset: 0`, or by setting both `width` and `height`, or by an `aspect-ratio`. The portrait pattern throughout is `.x-photo { width: 66px; height: 66px; overflow: hidden }` with `.x-photo img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover }` — the image is out of flow and the frame's height does not depend on it. The remaining rules that leave height to the content are hover transforms, filters and transitions, which define no box at all. |
| **What is left** | Two images are sized by `height` with `width: auto` — the masthead crest and the footer crest — so they can shift *horizontally* by a few pixels inside a flex row. A third was in `brand/logo`, which has since been deleted as unused (F-08c). Not worth 46 edits. |
| **Recommended change** | None for the templates. Adding the attributes would be harmless and would achieve nothing, because CSS overrides them in every one of these frames. |
| **Regression risk** | n/a — not changed. |
| **Content dependency** | None. |

### F-01b · The real layout-shift exposure is images inside admin-written rich text — Medium

| | |
| --- | --- |
| **Page / component** | `.fprof-exp-desc img`, `.dfacil-desc img`, `.hwel-body img` — the RichEditor fields on faculty profiles, department facilities and the welcome block |
| **Problem** | These are the one place an image really is in normal flow with its height unknown: the rule is `max-width: 100%; height: auto`. An editor pastes a photograph into a rich-text field and the text below it jumps when the file arrives. This is where the CLS that F-01 wrongly attributed to the whole site actually lives. |
| **Evidence** | The rule, in `resources/css/app.css`. These images are produced by the editor's own HTML, not by a Blade template, which is why they are not among the 47 and why no template change can reach them. |
| **Recommended change** | Not a template fix. Either store the dimensions when the editor uploads (Filament's RichEditor attachment hook can write them into the tag), or give the rule a `contain-intrinsic-size` so the browser reserves a sensible block before the image loads. The second is one line and approximate; the first is right and larger. |
| **Benefit** | The jump disappears on the pages a department actually fills in. |
| **Regression risk** | Low for the one-line version, but it needs a browser to confirm the reserved height is not visibly wrong. |
| **Content dependency** | Affects only fields the university has filled with images. |

### F-02 · 38 of 47 images were fetched before first paint — Medium · **fixed in this task**

| | |
| --- | --- |
| **Page / component** | Worst: `pages/department.blade.php`, `pages/home.blade.php`, the faculty and administration rosters |
| **Problem** | Nine images carried `loading="lazy"`; the other 38 were fetched before first paint, including portraits three screens down. A department page spent its opening connections on photographs of staff nobody had scrolled to. The nine looked deliberate, which is how this went unnoticed — they were simply the templates written after the habit started. |
| **Evidence** | 47 `<img>`, 9 with a `loading` attribute, before the change. |
| **Change made** | 17 more now wait: portraits in rosters, grids and cards, related-article thumbnails, alumni avatars, news thumbnails, the gallery tiles' fallback crest, and the two decorative crest watermarks. **26 of 46 lazy, 20 deliberately eager.** (46, not 47: `brand/logo` held one of them and was deleted as unused — F-08c.) |
| **What stays eager, on purpose** | The hero slides; the lead photograph on an article or event; the featured cover at the top of the news, research and home listings; the portrait at the top of a profile; the first item of the trustees' roster; the masthead and footer crests; the page-hero decoration; and — most importantly — the two lightbox images, which ship with `src=""` and are filled in by script. |
| **Benefit** | Fewer bytes before first paint on exactly the photograph-heavy pages. |
| **Regression risk** | **Low.** `loading="lazy"` defers only images outside the viewport, so a mistake costs a slightly later fetch rather than a missing picture. The real risk runs the other way — lazying an LCP image — so the test added with this change names the images that must stay eager and fails if anybody defers them later. That is the easier mistake to make, because it looks like consistency. |
| **Verification status** | **Written, not executed.** `tests/Feature/WhichPicturesCanWaitTest.php` holds the policy in both directions plus the 46/26 counts; it has not run. Whether each deferred image really is below the fold at 390px and at 1440px is still a browser question. |
| **Content dependency** | None. |

> **A note on the numbers in this section.** Two earlier versions of them were
> wrong, and in the same way: the obvious pattern for finding an image tag,
> `<img[^>]*>`, stops at the `>` in `{{ $person->name }}` and returns half a
> tag. Attributes written after the first Blade arrow were therefore invisible,
> which is how "4 images carry `loading`" was reported when the answer was 9.
> Every count here now comes from `/<img\b.*?(?<!-)>/s` — the shortest match
> ending at a `>` that is not an arrow's — and the test above re-derives them
> so they cannot drift again.

### F-03 · The mobile drawer did not hold keyboard focus — High · **fixed in this task**

| | |
| --- | --- |
| **Page / component** | `components/site/navbar.blade.php`, the `.mnav` drawer |
| **Problem** | The drawer covers the page but behaved like a panel sitting on top of it. It closed on Escape, closed on the backdrop, reported state through `aria-expanded` and locked body scroll — four of the five things it needed. The fifth was focus. Tab from the open drawer went past the close button into the masthead and then into every link on the page behind, which is still rendered and still focusable. Somebody on a keyboard, or using a screen reader, was moving through a page the drawer was covering, with no way back except guessing at Escape. |
| **Evidence** | The source before this change contained `aria-expanded`, `@keydown.escape.window`, the backdrop `@click`, and the `mnav-lock` scroll lock — and no `x-trap`, no `role="dialog"`, no `aria-modal`, no `aria-controls`, and nothing that moved focus in on open or returned it on close. |
| **Change made** | `x-trap="open"` on the drawer, which contains Tab, moves focus in on open and returns it to the burger on close; `role="dialog"` with `aria-modal="true"`, which takes the page behind out of a screen reader's reading order — the half `x-trap` does not cover; `id="mobile-nav"` with `aria-controls="mobile-nav"` on the burger, so `aria-expanded` finally says open or shut *what*. The four behaviours that already worked are untouched, and a test asserts they stay. |
| **Benefit** | WCAG 2.2 — 2.4.3 Focus Order and 4.1.2 Name, Role, Value. The drawer becomes usable by keyboard and screen reader. |
| **Regression risk** | **Low.** `x-trap` comes from the Alpine focus plugin in Livewire's bundle — the same bundle whose `x-collapse` this file already uses twenty lines further down, so no dependency is added. If that plugin were somehow absent, an unknown Alpine directive is ignored silently; the failure mode is the behaviour we had, not a broken drawer. |
| **Verification status** | **Written, not executed.** Covered by five assertions in `tests/Feature/TheDrawerIsADialogTest.php`, which have not run — there is no `vendor/` in this container. `role="dialog"` also replaces the navigation landmark with a dialog, which is correct for a modal drawer but is a change a screen-reader pass should confirm. The harness's `drawerFocusWalk` is built to prove the Tab containment in a real browser. |
| **Content dependency** | None. |

### F-04 · An alumnus's personal mobile number is published, and the admin panel did not say so — Medium-High · **partly addressed**

| | |
| --- | --- |
| **Page / component** | `pages/alumni/show.blade.php`; `Filament/Resources/Alumni/Schemas/AlumnusForm.php` |
| **Problem** | A number typed into the alumni `whatsapp` field becomes a `https://wa.me/<number>` click-to-chat link on a public, indexable profile page. Of the four fields in that panel, three — LinkedIn, Facebook, email — are things a person publishes on purpose; a personal mobile number usually is not. The field had **no label of its own and no helper text**, sitting under a heading reading "Contact & visibility" that implies visibility is being controlled somewhere. It is not: `is_active` publishes or withholds the entire profile, and there is no per-field switch. |
| **Evidence** | `tests/Feature/AlumniContactTest.php` already asserts `https://wa.me/8801700000000` appears on a public profile — a passing CI test is the proof that the number is published. The form field was literally `TextInput::make('whatsapp'),`. |
| **Change made** | The field now reads "WhatsApp number" and carries: *"Shown publicly as a WhatsApp chat link on this person's profile page. Leave it empty unless they have agreed to that."* No public output changed. |
| **Benefit** | The university can now make this decision knowingly, which is the part that was missing. |
| **Still open — needs your decision** | Whether to publish these numbers at all. If the answer is no, the options are (a) drop the WhatsApp link from the public profile and keep the field for office use, or (b) add a per-person "Show WhatsApp publicly" toggle, defaulting to off. Either is a small change; neither should be guessed at. |
| **Regression risk** | None for the change made — it is admin-side helper text. |
| **Content dependency** | Consent from the alumni whose numbers are already in the database. |

### F-05 · 22 distinct viewport breakpoints across 58 media queries — Medium

| | |
| --- | --- |
| **Page / component** | `resources/css/app.css` |
| **Problem** | The radii became a scale of 6, the durations a scale of 3, the shadows three elevations and the font sizes ten steps. The breakpoints were never touched. There are five different tablet lines — 820, 860, 900, 940 and 941px — and four different laptop lines: 1000, 1024, 1060 and 1180px. Nobody chose those differences; each was the width at which one component happened to break while it was being written. The brief lists an absent design system among the tells of a template, and this is the last heap left. |
| **Evidence** | Breakpoints counted inside `@media` only (the earlier count was wrong because it also caught the CSS `min-width` *property*): 58 media queries, 22 distinct widths. Full distribution in the task log; 640px carries 11 of them and is clearly the intended phone line. |
| **Recommended change** | A five-step scale on the project's real widths — 390, 640, 900, 1024, 1280 — migrated rule by rule, each one measured in both versions of the file, the way the radii and shadows were done. A sweep test then keeps it. |
| **Benefit** | The last of the four heaps becomes a system. Every future component inherits the decision instead of inventing a new width. |
| **Regression risk** | **High without a browser, and this is not attempted here.** Moving a rule from 860px to 900px changes where a layout flips; whether the new flip point is right is a thing you look at. Fifty-eight rules moved blind would be fifty-eight unverified layout changes across nine pages and six widths. This is the first job after Phase One, not before it. |
| **Content dependency** | None. |

### F-06 · The build ships 59 fonts twice — 2.5 MB of a 2.8 MB bundle — Low for speed, Medium for deploys

| | |
| --- | --- |
| **Page / component** | `public/build/assets` |
| **Problem** | 59 `.woff2` files (1.1 MB) and the same 59 as legacy `.woff` (1.4 MB). No browser in current use fetches the `.woff` copies, so they cost a visitor nothing — but they are committed to the `deploy` branch and pulled by cPanel on every deploy, and they are half the asset directory. |
| **Evidence** | `ls public/build/assets/*.woff2 \| wc -l` → 59, `du -ch …*.woff2` → 1.1 MB; the same for `.woff` → 59 files, 1.4 MB. Whole directory: 2.8 MB. |
| **Recommended change** | Drop the `.woff` sources at build time. @fontsource emits both and Vite copies what the CSS references. |
| **Benefit** | A deploy pull roughly halves. No change to what a visitor downloads. |
| **Regression risk** | Medium — it means touching the Vite asset pipeline, and getting it wrong means a page with no fonts. Low value against that risk; it belongs after the visual work. |
| **Content dependency** | None. |

### F-07 · No font is preloaded; Bengali text will visibly swap — Medium

| | |
| --- | --- |
| **Page / component** | `components/layouts/app.blade.php` |
| **Problem** | Seventeen `@fontsource` weight imports across four families, every face `font-display: swap`, and not one `rel="preload"` in the document head. Fonts are therefore discovered only after the stylesheet parses. Noto Serif Bengali 400 alone is 60 KB as woff2, so Bengali text paints in a fallback and then jumps to the real face — on the pages where Bengali is the headline. |
| **Evidence** | `grep -c 'rel="preload"' resources/views` → 0. `font-display:swap` appears 59 times in the built CSS, once per face. Import list in `resources/js/app.js:494–517`. |
| **Recommended change** | Preload the one or two faces that actually render above the fold, resolving the hashed filenames through Vite's manifest rather than hard-coding them. |
| **Benefit** | The headline stops reflowing after paint. |
| **Regression risk** | Low to implement. But *which* faces are above the fold differs by page and by whether the heading is Bengali or English, and preloading the wrong file makes things worse by spending priority on a font nobody sees. That answer comes from the browser. |
| **Content dependency** | None. |

### F-08 · Four of eight declared font packages are never imported — Low

| | |
| --- | --- |
| **Page / component** | `package.json` |
| **Problem** | `@fontsource/hind-siliguri`, `@fontsource/inter`, `@fontsource/source-serif-4` and `@fontsource/space-grotesk` are dependencies that nothing imports. They are never bundled, so they cost a visitor nothing; they are downloaded by every `npm ci`, in CI and on every machine that builds this project. |
| **Evidence** | Eight `@fontsource/*` entries in `package.json`; four families imported in `resources/js/app.js:494–517`. |
| **Change made** | The four are removed. `npm ci --dry-run` still resolves, so the lockfile and `package.json` agree and CI's install will not break. |
| **Verification status** | **✅ Executed — the only thing in this entire task that was.** The front-end build runs in this container, so the removal was tested rather than reasoned: `npm run build` before and after produced a **byte-identical result** — the same 121 asset files, the same content hashes, the same `manifest.json`. That is proof the four packages contributed nothing, not an argument that they probably did not. |
| **Benefit** | A smaller, honest dependency list, and four fewer packages downloaded by every install. Nothing a visitor downloads changes, which is exactly what the identical build demonstrates. |
| **Regression risk** | **None measurable.** The build output is unchanged byte for byte. |
| **Content dependency** | None. |

### F-08b · The error page was wearing a different site's colours — Medium · **fixed in this task**

| | |
| --- | --- |
| **Page / component** | `resources/views/errors/layout.blade.php` — used by 500, 503 and 419 |
| **Problem** | That page deliberately loads no stylesheet: 500 and 503 mean something is already broken, and asking for menus and settings then turns an error page into a second error. The cost is hand-written colours, and they had drifted from the site on **every single value**: `--ink` was `#0a0a0a` against the site's `#14201a`, a black warmed towards the green; `--green` was `#0f8550` against `#0d6b3c`; the background was flat `#fff` against `#f7faf6`; and `--muted` was `#64748b`, which is **Tailwind's `slate-500`** — a blue-grey, in a site whose greys all lean green. One default colour straight out of a framework's palette is the whole tell the brief is about, and it was sitting in the page a visitor sees on the site's worst day. |
| **Second fault** | The font stack led with `'Inter'`, which could never arrive — `@fontsource/inter` was imported nowhere (F-08), and this page would not load it even if it were. |
| **Third fault** | No dark scheme. The site has one; a reader in the dark got a sheet of white on a 500. |
| **Evidence** | The hard-coded values in that file against `:root` in `resources/css/app.css`. |
| **Change made** | Every colour is now the site's own value, copied from `:root`, with a `prefers-color-scheme: dark` block carrying the site's dark tokens. The stack is a plain system one. The button uses `--action` / `--action-hover`, the same pair `.btn-primary` uses, and gains a focus ring. |
| **Benefit** | The error page stops looking like a different website. |
| **Regression risk** | Low — the values are ones the site already ships. The dark block follows the operating system only; there is no saved-theme script, because that would need the `localStorage` read this page deliberately does without. |
| **Verification status** | **Written, not executed.** `TheErrorPageSpeaksTheSameColourTest.php` reads the values out of `app.css` rather than repeating them, so a future palette change that forgets this page fails there instead of on somebody's 500. Not run — no `vendor/`. |
| **Content dependency** | None. |

### F-08c · Seven Blade components that nothing uses — Low · **fixed in this task**

| | |
| --- | --- |
| **Page / component** | `ui.button`, `ui.stat`, `ui.badge`, `ui.card`, `brand.motif`, `brand.logo`, `cards.program-card` |
| **Problem** | Not one of them appears in a single template. They are the ordinary silt of a rebuild — a component made early, replaced by a better one, never deleted. The cost is not bytes; it is that a future editor can read one, copy it, and spread a pattern the site stopped using. |
| **Evidence** | Each component name searched as `<x-name` across every `.blade.php`: zero references. Dynamic references ruled out — every `<x-dynamic-component>` in the project builds a `heroicon-o-*` name, and no PHP file names a component as a string. |
| **Change made** | All seven deleted; `components/brand/` is gone entirely. A sweep test now asks the same question of every remaining component, so this cannot silt up again. |
| **Regression risk** | Low, and checked three ways before deleting. |
| **Content dependency** | None. |

### F-09 · There is no `/leadership` page — Low / informational

The brief names leadership among the nine pages. The routes are
`/administration` and `/faculty/deans`. Either the brief's name is informal, or
visitors looking for the university's leadership have no obvious URL. Worth a
decision; no code change made.

---

## 4. Verified at source level and found correct

Recording these matters as much as the faults — it marks the ground that does
not need re-checking.

| Area | Finding |
| --- | --- |
| **SEO head** | Complete and correct: `<title>`, meta description, canonical, the full `og:*` set including `og:locale` and `article:published_time`, `twitter:card` as `summary_large_image`, and JSON-LD. `<html lang>` follows the app locale. (`components/seo.blade.php`) |
| **robots.txt** | Correct, and excludes `/admin` and `/search` from crawling. Points at the production sitemap. |
| **Sitemap** | Served by a route, not a stale file. |
| **Font loading behaviour** | `font-display: swap` on all 59 faces — the right choice; text is readable before the font arrives. |
| **Hero priority** | `components/hero.blade.php` sets `fetchpriority`, which is what an LCP image should do. |
| **Theme flash** | The saved theme is applied before paint by an inline script, with a try/catch fallback to light. |
| **Reveal animation safety** | The scroll-reveal class is only added when `IntersectionObserver` exists, with a 4-second dead-man's timer that unhides everything if the bundle never arrives. A third of the page cannot be stranded at zero opacity. |
| **Drawer, the parts that worked** | Escape, backdrop click, `aria-expanded`, body scroll lock — all correct before this task and all preserved. |
| **Alumni empty-field handling** | A profile with no WhatsApp number renders no link and no heading; rich text that is only `<p></p>` or `&nbsp;` is treated as blank so no section renders as a bare heading. |

---

## 5. What was changed in this task

Committed in three commits and pushed to the branch
`claude/npi-university-rebuild-zu0dzz`, at the repository owner's request. No
pull request opened, nothing merged, **nothing deployed** — the deploy workflow
fires on a push to `main` only, and this is a feature branch. No database
record touched, no configuration or secret touched.

| File | Change |
| --- | --- |
| `resources/views/components/site/navbar.blade.php` | F-03: `x-trap="open"`, `role="dialog"`, `aria-modal="true"`, `id="mobile-nav"`, `aria-controls="mobile-nav"`, and a comment explaining the fault |
| `app/Filament/Resources/Alumni/Schemas/AlumnusForm.php` | F-04: label and helper text warning that the WhatsApp number is published |
| `tests/Feature/TheDrawerIsADialogTest.php` | **new** — five assertions covering F-03, including that the four working behaviours survive |
| `tests/Feature/AlumniContactTest.php` | one test added, asserting the F-04 warning is present |
| `tools/inspect-site.mjs` | **new** — the Phase One harness (Section 2) |
| `.gitignore` | ignore `/docs/evidence/` |
| 8 templates — `site/office-holders`, `site/people-roster`, `ui/image-frame`, `livewire/faculty-directory`, `pages/department`, `pages/home`, `pages/faculty-overview`, `pages/gallery/index` | F-02: `loading="lazy" decoding="async"` on 17 secondary images |
| `tests/Feature/WhichPicturesCanWaitTest.php` | **new** — the lazy-loading policy in both directions, plus the 46/26 counts |
| `resources/views/errors/layout.blade.php` | F-08b: the site's own colours, a dark scheme, an honest font stack, a focus ring |
| `tests/Feature/TheErrorPageSpeaksTheSameColourTest.php` | **new** — reads the palette out of `app.css` so it cannot drift again |
| `package.json`, `package-lock.json` | F-08: four unimported `@fontsource` packages removed — **build verified byte-identical** |
| 7 component files deleted | F-08c: `ui.button`, `ui.stat`, `ui.badge`, `ui.card`, `brand.motif`, `brand.logo`, `cards.program-card` |
| `tests/Feature/NothingHereIsUnusedTest.php` | **new** — a sweep for unreferenced components and undeclared-but-unimported fonts |

**None of these code changes has been executed.** Not in a browser — the hosts
are blocked. Not under test — there is no `vendor/`. They are small, surgical
and reasoned, and all are covered by tests — but those tests have not run
anywhere. `.github/workflows/ci.yml` triggers on a push to `main` or `develop`
and on a pull request to either; a push to a feature branch runs nothing. So
the new assertions will first execute when a pull request is opened, which has
deliberately not been done. "Reviewed and reasoned" is not "verified", and this
report will not call it that.

---

## 6. What Phase One should answer first

In this order, once the site is reachable:

1. Run `node tools/inspect-site.mjs <url>` and read `findings.json` before
   looking at anything else. Sideways scroll at 320 and 390, and targets under
   24px, are objective and will be answered in one pass.
2. Confirm F-03 in the browser: the drawer's `drawerFocusWalk` result should
   read `focusEscaped: false` and `focusReturnedToBurger: true`.
3. Then the questions only eyes answer, which are the brief's real subject: the
   hero at 390, the bilingual typography where Bengali and English sit in one
   heading, whether the photography carries the page or sits on it, and whether
   the whole thing still reads as a template.
4. Then confirm F-02 with the fold visible — that each of the 17 deferred
   images really is below it at 390px and at 1440px, and that none of the 21
   eager ones should have been deferred. Then F-01b, which needs a browser to
   judge whether a reserved height for rich-text images looks right. Then F-05,
   with somewhere to check each flip point.

The three decisions still waiting on the university, carried forward unchanged:
justified body text or ragged-right; whether `--gold` stays as the supporting
colour when the crest's own supporting colours are `#d82418` red and `#242478`
blue; and whether alumni WhatsApp numbers are published at all (F-04).
