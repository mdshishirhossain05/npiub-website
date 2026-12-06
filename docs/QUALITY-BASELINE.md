# Quality Baseline — Accessibility & SEO

A record of the objective quality audit run against the public site, so
improvements are measurable over time and can be cited (e.g. in a research
paper). Re-run the audit after significant frontend changes.

## Method

- **Tool:** axe-core 4.10 (industry-standard automated accessibility engine),
  driven through a headless Chromium browser.
- **Standard:** WCAG 2.0/2.1 Level A and AA (`wcag2a`, `wcag2aa` rule tags).
- **Coverage:** 15 representative pages — home, research (index + article),
  faculty, contact, about, admissions, news, notices, events, alumni, gallery,
  downloads, a department, a programme, and search.
- **Themes:** audited in both light and dark mode.

## Result (2026-08-15)

| Metric | Result |
| --- | --- |
| WCAG 2 A/AA violations — light mode | **0** |
| WCAG 2 A/AA violations — dark mode | **0** |
| Pages with a single `<h1>` | 15 / 15 |
| Images missing `alt` text | 0 |
| Pages with `<title>` + meta description | 15 / 15 |
| Pages with `lang`, canonical, Open Graph | 15 / 15 |
| Structured data (JSON-LD) | NewsArticle, ScholarlyArticle, Event present |

Starting point before fixes: **95 violations** (94 colour-contrast, 1 ARIA).

## What was fixed to reach zero

1. **Colour contrast (WCAG 1.4.3).** Darkened the light-theme `--muted` and
   `--gold` text tokens and the footer credit grey to clear the 4.5:1 ratio;
   moved solid green-filled chips/badges from `--green` (which lightens in dark
   mode) to `--action` (dark green in both themes) so white text always passes;
   pinned the news-ticker tag to a fixed dark gold.
2. **Heading hierarchy (WCAG 1.3.1).** The hero slider emitted one `<h1>` per
   slide; only the first slide is now an `<h1>`, the rest are styled paragraphs.
3. **ARIA (WCAG 4.1.2).** Removed a prohibited `aria-label` from the disabled
   pagination controls.
4. **Pagination.** Replaced Laravel's and Livewire's default grey/blue Tailwind
   pagination with a compact, theme-aware, on-brand version built on the design
   tokens — accessible in both themes.

## Not yet measured (next steps)

- **Performance / Lighthouse** (Largest Contentful Paint, Total Blocking Time,
  Cumulative Layout Shift). Requires a Lighthouse run; recommended before the
  paper's evaluation section.
- **Manual accessibility checks** automated tools cannot cover — keyboard-only
  navigation, focus-visible order, screen-reader labelling of the search and
  faculty-directory widgets.

## How to re-run

Install axe-core locally (`npm install axe-core --no-save`), serve the app, and
run axe against each page in a headless browser for the `wcag2a`/`wcag2aa`
tags in both `light` and `[data-theme="dark"]` states.
