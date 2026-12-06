/**
 * The rendered-page inspection this project has never been able to run.
 *
 * Everything written about this site's appearance so far has been written from
 * its source: from the stylesheet, from the templates, and from static HTML
 * assembled by hand to sit in front of the compiled CSS. None of that is the
 * site. A template can be right and the page still wrong — a heading that
 * wraps onto three lines at 390px, a card that pushes the page 40px wider than
 * the screen, a photograph that arrives at a different shape than the frame
 * expects. Those are only visible in a browser, at a real width, with the real
 * database behind them.
 *
 * This script is that inspection, ready to run. It needs one thing this
 * container does not have: a reachable site. staging.npiub.edu.bd and
 * npiub.edu.bd are both refused by the environment's egress policy (403 to
 * CONNECT), and the app cannot be served locally either, because vendor/ is
 * 171 empty directories and Composer has no credential for the GitHub hosts
 * its package archives come from.
 *
 * So: when either of those is fixed, this runs unattended.
 *
 *   node tools/inspect-site.mjs https://staging.npiub.edu.bd
 *   node tools/inspect-site.mjs http://127.0.0.1:8000        # php artisan serve
 *
 * It writes full-page screenshots and a findings.json to docs/evidence/,
 * which is outside the webroot. It only reads: no form is submitted, no link
 * that changes anything is clicked.
 */
import { mkdir, writeFile } from 'node:fs/promises';
import { readFileSync, existsSync } from 'node:fs';
import { X509Certificate, createHash } from 'node:crypto';
import path from 'node:path';

/**
 * Outbound HTTPS in this container goes through a proxy that re-terminates
 * TLS, so a page served to Chromium is signed by the proxy's own CA. curl and
 * node are pointed at that CA already; Chromium is not, and every navigation
 * fails with ERR_CERT_AUTHORITY_INVALID.
 *
 * The fix is *not* --ignore-certificate-errors. That turns verification off for
 * every certificate, which would make this harness happily screenshot a page
 * served by anybody. Instead we pin exactly one public key: the proxy CA this
 * environment installed, read off disk and hashed here. Chromium accepts that
 * key and nothing else, so a genuinely bad certificate still fails.
 *
 * On a machine with no such proxy the file is absent, no flag is passed, and
 * ordinary verification applies.
 */
function proxyCaPin() {
    const caPath = '/root/.ccr/agent-proxy-ca.crt';

    if (!existsSync(caPath)) {
        return [];
    }

    const spki = new X509Certificate(readFileSync(caPath))
        .publicKey.export({ type: 'spki', format: 'der' });

    return [`--ignore-certificate-errors-spki-list=${createHash('sha256').update(spki).digest('base64')}`];
}

/**
 * ESM ignores NODE_PATH, so a globally installed Playwright is invisible to a
 * bare import. Look where it actually is: the project's own node_modules
 * first, which is where `npm i -D playwright` puts it, then the global prefix
 * this container keeps it under.
 */
async function loadChromium() {
    const candidates = [
        'playwright',
        path.resolve('node_modules/playwright/index.js'),
        '/opt/node22/lib/node_modules/playwright/index.js',
        '/usr/lib/node_modules/playwright/index.js',
    ];

    for (const candidate of candidates) {
        try {
            const mod = await import(candidate);
            // Playwright is CommonJS: imported by path it arrives wrapped in
            // `default`, imported by name it does not.
            const chromium = mod.chromium ?? mod.default?.chromium;

            if (chromium) {
                return chromium;
            }
        } catch {
            // Try the next one; report only if none of them works.
        }
    }

    throw new Error('Playwright not found. Install it with: npm i -D playwright');
}

const chromium = await loadChromium();

const BASE = (process.argv[2] || '').replace(/\/$/, '');

if (!BASE) {
    console.error('Usage: node tools/inspect-site.mjs <base-url>');
    process.exit(2);
}

const OUT = path.resolve('docs/evidence');

