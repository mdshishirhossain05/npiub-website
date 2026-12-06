{{-- Fullscreen image viewer. Driven by [data-lb-open] triggers on the page
     (each carrying data-full + data-cap). Zoom, pan, prev/next, keyboard and
     swipe are wired up in app.js. --}}
<div class="glb" data-lightbox aria-hidden="true" role="dialog" aria-modal="true" aria-label="Image viewer">
    <div class="glb-backdrop" data-glb-close></div>
    <button type="button" class="glb-btn glb-close" data-glb-close aria-label="Close (Esc)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    <button type="button" class="glb-btn glb-nav glb-prev" data-glb-prev aria-label="Previous"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 6l-6 6 6 6"/></svg></button>
    <button type="button" class="glb-btn glb-nav glb-next" data-glb-next aria-label="Next"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg></button>
    <div class="glb-stage" data-glb-stage>
        <img class="glb-img" data-glb-img src="" alt="" draggable="false">
    </div>
    <div class="glb-bar">
        <span class="glb-count" data-glb-count></span>
        <span class="glb-cap" data-glb-cap></span>
        <span class="glb-tools">
            <button type="button" class="glb-btn" data-glb-zoom="-1" aria-label="Zoom out"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M8 11h6M21 21l-4.3-4.3"/></svg></button>
            <button type="button" class="glb-btn" data-glb-zoom="reset" aria-label="Reset zoom"><span class="glb-reset-label" data-glb-scale>100%</span></button>
            <button type="button" class="glb-btn" data-glb-zoom="1" aria-label="Zoom in"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M11 8v6M8 11h6M21 21l-4.3-4.3"/></svg></button>
        </span>
    </div>
</div>
