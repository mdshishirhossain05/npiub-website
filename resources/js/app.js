import './bootstrap';

// Alpine is provided by Livewire (bundled), so it is not imported here — that
// would load a second Alpine instance. Inline `x-data` in the Blade templates
// is driven by Livewire's Alpine. Everything in this file is plain JS, so none
// of it depends on Alpine's start order.

// The statistics used to count up from zero when they scrolled into view.
// They do not any more. The number is the fact; animating it makes a reader
// wait to read it, and on the department pages the markup printed a literal
// 0 for the script to overwrite — so a page whose JavaScript had not arrived
// reported that the department had no students, no teachers and no labs.

// Scroll-reveal: elements marked [data-reveal] fade/rise in when scrolled into view.
//
// The head script hid them and armed a timer that un-hides everything unless
// this runs. Telling it we are here is what disarms the timer.
document.addEventListener('DOMContentLoaded', () => {
    window.__npiubReveal = true;

    const els = document.querySelectorAll('[data-reveal]');
    if (! els.length) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        els.forEach((el) => el.classList.add('is-revealed'));
        return;
    }
    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-revealed');
                io.unobserve(entry.target);
            }
        });
    }, {
        // Zero, not 0.12: the threshold is a fraction of the *element*, so a
        // section taller than about eight screens can never show twelve per
        // cent of itself at once and would never have been revealed at all.
        threshold: 0,
        rootMargin: '0px 0px -40px 0px',
    });
    els.forEach((el) => io.observe(el));
});

// Theme — light is the primary/default; the toggle switches to dark and persists.
(function () {
    const root = document.documentElement;
    let saved = null;
    try { saved = localStorage.getItem('npiub-theme'); } catch (e) { /* ignore */ }
    root.setAttribute('data-theme', saved === 'dark' ? 'dark' : 'light');
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                root.setAttribute('data-theme', next);
                try { localStorage.setItem('npiub-theme', next); } catch (e) { /* ignore */ }
            });
        });
    });
})();

// The header hides itself. This only measures how far it has to go.
//
// .site-mast is sticky with its top edge parked --mast-hide above the window,
// so the strip and the name row scroll out of sight at the speed of the scroll
// and the menu row stops at the top. Nothing here drives that; the browser
// does. Two earlier versions drove it from this file — one collapsing a row
// with max-height, one translating the header — and the second left a white
// gap on the way back up, because a 460ms animation cannot keep pace with a
// scroll the hand is still moving.
//
// What is left is the measurement. The two rows change height with the font,
// the window, and whatever the university types into the strip, so a number
// written into the stylesheet would be right on one machine and wrong on the
// next. The class is cosmetic: it carries the shadow under the menu once the
// menu is the only row left, and no geometry depends on it being exact.
(function () {
    const mast = document.querySelector('[data-mast]');
    if (! mast) return;

    const band = mast.querySelector('.mast-nav-band');
    const head = mast.querySelector('.mast-head');

    let hide = 0;
    let ticking = false;

    const measure = () => {
        // Measure the row that stays, not the rows that go. Below 940px the
        // menu row is display:none and the name row carries the burger, so the
        // rows that go are not the same two at every width — but "everything
        // above the last row that is still drawn" is. Adding up the two by
        // name would park the whole header above the window on a phone.
        const stay = band && band.offsetHeight ? band : head;
        document.documentElement.style.setProperty('--mast-height', mast.offsetHeight + 'px');
        const next = mast.offsetHeight - (stay ? stay.offsetHeight : 0);

        if (next !== hide) {
            hide = next;
            mast.style.setProperty('--mast-hide', hide + 'px');
        }
    };

    const apply = () => {
        mast.classList.toggle('is-pinned', window.scrollY >= hide);
        ticking = false;
    };

    const onScroll = () => {
        if (! ticking) { ticking = true; requestAnimationFrame(apply); }
    };

    measure();
    apply();
    window.addEventListener('scroll', onScroll, { passive: true });
    // The strip hides some of its links below 940px and the name row changes
    // height with it, so the distance is not the same at every width.
    window.addEventListener('resize', () => { measure(); apply(); }, { passive: true });
    // Webfonts land after first paint and move both rows. Until they do, the
    // header would park at the wrong height — visibly, by a few pixels.
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(() => { measure(); apply(); });
    }
})();

