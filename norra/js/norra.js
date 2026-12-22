/**
 * Norra: the picture of a line follows the pointer. The style sets where it rests;
 * this file only moves it a little from there (--tp-x and --tp-y, in pixels).
 */
(function (window, document) {
    'use strict';

    if (!window.matchMedia('(hover: hover) and (prefers-reduced-motion: no-preference)').matches) {
        return;
    }

    document.addEventListener('pointermove', function (event) {
        var card = event.target.closest && event.target.closest('#portfolio.tp-style-norra .tp-card');
        if (!card) {
            return;
        }
        var box = card.getBoundingClientRect();
        card.style.setProperty('--tp-x', Math.round((event.clientX - box.left - box.width / 2) * .18));
        card.style.setProperty('--tp-y', Math.round((event.clientY - box.top - box.height / 2) * .35));
    }, {passive: true});
})(window, document);
