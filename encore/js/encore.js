/* The Encore style: one sound at a time for all records of the page, and a disc that turns while a song plays. */
(function () {
    'use strict';
    var audio = null, active = null;
    function paint() {
        document.querySelectorAll('[data-tp-audio]').forEach(function (key) {
            var on = key === active && audio && !audio.paused;
            key.setAttribute('aria-pressed', on ? 'true' : 'false');
            key.closest('.tp-card').classList.toggle('is-playing', !!on);
        });
    }
    document.addEventListener('click', function (event) {
        var key = event.target.closest('[data-tp-audio]');
        if (!key) { return; }
        event.preventDefault();
        if (!audio) {
            audio = new Audio();
            ['play', 'pause', 'ended'].forEach(function (name) { audio.addEventListener(name, paint); });
        }
        if (active === key && !audio.paused) { audio.pause(); return; }
        if (active !== key) { active = key; audio.src = key.dataset.tpAudio; }
        audio.play().catch(paint);
    });
    // Play and pause do not bubble, but they can be caught on the way down
    ['play', 'pause', 'ended'].forEach(function (name) {
        document.addEventListener(name, function (event) {
            if (!event.target.closest || !event.target.matches('audio, video')) { return; }
            if (name === 'play' && audio && event.target !== audio) { audio.pause(); }
            document.querySelectorAll('.tp-item-media--record').forEach(function (sleeve) {
                sleeve.classList.toggle('is-playing', name === 'play');
            });
        }, true);
    });
}());