// Gallery: coverflow carousel (centre highlighted, infinite rotation) + lightbox.
document.addEventListener('DOMContentLoaded', () => {
    const gallery = document.querySelector('[data-gallery]');
    const lightbox = document.querySelector('[data-lightbox]');
    if (!gallery) return;

    const track = gallery.querySelector('.dcov-track');
    const items = Array.from(gallery.querySelectorAll('[data-gal-slide]'));
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const count = items.length;
    const N = count;
    let cur = 0;
    let timer = null;

    // Full-resolution source + caption for each slide (used by the lightbox too).
    const data = items.map((s) => {
        const img = s.querySelector('.dcov-img');
        return { src: img.getAttribute('data-full') || img.src, cap: img.getAttribute('alt') || '' };
    });

    // Responsive layout, indexed by distance from centre [centre, side1, side2]:
    // `wd` = panel width, `ht` = panel height as a fraction of the track; `gap` =
    // the (equal) gap between adjacent cards. The centre is a wide landscape card;
    // offsets are derived so every gap is identical and the outermost card lands
    // near the edge (half-clipped). `vis` = panels shown each side.
    const conf = () => {
        const w = window.innerWidth;
        if (w <= 600) return { vis: 1, wd: [0.86, 0.20], ht: [1, 0.72], gap: 0.012 };
        if (w <= 900) return { vis: 2, wd: [0.64, 0.14, 0.11], ht: [1, 0.76, 0.60], gap: 0.008 };
        return { vis: 2, wd: [0.60, 0.13, 0.11], ht: [1, 0.74, 0.58], gap: 0.007 };
    };

    const layout = () => {
        const c = conf();
        const W = track.clientWidth;
        const H = track.clientHeight;
        const wd = c.wd;
        const ht = c.ht;
        // Centre offset of card at distance a — walks outward across equal gaps.
        const offAt = (a) => {
            if (a === 0) return 0;
            let o = wd[0] / 2;
            for (let j = 1; j < a; j++) o += c.gap + wd[Math.min(j, wd.length - 1)];
            return o + c.gap + wd[Math.min(a, wd.length - 1)] / 2;
        };
        items.forEach((el, i) => {
            let rel = i - cur;
            if (rel > N / 2) rel -= N;
            if (rel < -N / 2) rel += N;
            const a = Math.abs(rel);
            const sign = Math.sign(rel);
            const k = Math.min(a, wd.length - 1);
            const visible = a <= c.vis;
            const x = visible ? sign * offAt(a) * W : sign * W * 0.7;
            // When a card wraps across the ring it must teleport, not slide across.
            const prev = el._rel;
            el._rel = rel;
            if (prev !== undefined && Math.abs(rel - prev) > c.vis + 1) {
                el.style.transition = 'none';
                requestAnimationFrame(() => { el.style.transition = ''; });
            }
            el.style.width = (visible ? wd[k] * W : 0) + 'px';
            el.style.height = ht[k] * H + 'px';
            el.style.transform = `translate(-50%, -50%) translateX(${x}px)`;
            el.style.opacity = visible ? 1 : 0;
            el.style.zIndex = String(30 - a);
            el.style.pointerEvents = visible ? 'auto' : 'none';
            el.classList.toggle('is-center', rel === 0);
        });
    };

    const go = (i) => { cur = (i + N) % N; layout(); };
    const stop = () => { clearInterval(timer); timer = null; };
    const play = () => { stop(); if (N > 1 && !reduce) timer = setInterval(() => go(cur + 1), 2100); };

    items.forEach((el) => el.addEventListener('click', () => {
        const idx = Number(el.getAttribute('data-gal-slide'));
        if (idx === cur) open(cur);
        else { go(idx); play(); }
    }));
    gallery.querySelector('[data-gal-prev]')?.addEventListener('click', () => { go(cur - 1); play(); });
    gallery.querySelector('[data-gal-next]')?.addEventListener('click', () => { go(cur + 1); play(); });
    gallery.addEventListener('mouseenter', stop);
    gallery.addEventListener('mouseleave', play);
    let rt;
    window.addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(layout, 150); });
    go(0);
    play();

    // ---- Lightbox ----
    if (!lightbox) return;
    const stage = lightbox.querySelector('[data-glb-stage]');
    const lbImg = lightbox.querySelector('[data-glb-img]');
    const elCount = lightbox.querySelector('[data-glb-count]');
    const elCap = lightbox.querySelector('[data-glb-cap]');
    const elScale = lightbox.querySelector('[data-glb-scale]');
    let li = 0;
    let scale = 1;
    let tx = 0;
    let ty = 0;
    const MIN = 1;
    const MAX = 5;

    const applyTransform = () => {
        lbImg.style.transform = `translate(${tx}px, ${ty}px) scale(${scale})`;
        lbImg.classList.toggle('is-zoomed', scale > 1);
        if (elScale) elScale.textContent = Math.round(scale * 100) + '%';
    };
    const resetZoom = () => { scale = 1; tx = 0; ty = 0; applyTransform(); };

    const load = (i) => {
        li = (i + count) % count;
        lbImg.src = data[li].src;
        lbImg.alt = data[li].cap;
        if (elCount) elCount.innerHTML = String(li + 1).padStart(2, '0') + ' <span style="opacity:.55">/ ' + String(count).padStart(2, '0') + '</span>';
        if (elCap) elCap.textContent = data[li].cap;
        resetZoom();
    };

    const open = (i) => {
        load(i);
        lightbox.classList.add('is-open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        stop();
    };
    const close = () => {
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        play();
    };

    const clampPan = () => {
        // Limit panning so the image can't be dragged completely off-stage.
        const r = stage.getBoundingClientRect();
        const maxX = (r.width * (scale - 1)) / 2;
        const maxY = (r.height * (scale - 1)) / 2;
        tx = Math.max(-maxX, Math.min(maxX, tx));
        ty = Math.max(-maxY, Math.min(maxY, ty));
    };
    const zoomTo = (next) => {
        scale = Math.max(MIN, Math.min(MAX, next));
        if (scale === 1) { tx = 0; ty = 0; }
        clampPan();
        applyTransform();
    };

    lightbox.querySelectorAll('[data-glb-close]').forEach((b) => b.addEventListener('click', close));
    lightbox.querySelector('[data-glb-prev]')?.addEventListener('click', () => load(li - 1));
    lightbox.querySelector('[data-glb-next]')?.addEventListener('click', () => load(li + 1));
    lightbox.querySelectorAll('[data-glb-zoom]').forEach((b) => b.addEventListener('click', () => {
        const v = b.getAttribute('data-glb-zoom');
        if (v === 'reset') resetZoom();
        else zoomTo(scale + Number(v) * 0.5);
    }));

    // Wheel to zoom, double-click to toggle, drag to pan.
    stage.addEventListener('wheel', (e) => { e.preventDefault(); zoomTo(scale - Math.sign(e.deltaY) * 0.25); }, { passive: false });
    lbImg.addEventListener('dblclick', () => (scale > 1 ? resetZoom() : zoomTo(2.5)));
    let dragging = false;
    let sx = 0;
    let sy = 0;
    const down = (x, y) => { if (scale <= 1) return; dragging = true; sx = x - tx; sy = y - ty; lbImg.classList.add('is-panning'); };
    const move = (x, y) => { if (!dragging) return; tx = x - sx; ty = y - sy; clampPan(); applyTransform(); };
    const up = () => { dragging = false; lbImg.classList.remove('is-panning'); };
    lbImg.addEventListener('mousedown', (e) => { e.preventDefault(); down(e.clientX, e.clientY); });
    window.addEventListener('mousemove', (e) => move(e.clientX, e.clientY));
    window.addEventListener('mouseup', up);
    lbImg.addEventListener('touchstart', (e) => { if (e.touches.length === 1) down(e.touches[0].clientX, e.touches[0].clientY); }, { passive: true });
    lbImg.addEventListener('touchmove', (e) => { if (dragging && e.touches.length === 1) { move(e.touches[0].clientX, e.touches[0].clientY); } }, { passive: true });
    lbImg.addEventListener('touchend', up);

    document.addEventListener('keydown', (e) => {
        if (!lightbox.classList.contains('is-open')) return;
        if (e.key === 'Escape') close();
        else if (e.key === 'ArrowLeft') load(li - 1);
        else if (e.key === 'ArrowRight') load(li + 1);
        else if (e.key === '+' || e.key === '=') zoomTo(scale + 0.5);
        else if (e.key === '-') zoomTo(scale - 0.5);
    });
});

