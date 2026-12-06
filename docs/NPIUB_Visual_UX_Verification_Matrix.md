# NPIUB Website — Verification Matrix

**Date:** 28 October 2026 · **Repository state:** `main` at `28ff0f6`

This document records **what was actually verified, by what method**. Its
purpose is to make unverified work impossible to mistake for verified work.

## Legend

| Mark | Meaning |
| --- | --- |
| **✅ browser** | Opened in a real browser at this width and looked at. Screenshot in `docs/evidence/`. |
| **✅ source** | Established from file contents, counts or measurements. Reliable for *absence and presence*; says nothing about appearance. |
| **✅ CI** | Asserted by a test that passed in CI at `28ff0f6`. |
| **⬜ blocked** | Not verified. The reason is named. |
| **✍️ written** | Code written and reasoned, but not executed by any means. |

---

## 1. Rendered-page verification — 9 pages × 6 viewports

**Every cell below is ⬜ blocked, for one reason:** `staging.npiub.edu.bd:443`
and `npiub.edu.bd:443` are both refused by this environment's egress policy
(gateway answered 403 to CONNECT), and the application cannot be served locally
because `vendor/` is 171 empty directories and Composer cannot authenticate
against the GitHub hosts its archives come from. Both walls are evidenced in
§1 of the remediation report.

| Page | Route | 1440 | 1280 | 900 | 768 | 390 | 320 |
| --- | --- | :-: | :-: | :-: | :-: | :-: | :-: |
| Homepage | `/` | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ |
| Academics | `/academics` | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ |
| Admissions | `/admissions` | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ |
| Faculty | `/faculty` | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ |
| Leadership | `/administration` ⚠️ | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ |
| Notices | `/notices` | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ |
| News | `/news` | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ |
| Downloads | `/downloads` | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ |
| Contact | `/contact` | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ | ⬜ |

⚠️ There is no `/leadership` route. The eight other pages exist exactly as the
brief names them; leadership is served as `/administration`, with deans at
`/faculty/deans` (finding F-09).

**Screenshots captured: 0.** `docs/evidence/` is empty and is gitignored. The
harness that fills it is written and tested (§4).

---

## 2. Visual and art-direction questions — all blocked

These were the brief's central subject. None can be answered from source, and
none is answered here.

| Question | Status |
| --- | --- |
| Does the homepage hero read well at 390px and 320px? | ⬜ blocked |
| Does Bengali and English typography sit together in one heading without one dominating? | ⬜ blocked |
| Do cards, panels and portraits hold their proportions across the six widths? | ⬜ blocked |
| Does the photography carry the page, or sit on top of it? | ⬜ blocked |
| Does the site still read as a generic template? (brief §8, §17) | ⬜ blocked |
| Does any page scroll sideways at 320 or 390? | ⬜ blocked — the harness answers this objectively on first run |
| Are there interactive targets under 24×24 in the rendered pages? | ⬜ blocked — likewise |
| Do images render distorted against their natural aspect ratio? | ⬜ blocked — likewise |
| Which sections render empty because a database field is unfilled? | ⬜ blocked — likewise |

The earlier static-CSS harness work in this project — hand-assembled HTML
placed in front of the real compiled stylesheet — is **not** listed as
verification of any of the above, and must not be cited as such. It tested
rules, not pages.

---

## 3. Checks that source-level evidence does settle

Absence and presence are decidable from files. These are therefore marked ✅
source, and each one's command is reproducible.

