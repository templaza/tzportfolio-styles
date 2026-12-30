/** Syllabus: what every page of the style shares. No library is needed. */
(() => {
    'use strict';
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const root = document.documentElement;
    const css = (el, name) => getComputedStyle(el).getPropertyValue(name).trim();
    const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
    const say = (s, ...a) => {
        let i = 0;
        return (s || '').replace(/%(?:(\d)\$)?[sd]/g, (m, n) => a[n ? n - 1 : i++] ?? '');
    };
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

    // The engraving of a master's degree. Drawn when it comes into view, again when the light or the size changes, and it
    // turns for as long as the pointer is on its card.
    const plates = new Map();
    const draw = (el) => {
        const E = window.SyllabusEngrave,
            p = plates.get(el);
        if (!E || !p || !el.clientWidth) return;
        p.wide = el.clientWidth;
        const [ctx, w, h] = E.fit(el),
            s = p.shape,
            // The outermost curve touches the edge of the plate and is not cut off
            r = (Math.min(w, h) / 2 - 2) / (0.86 + 0.86 * s.e + 1.15 * s.w);
        E.rosette(ctx, { x: w / 2, y: h / 2, r, shape: s, turn: p.turn, lines: Number(el.dataset.syLines) || (r < 90 ? 15 : 22), width: r < 90 ? 0.6 : 0.75, inks: [css(el, '--sy-ink-a') || '#12346b', css(el, '--sy-ink-b') || '#b4481f'] });
    };
    // One engraving per frame, so that a row of cards does not stop the page
    const queue = [];
    const next = () => {
        draw(queue.shift());
        if (queue.length) requestAnimationFrame(next);
    };
    const later = (el) => queue.push(el) === 1 && requestAnimationFrame(next);
    const eye = 'IntersectionObserver' in window ? new IntersectionObserver((l) => l.forEach((e) => e.isIntersecting && (eye.unobserve(e.target), later(e.target))), { rootMargin: '300px' }) : null;
    const size = 'ResizeObserver' in window ? new ResizeObserver((l) => l.forEach((e) => {
                      const p = plates.get(e.target);
                      // The first drawing belongs to the moment it comes into view
                      if (p?.wide && Math.abs(p.wide - e.target.clientWidth) > 1) draw(e.target);
                  })) : null;
    const plate = (el) => {
        if (plates.has(el) || !window.SyllabusEngrave) return;
        plates.set(el, { shape: window.SyllabusEngrave.shape(el.dataset.syRosette), turn: 0 });
        eye ? eye.observe(el) : draw(el);
        size?.observe(el);
    };
    let turning = null;
    const turn = () => {
        if (!turning) return;
        plates.get(turning).turn += 0.012;
        draw(turning);
        requestAnimationFrame(turn);
    };
    document.addEventListener('pointerover', (e) => {
        if (still) return;
        const el = $('canvas[data-sy-rosette]', e.target.closest('.sy-card.is-graduate, .sy-show.is-graduate') || document.createElement('i')),
            was = turning;
        turning = plates.has(el) ? el : null;
        if (turning && !was) requestAnimationFrame(turn);
    });
    turned(() => plates.forEach((p, el) => el.width && draw(el)));

    // Searching the index of all programmes. What somebody has typed stays in the address, so the list can be sent on.
    const find = (box) => {
        const field = $('[data-sy-find]', box),
            none = $('[data-sy-none]', box);
        if (!field || field.dataset.ready) return;
        field.dataset.ready = 1;
        const go = () => {
            const words = field.value.toLowerCase().split(/\s+/).filter(Boolean);
            let hits = 0;
            $$('.sy-faculty', box).forEach((f) => {
                let some = 0;
                $$('li', f).forEach((li) => {
                    li.hidden = !words.every((w) => li.dataset.words.includes(w));
                    some += li.hidden ? 0 : 1;
                });
                f.hidden = !some;
                hits += some;
            });
            none.hidden = hits > 0;
        };
        field.addEventListener('input', go);
        go();
    };

    // Cards also arrive later: with the filter, the next page and "load more"
    const dress = () => {
        $$('canvas[data-sy-rosette]').forEach(plate);
        $$('[data-sy-index]').forEach(find);
    };
    const start = () => {
        dress();
        const lists = $$('.sy-list').map((l) => l.parentElement);
        lists.forEach((l) => new MutationObserver(dress).observe(l, { childList: true, subtree: true }));
    };
    // Scripts with "defer" run in their order, so the engraver is there once the page is
    document.readyState === 'complete' ? start() : addEventListener('DOMContentLoaded', start);

    window.TpSyllabus = { $, $$, still, css, clamp, say, number, seen, dark, turned, sharp };
})();