// Generic grid lightbox: any [data-lb-open] trigger (carrying data-full +
// data-cap) opens the shared [data-lightbox] viewer and navigates across all
// triggers on the page. Skipped on pages where the department coverflow above
// already owns the lightbox.
document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelector('[data-gallery]')) return;
    const lightbox = document.querySelector('[data-lightbox]');
    const triggers = Array.from(document.querySelectorAll('[data-lb-open]'));
    if (!lightbox || !triggers.length) return;

    const data = triggers.map((t) => ({
        src: t.getAttribute('data-full') || t.querySelector('img')?.getAttribute('src') || '',
        cap: t.getAttribute('data-cap') || t.querySelector('img')?.getAttribute('alt') || '',
    }));
    const count = data.length;
    const stage = lightbox.querySelector('[data-glb-stage]');
    const lbImg = lightbox.querySelector('[data-glb-img]');
    const elCount = lightbox.querySelector('[data-glb-count]');
    const elCap = lightbox.querySelector('[data-glb-cap]');
    const elScale = lightbox.querySelector('[data-glb-scale]');
    let li = 0;
    let scale = 1;
    let tx = 0;
    let ty = 0;
    const MIN = 1;
    const MAX = 5;

    const apply = () => {
        lbImg.style.transform = `translate(${tx}px, ${ty}px) scale(${scale})`;
        lbImg.classList.toggle('is-zoomed', scale > 1);
        if (elScale) elScale.textContent = Math.round(scale * 100) + '%';
    };
    const reset = () => { scale = 1; tx = 0; ty = 0; apply(); };
    const load = (i) => {
        li = (i + count) % count;
        lbImg.src = data[li].src;
        lbImg.alt = data[li].cap;
        if (elCount) elCount.innerHTML = String(li + 1).padStart(2, '0') + ' <span style="opacity:.55">/ ' + String(count).padStart(2, '0') + '</span>';
        if (elCap) elCap.textContent = data[li].cap;
        reset();
    };
    const open = (i) => {
        load(i);
        lightbox.classList.add('is-open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    };
    const close = () => {
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };
    const clamp = () => {
        const r = stage.getBoundingClientRect();
        const mx = (r.width * (scale - 1)) / 2;
        const my = (r.height * (scale - 1)) / 2;
        tx = Math.max(-mx, Math.min(mx, tx));
        ty = Math.max(-my, Math.min(my, ty));
    };
    const zoom = (n) => {
        scale = Math.max(MIN, Math.min(MAX, n));
        if (scale === 1) { tx = 0; ty = 0; }
        clamp();
        apply();
    };

    triggers.forEach((t, i) => t.addEventListener('click', (e) => { e.preventDefault(); open(i); }));
    lightbox.querySelectorAll('[data-glb-close]').forEach((b) => b.addEventListener('click', close));
    lightbox.querySelector('[data-glb-prev]')?.addEventListener('click', () => load(li - 1));
    lightbox.querySelector('[data-glb-next]')?.addEventListener('click', () => load(li + 1));
    lightbox.querySelectorAll('[data-glb-zoom]').forEach((b) => b.addEventListener('click', () => {
        const v = b.getAttribute('data-glb-zoom');
        if (v === 'reset') reset();
        else zoom(scale + Number(v) * 0.5);
    }));
    stage.addEventListener('wheel', (e) => { e.preventDefault(); zoom(scale - Math.sign(e.deltaY) * 0.25); }, { passive: false });
    lbImg.addEventListener('dblclick', () => (scale > 1 ? reset() : zoom(2.5)));

    // Drag to pan when zoomed; swipe left/right to change photo when not.
    let dragging = false;
    let sx = 0;
    let sy = 0;
    let startX = 0;
    let startY = 0;
    let moved = false;
    const down = (x, y) => { startX = x; startY = y; moved = false; if (scale > 1) { dragging = true; sx = x - tx; sy = y - ty; lbImg.classList.add('is-panning'); } };
    const mv = (x, y) => { if (Math.abs(x - startX) > 6 || Math.abs(y - startY) > 6) moved = true; if (!dragging) return; tx = x - sx; ty = y - sy; clamp(); apply(); };
    const up = (x) => { if (dragging) { dragging = false; lbImg.classList.remove('is-panning'); } else if (scale <= 1 && moved) { const dx = x - startX; if (Math.abs(dx) > 50) load(dx < 0 ? li + 1 : li - 1); } };
    lbImg.addEventListener('mousedown', (e) => { e.preventDefault(); down(e.clientX, e.clientY); });
    window.addEventListener('mousemove', (e) => mv(e.clientX, e.clientY));
    window.addEventListener('mouseup', (e) => up(e.clientX));
    lbImg.addEventListener('touchstart', (e) => { if (e.touches.length === 1) down(e.touches[0].clientX, e.touches[0].clientY); }, { passive: true });
    lbImg.addEventListener('touchmove', (e) => { if (e.touches.length === 1) mv(e.touches[0].clientX, e.touches[0].clientY); }, { passive: true });
    lbImg.addEventListener('touchend', (e) => up((e.changedTouches[0] || {}).clientX ?? startX));

    document.addEventListener('keydown', (e) => {
        if (!lightbox.classList.contains('is-open')) return;
        if (e.key === 'Escape') close();
        else if (e.key === 'ArrowLeft') load(li - 1);
        else if (e.key === 'ArrowRight') load(li + 1);
        else if (e.key === '+' || e.key === '=') zoom(scale + 0.5);
        else if (e.key === '-') zoom(scale - 0.5);
    });
});

