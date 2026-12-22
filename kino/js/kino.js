/**
 * Kino: counter, progress line and previous / next buttons of the reel.
 * The reel itself is a scroll-snap list and works without this file.
 */
(function (document) {
    'use strict';

    function init(root) {
        var reel = root.querySelector('.js-tp-portfolio');
        var bar = root.querySelector('.tp-reel');
        if (!reel || !bar) {
            return;
        }
        var current = bar.querySelector('.tp-reel__current-number');
        var total = bar.querySelector('.tp-reel__total-number');
        var prev = bar.querySelector('[data-tp-reel="prev"]');
        var next = bar.querySelector('[data-tp-reel="next"]');
        var active = 0;
        var frame = 0;

        function frames() {
            return Array.prototype.filter.call(reel.children, function (item) {
                return !item.hidden;
            });
        }

        function pad(number) {
            return (number < 10 ? '0' : '') + number;
        }

        function update() {
            frame = 0;
            var items = frames();
            var room = reel.scrollWidth - reel.clientWidth;
            // scrollLeft runs from 0 to -room in right-to-left languages
            var position = Math.abs(reel.scrollLeft);
            var start = items.length ? items[0].offsetLeft : 0;

            active = 0;
            if (room > 1 && position >= room - 2) {
                active = items.length - 1;
            } else {
                items.forEach(function (item, i) {
                    if (Math.abs(item.offsetLeft - start) <= position + item.offsetWidth / 2) {
                        active = i;
                    }
                });
            }
            Array.prototype.forEach.call(reel.children, function (item) {
                item.classList.toggle('tp-reel__current', item === items[active]);
            });
            current.textContent = pad(items.length ? active + 1 : 0);
            total.textContent = pad(items.length);
            bar.style.setProperty('--tp-progress', items.length ? (active + 1) / items.length : 0);
            prev.disabled = position <= 1;
            next.disabled = position >= room - 1;
            bar.hidden = room <= 1;
        }

        function schedule() {
            if (!frame) {
                frame = window.requestAnimationFrame(update);
            }
        }

        function go(step) {
            var items = frames();
            var item = items[Math.max(0, Math.min(items.length - 1, active + step))];
            if (item) {
                reel.scrollTo({
                    left: item.offsetLeft - items[0].offsetLeft,
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
                });
            }
        }

        prev.addEventListener('click', function () { go(-1); });
        next.addEventListener('click', function () { go(1); });
        reel.addEventListener('scroll', schedule, {passive: true});
        window.addEventListener('resize', schedule);
        window.addEventListener('load', schedule);
        // Items added by "load more"
        new MutationObserver(schedule).observe(reel, {childList: true});
        root.addEventListener('tp:filter', function () {
            reel.scrollTo({left: 0});
            schedule();
        });

        reel.tabIndex = 0;
        reel.setAttribute('role', 'region');
        reel.setAttribute('aria-label', bar.getAttribute('data-label'));
        // Mark the current frame first, so that it does not fade in from the dark
        update();
        reel.classList.add('tp-reel--ready');
    }

    function start() {
        document.querySelectorAll('#portfolio.tp-kino--reel').forEach(init);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})(document);