| Check | Result | Method |
| --- | --- | --- |
| `<img>` tags carrying `width` or `height` | **0 of 46** — 47 before `brand/logo` was deleted (F-01) | ✅ source — scan of every `.blade.php` with `/<img\b.*?(?<!-)>/s` |
| Whether that causes layout shift | **No, in 27 of the 30 image rules** — the frame fixes its own box by `position: absolute`, by both `width` and `height`, or by `aspect-ratio` (F-01) | ✅ source — every CSS rule targeting an `img`, classified |
| Where layout shift is actually possible | **Rich-text images only** — `max-width: 100%; height: auto` on three RichEditor containers (F-01b) | ✅ source |
| `<img>` tags carrying a `loading` attribute | **was 9 of 47, now 26 of 46** (F-02) | ✅ source — same scan, re-derived by `WhichPicturesCanWaitTest` |
| Images deliberately left eager | **21**, each one named: hero slides, lead and featured covers, profile headers, chrome crests, and the two script-filled lightbox images | ✅ source |
| Distinct viewport breakpoints inside `@media` | **22, across 58 queries** (F-05) | ✅ source — `grep -oE '@media[^{]*'` then widths |
| Mobile drawer had focus containment before this task | **No** (F-03) | ✅ source — no `x-trap`, `role="dialog"`, `aria-modal` or `aria-controls` in the file |
| Mobile drawer had Escape, backdrop, `aria-expanded`, scroll lock | **Yes, all four** | ✅ source |
| Alumni WhatsApp number reaches a public page | **Yes** — `https://wa.me/8801700000000` (F-04) | ✅ CI — asserted by `AlumniContactTest` at `28ff0f6` |
| A per-field visibility control for that number | **None exists**; `is_active` governs the whole profile | ✅ source — migration and form schema |
| `rel="preload"` for any font | **0** (F-07) | ✅ source |
| `font-display` on built font faces | **swap, all 59** | ✅ source — built CSS |
| Font files in the build | **59 woff2 (1.1 MB) + 59 legacy woff (1.4 MB)** (F-06) | ✅ source — `du` on `public/build/assets` |
| `@fontsource` packages declared vs imported | **8 declared, 4 imported** (F-08) | ✅ source — `package.json` vs `resources/js/app.js:494–517` |
| SEO head completeness | **Complete** — title, description, canonical, full `og:*`, `twitter:*`, JSON-LD, `<html lang>` | ✅ source — `components/seo.blade.php` |
| `robots.txt` | **Present and correct**; disallows `/admin`, `/search`; names the sitemap | ✅ source |
| Sitemap | **Served by a route**, not a static file | ✅ source — `routes/web.php:23` |
| Hero LCP priority | **`fetchpriority` set** | ✅ source — `components/hero.blade.php` |

---

## 4. Performance and accessibility tooling

| Tool | Status |
| --- | --- |
| Lighthouse | ⬜ blocked — needs a reachable URL. No score is quoted anywhere in these documents. |
| Core Web Vitals (LCP, CLS, INP) field or lab data | ⬜ blocked — same reason. F-01 and F-02 are *causes* of CLS and LCP cost, established from source; **no metric has been measured.** |
| Automated accessibility scan (axe or equivalent) | ⬜ blocked — needs a rendered page |
| Keyboard-only pass | ⬜ blocked for the site. Written as `drawerFocusWalk` in the harness: opens the drawer with Enter, Tabs up to 40 times, reports the first stop outside it, then Escapes and checks focus returned to the burger. |
| Screen-reader pass | ⬜ blocked. Needed specifically to confirm that `role="dialog"` replacing the navigation landmark on the drawer reads correctly (F-03). |
| **Front-end build** | **✅ runs here.** `npm run build` completes; `npm ci --dry-run` resolves. This is what made F-08's byte-identical before/after comparison possible, and it supplies the compressed weights: CSS 204.96 kB → **34.84 kB gzip**, JS 56.65 kB → **21.12 kB gzip**. |
| **Inspection harness itself** | **✅ verified working.** Run against a local page with planted faults, it caught all of them: a 1600px block (`past: 160` at 1440, `past: 1210` at 390), a 14×14 link, a 49×21 button, an image with no dimensions, an empty section. 54 screenshots and `findings.json` written. The validation output was deleted so no test-page screenshot sits in `docs/evidence/`. |

---

## 5. Changes made in this task