// Alumni carousel: seamless infinite rotation (cloned track, transform-based).
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-alumni]').forEach((shell) => {
        const track = shell.querySelector('[data-alumni-track]');
        const viewport = shell.querySelector('.alumc-viewport');
        if (!track || !viewport) return;
        const originals = Array.from(track.children);
        const n = originals.length;
        if (n < 2) return;
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const gap = parseFloat(getComputedStyle(track).columnGap) || 22;
        const stepPx = () => originals[0].getBoundingClientRect().width + gap;
        const loopable = () => track.scrollWidth > viewport.clientWidth + 4;

        let cloned = false;
        const ensureClones = () => {
            if (cloned) return;
            originals.forEach((c) => {
                const cl = c.cloneNode(true);
                cl.setAttribute('aria-hidden', 'true');
                cl.tabIndex = -1;
                track.appendChild(cl);
            });
            cloned = true;
        };

        let idx = 0;
        let animating = false;
        let timer = null;

        const apply = (smooth) => {
            track.style.transition = smooth ? 'transform .6s cubic-bezier(.22, 1, .36, 1)' : 'none';
            track.style.transform = `translateX(${-idx * stepPx()}px)`;
        };
        const go = (dir) => {
            if (animating || ! loopable()) return;
            ensureClones();
            if (dir < 0 && idx <= 0) {
                idx = n;
                apply(false);
                requestAnimationFrame(() => { animating = true; idx -= 1; apply(true); });
                return;
            }
            animating = true;
            idx += dir;
            apply(true);
        };
        track.addEventListener('transitionend', (e) => {
            if (e.propertyName !== 'transform') return;
            animating = false;
            if (idx >= n) { idx -= n; apply(false); }
            else if (idx < 0) { idx += n; apply(false); }
        });

        const stop = () => { clearInterval(timer); timer = null; };
        const play = () => { stop(); if (! reduce && loopable()) timer = setInterval(() => go(1), 4000); };

        const arrows = Array.from(shell.querySelectorAll('.alumc-arrow'));
        const syncArrows = () => arrows.forEach((a) => { a.style.display = (cloned || loopable()) ? '' : 'none'; });

        shell.querySelector('[data-alumni-prev]')?.addEventListener('click', () => { go(-1); play(); });
        shell.querySelector('[data-alumni-next]')?.addEventListener('click', () => { go(1); play(); });
        shell.addEventListener('mouseenter', stop);
        shell.addEventListener('mouseleave', play);
        let rt;
        window.addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(() => { idx = 0; apply(false); syncArrows(); }, 150); });

        apply(false);
        syncArrows();
        play();
    });
});

