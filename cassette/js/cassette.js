/* Keys of the Cassette style: one sound at a time for all cards of the page. */
(function () {
    'use strict';
    var audio = null, active = null;
    function paint() {
        document.querySelectorAll('[data-tp-audio]').forEach(function (key) {
            key.setAttribute('aria-pressed', key === active && audio && !audio.paused ? 'true' : 'false');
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
}());