| Change | Browser | Test run here | CI | Status |
| --- | :-: | :-: | :-: | --- |
| F-03 drawer: `x-trap`, `role="dialog"`, `aria-modal`, `aria-controls`, `id` | ⬜ | ⬜ | ⬜ | ✍️ written — 5 assertions in `TheDrawerIsADialogTest.php`, not yet run |
| F-04 admin warning on the WhatsApp field | ⬜ | ⬜ | ⬜ | ✍️ written — 1 assertion added to `AlumniContactTest.php`, not yet run |
| F-02 lazy loading on 17 secondary images across 8 templates | ⬜ | ⬜ | ⬜ | ✍️ written — `WhichPicturesCanWaitTest.php`, not yet run |
| F-08b error page repainted in the site's colours, with a dark scheme | ⬜ | ⬜ | ⬜ | ✍️ written — `TheErrorPageSpeaksTheSameColourTest.php`, not yet run |
| F-08c seven unreferenced Blade components deleted | — | ⬜ | ⬜ | ✍️ written — references ruled out three ways before deleting |
| F-08 four unimported `@fontsource` packages removed | — | — | — | **✅ executed** — `npm run build` before and after is byte-identical: 121 assets, same hashes, same manifest; `npm ci --dry-run` resolves |
| `tools/inspect-site.mjs` | — | — | — | ✅ verified working against planted faults |
| `.gitignore` → `/docs/evidence/` | — | — | — | ✅ trivial |

**One finding in the report was withdrawn rather than fixed.** F-01's first
version said missing `width`/`height` caused layout shift on every page. The
count was right; the consequence was inferred without reading the CSS, and the
CSS contradicts it. It is now marked Low with the correction kept visible, and
the real exposure is recorded separately as F-01b. Two of the report's counts
were also wrong, both because `<img[^>]*>` stops at the `>` in `$person->name`;
they are corrected and now re-derived by a test.

**The test suite was not run in this container.** `vendor/` is 171 empty
directories; Composer cannot fetch the archives (403 from
`api.github.com/.../zipball` and `codeload.github.com` — the session's GitHub
credential is scoped to this repository alone). The 718 tests / 2,749
assertions quoted elsewhere in this project are CI's result at `28ff0f6` and
**do not include** the two tests added today.

**The new tests' logic was executed, even though Pest could not be.** Every
assertion in the four new test files that only reads project files — 65 of them
— was re-implemented in plain PHP with Laravel's path helpers stubbed, and run
in this container. **It found six failures that would have broken CI**, all now
fixed: the hero's deck thumbnail is correctly lazy and a blanket "hero stays
eager" rule contradicted it; the image total is 46 rather than 47 since
`brand/logo` was deleted; and the error-page test failed on its own
documentation, because the Blade comment recording the four wrong colours
contains those colours — it reads the `<style>` block alone now. The re-run is
65 passed, 0 failed.

This is not the same as running the suite. It does not cover the two assertions
that render a page through the framework, it does not run the other 718 tests,
and it is my own re-implementation rather than Pest executing the files. It
lowers the risk of a red build; it does not remove it.

**CI did not run on these commits either.** `.github/workflows/ci.yml` triggers
on a push to `main` or `develop` and on a pull request to either; a push to a
feature branch runs nothing. The six new assertions will first execute when a
pull request is opened, which has deliberately not been done.

The work was committed and pushed to `claude/npi-university-rebuild-zu0dzz` at
the repository owner's request. Nothing merged, nothing deployed — the deploy
workflow fires on a push to `main` only. No database record, configuration
value or secret was read or changed.

---

## 6. To turn the ⬜ cells into ✅

One of these two, then one command:

1. **Allow the host** — cloud environment menu in the session title bar → Edit
   → Network access; raise the access level, or add `staging.npiub.edu.bd`
   under Allowed domains with "Allow package managers" left ticked.
   <https://code.claude.com/docs/en/cloud-environments#network-access>
2. **Or send the 54 screenshots** — the nine pages above at the six widths.

Then:

```bash
node tools/inspect-site.mjs https://staging.npiub.edu.bd
```

Section 1 of this matrix is filled in from the run, not from inference.