// Self-hosted webfonts, bundled by Vite (no external CDN — better privacy and
// speed on slower connections).
//
// Four faces, two scripts, two roles. Both scripts get a serif for display and
// a sans for everything else, which is what stops a Bangla headline and an
// English one sounding like two different publications — see the stacks in
// app.css for how a single declaration reaches both.
//
// Newsreader, back, and this time at the size it was drawn for.
//
// It was here before Literata, at the text optical size and at 600, and the
// owner's verdict then was that the site looked cheap. The owner then asked
// for type like Harvard's: modern, professional, minimal. Harvard's own site
// sets its headlines in Canela, which is a licensed face and not ours to
// ship. Four free faces were shown on the real hero and the owner chose
// this one.
//
// What changed is the variable file with the optical-size axis. The browser
// picks the size from the font-size (font-optical-sizing: auto), so a hero
// headline gets the display cut — fine joins and high contrast at 400, the
// quality that makes Canela read as it does — while a card title keeps the
// sturdier text cut. One family, both jobs.
import '@fontsource-variable/newsreader/opsz.css';
import '@fontsource-variable/newsreader/opsz-italic.css';
// Public Sans replaced Libre Franklin, which had replaced Inter. The argument
// against Inter stands — it is the default interface face of the last five
// years, so a page set in it reads as an application. Public Sans is the US
// Web Design System's face and is itself drawn from Libre Franklin, so this is
// the same Franklin Gothic register with the drawing finished to the standard
// a government design system has to meet.
import '@fontsource/public-sans/400.css';
import '@fontsource/public-sans/500.css';
import '@fontsource/public-sans/600.css';
import '@fontsource/public-sans/700.css';
// Bangla. Noto Sans and Noto Serif Bengali are Google's fallback faces — what
// a page shows when nobody has chosen a typeface — and most of this site's
// news and notices are in Bangla, so they were deciding how the whole site
// reads. Tiro Bangla is John Hudson's, drawn with the care the Latin faces
// above get, and it is the owner's own choice from four shown side by side.
//
// It ships one weight. That is a real constraint and it is handled in app.css
// rather than papered over: font-synthesis is off, so a Bangla heading set at
// 600 draws at 400 instead of being smeared into a fake bold, and the headings
// carry their emphasis in size. One family covers both roles here because
// there is only one weight to cover them with.
import '@fontsource/tiro-bangla/400.css';
import '@fontsource/tiro-bangla/400-italic.css';