// The nine pages the brief names. "Leadership" is /administration here; there
// is no /leadership route, which is worth knowing in itself.
const PAGES = [
    ['homepage', '/'],
    ['academics', '/academics'],
    ['admissions', '/admissions'],
    ['faculty', '/faculty'],
    ['leadership', '/administration'],
    ['notices', '/notices'],
    ['news', '/news'],
    ['downloads', '/downloads'],
    ['contact', '/contact'],
];

// 1440 and 1280 are the two desktop widths most of the traffic will arrive at;
// 900 and 768 are where the tablet layouts live; 390 is a current phone and
// 320 is the narrowest width still worth supporting, where text that has
// nowhere left to go starts pushing the page sideways.
const WIDTHS = [1440, 1280, 900, 768, 390, 320];

/** What a page is asked about itself, once it has loaded and settled. */
function probe() {
    const doc = document.documentElement;
    const overflowing = [];

    // An element wider than the window is what a sideways scrollbar is made
    // of. Report the worst offenders rather than every descendant of them.
    for (const el of document.body.querySelectorAll('*')) {
        const r = el.getBoundingClientRect();
        if (r.width === 0 || r.height === 0) continue;
        const past = Math.round(r.right - doc.clientWidth);
        if (past > 2 || Math.round(r.left) < -2) {
            overflowing.push({
                past,
                left: Math.round(r.left),
                tag: el.tagName.toLowerCase(),
                cls: (el.getAttribute('class') || '').slice(0, 80),
            });
        }
    }
    overflowing.sort((a, b) => b.past - a.past);

    // A target smaller than 24x24 fails WCAG 2.5.8, and small targets are
    // where a phone layout usually gives itself away.
    const small = [];
    for (const el of document.querySelectorAll('a, button, [role="button"], summary, input, select')) {
        const r = el.getBoundingClientRect();
        if (r.width === 0 || r.height === 0) continue;
        if (r.width < 24 || r.height < 24) {
            small.push({
                size: `${Math.round(r.width)}x${Math.round(r.height)}`,
                tag: el.tagName.toLowerCase(),
                text: (el.textContent || '').trim().slice(0, 40),
                cls: (el.getAttribute('class') || '').slice(0, 60),
            });
        }
    }

    // An image whose rendered shape is not the shape of the file is a photo
    // being squashed, and an image with no width/height attribute is a piece
    // of layout shift waiting for a slow connection.
    const images = [];
    for (const img of document.images) {
        const r = img.getBoundingClientRect();
        if (r.width === 0 || r.height === 0) continue;
        const natural = img.naturalWidth && img.naturalHeight ? img.naturalWidth / img.naturalHeight : null;
        const drawn = r.width / r.height;
        images.push({
            src: (img.currentSrc || img.src).split('/').pop(),
            drawn: `${Math.round(r.width)}x${Math.round(r.height)}`,
            natural: img.naturalWidth ? `${img.naturalWidth}x${img.naturalHeight}` : 'not loaded',
            hasDimAttrs: img.hasAttribute('width') && img.hasAttribute('height'),
            // Over about 2% out and the distortion is visible on a face.
            distorted: natural ? Math.abs(natural - drawn) / natural > 0.02 : false,
            oversized: img.naturalWidth > r.width * window.devicePixelRatio * 2,
        });
    }

    return {
        scrollWidth: doc.scrollWidth,
        clientWidth: doc.clientWidth,
        scrollsSideways: doc.scrollWidth > doc.clientWidth + 1,
        overflowing: overflowing.slice(0, 12),
        smallTargets: small.slice(0, 12),
        images,
        headings: [...document.querySelectorAll('h1, h2, h3')].map((h) => ({
            level: h.tagName,
            text: (h.textContent || '').trim().slice(0, 70),
            lines: Math.round(h.getBoundingClientRect().height / parseFloat(getComputedStyle(h).lineHeight || '0')) || null,
        })).slice(0, 25),
        emptySections: [...document.querySelectorAll('section')]
            .filter((s) => (s.textContent || '').trim().length < 24)
            .map((s) => (s.getAttribute('class') || s.tagName).slice(0, 60)),
    };
}

