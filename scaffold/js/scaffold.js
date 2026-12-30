/** Scaffold: what every page of the style shares. No library is needed. */
(() => {
    'use strict';
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const root = document.documentElement;
    const css = (el, name) => getComputedStyle(el).getPropertyValue(name).trim();
    const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
    const say = (s, ...a) => a.reduce((x, v) => x.replace(/%(\d\$)?[sd]/, v), s || '');
    const number = (v, d = 0) => Number(v).toLocaleString('en-GB', { maximumFractionDigits: d });
    // Tells whether an element is on the screen: on(share) and off()
    const seen = (el, on, off) => {
        if (!('IntersectionObserver' in window)) {
            on(1);
            return;
        }
        new IntersectionObserver((l) => l.forEach((e) => (e.isIntersecting ? on(e.intersectionRatio) : off && off()))).observe(el);
    };
    // Whether the page is on its dark side, and a call when somebody switches the light
    const dark = () => root.getAttribute('data-bs-theme') === 'dark';
    const turned = (fn) => new MutationObserver(fn).observe(root, { attributes: true, attributeFilter: ['data-bs-theme'] });
    // A canvas is never sharper than the machine can draw it
    const sharp = (w, h, most = 2.6e6) => Math.min(devicePixelRatio || 1, 2, Math.max(1, Math.sqrt(most / (w * h || 1))));

    // Half old, half new. On the page of a room the line is a slider, on a card it follows the pointer. The document
    // listens, because cards also arrive later: with the filter, the next page and "load more".
    document.addEventListener('input', (e) => {
        const box = e.target.closest('.sf-halves');
        if (box) box.style.setProperty('--x', e.target.value + '%');
    });
    let held = null;
    const drop = () => {
        if (held) {
            held.classList.remove('is-held');
            held.style.removeProperty('--x');
            held = null;
        }
    };
    document.addEventListener(
        'pointermove',
        (e) => {
            const card = e.target.closest('.sf-card.is-room'),
                box = card ? $('.sf-halves', card) : null;
            if (box !== held) drop();
            if (!box) return;
            held = box;
            const r = box.getBoundingClientRect();
            box.classList.add('is-held');
            box.style.setProperty('--x', (clamp((e.clientX - r.left) / r.width, 0.02, 0.98) * 100).toFixed(1) + '%');
        },
        { passive: true },
    );
    root.addEventListener('pointerleave', drop);

    window.TpScaffold = { $, $$, still, css, clamp, say, number, seen, dark, turned, sharp };
})();