// Keep the outline tied to the headings an editor actually published.
const readingPages = new Set([
    'programs.show', 'departments.show', 'faculty.show', 'faculties.show',
    'officers.show', 'offices.show', 'advisers.show', 'admissions',
    'admissions.undergraduate', 'admissions.graduate', 'admissions.fees',
    'admissions.financial-aid', 'research.show', 'news.show', 'events.show',
    'alumni.show', 'notices.show', 'pages.show',
]);

function addPageOutline() {
    if (!readingPages.has(document.body.dataset.page)) return;
    const main = document.querySelector('main');
    const title = main?.querySelector('h1');
    if (!title || main.querySelector('.page-outline')) return;

    const headings = [...main.querySelectorAll('h2')].filter(heading =>
        heading.compareDocumentPosition(title) & Node.DOCUMENT_POSITION_PRECEDING
        && heading.textContent.trim() && heading.getClientRects().length
        && !heading.closest('[hidden], .sr-only, [aria-hidden="true"]')
        && !heading.classList.contains('sr-only'));
    if (headings.length < 3) return;

    const nav = document.createElement('nav');
    nav.className = 'page-outline';
    nav.setAttribute('aria-label', 'On this page');
    const list = document.createElement('div');
    list.className = 'wrap';
    const label = document.createElement('strong');
    label.textContent = 'On this page';
    list.append(label);
    headings.forEach((heading, index) => {
        if (!heading.id) {
            let id = 'page-section-' + (index + 1);
            while (document.getElementById(id)) id += '-section';
            heading.id = id;
        }
        const link = document.createElement('a');
        link.href = '#' + encodeURIComponent(heading.id);
        link.textContent = heading.textContent.trim();
        list.append(link);
    });
    if (headings.length > 5 && window.matchMedia('(max-width: 760px)').matches) {
        const details = document.createElement('details');
        const summary = document.createElement('summary');
        summary.textContent = 'On this page';
        label.remove();
        details.append(summary, list);
        nav.append(details);
    } else {
        nav.append(list);
    }
    let cover = title;
    while (cover.parentElement && cover.parentElement !== main) cover = cover.parentElement;
    if (cover.contains(headings[0])) {
        headings[0].before(nav);
    } else {
        cover.after(nav);
    }
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', addPageOutline, { once: true });
} else {
    addPageOutline();
}