/**
 * Open the drawer with the keyboard alone and see where Tab actually goes.
 * This is the question source code cannot answer: x-trap being present in a
 * template is not the same as focus staying put in a browser.
 */
async function drawerFocusWalk(page) {
    const burger = page.locator('.burger');
    if ((await burger.count()) === 0) return { skipped: 'no .burger at this width' };

    await burger.first().focus();
    await page.keyboard.press('Enter');
    await page.waitForTimeout(450);

    const visible = await page.locator('#mobile-nav, .mnav').first().isVisible().catch(() => false);
    if (!visible) return { opened: false };

    const walk = [];
    let escaped = false;

    for (let i = 0; i < 40; i++) {
        await page.keyboard.press('Tab');
        const where = await page.evaluate(() => {
            const el = document.activeElement;
            if (!el || el === document.body) return { outside: true, tag: 'body' };
            const drawer = document.querySelector('#mobile-nav, .mnav');
            return {
                tag: el.tagName.toLowerCase(),
                text: (el.textContent || el.getAttribute('aria-label') || '').trim().slice(0, 34),
                outside: !(drawer && drawer.contains(el)),
            };
        });
        walk.push(where);
        if (where.outside) { escaped = true; break; }
    }

    await page.keyboard.press('Escape');
    await page.waitForTimeout(350);
    const returned = await page.evaluate(() =>
        (document.activeElement?.getAttribute('class') || '').includes('burger')
    );

    return { opened: true, focusEscaped: escaped, stops: walk.length, walk, focusReturnedToBurger: returned };
}

const browser = await chromium.launch({ args: proxyCaPin() });
const findings = { base: BASE, ranAt: new Date().toISOString(), widths: WIDTHS, pages: {} };

await mkdir(OUT, { recursive: true });

for (const [name, route] of PAGES) {
    findings.pages[name] = { route, viewports: {} };

    for (const width of WIDTHS) {
        const context = await browser.newContext({
            viewport: { width, height: width <= 430 ? 844 : 900 },
            deviceScaleFactor: 2,
            isMobile: width <= 430,
            hasTouch: width <= 430,
        });
        const page = await context.newPage();

        const consoleErrors = [];
        const failedRequests = [];
        page.on('console', (m) => m.type() === 'error' && consoleErrors.push(m.text().slice(0, 200)));
        page.on('requestfailed', (r) => failedRequests.push(`${r.failure()?.errorText} ${r.url().slice(0, 120)}`));

        const entry = { consoleErrors, failedRequests };

        try {
            const response = await page.goto(BASE + route, { waitUntil: 'networkidle', timeout: 45000 });
            entry.status = response?.status() ?? null;

            // Let the scroll-reveal animation finish, or nothing below the fold
            // is in the screenshot.
            await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
            await page.waitForTimeout(900);
            await page.evaluate(() => window.scrollTo(0, 0));
            await page.waitForTimeout(400);

            Object.assign(entry, await page.evaluate(probe));

            const file = `${name}-${width}.png`;
            await page.screenshot({ path: path.join(OUT, file), fullPage: true });
            entry.screenshot = file;

            if (width <= 768) {
                entry.drawer = await drawerFocusWalk(page);
            }
        } catch (error) {
            entry.error = String(error).slice(0, 300);
        }

        findings.pages[name].viewports[width] = entry;
        console.log(`${name} @ ${width}  ${entry.error ? 'FAILED: ' + entry.error : (entry.scrollsSideways ? 'SCROLLS SIDEWAYS' : 'ok')}`);

        await context.close();
    }
}

await browser.close();
await writeFile(path.join(OUT, 'findings.json'), JSON.stringify(findings, null, 2));
console.log(`\nWrote ${OUT}/findings.json and the screenshots beside it.`);
