/**
 * Scaffold: the building site on a page. It turns when it is dragged, and the week follows the line of the programme.
 * Nothing is drawn while nothing changes, and nothing moves while the site is off the screen.
 */
(() => {
    'use strict';
    const { $, $$, still, clamp, say, seen, dark, turned, sharp } = window.TpScaffold,
        { Site } = window.TpScaffoldModel;

    $$('[data-sf-building]').forEach((box) => {
        const O = JSON.parse(box.dataset.sfBuilding),
            W = O.words || {},
            view = $('.sf-site__view', box),
            main = $('.sf-site__main', box),
            arm = $('.sf-site__arm', box),
            board = $('.sf-gantt__board', box),
            line = $('.sf-gantt input', box),
            play = $('[data-play]', box);
        const site = new Site(main, arm, { ...O.model, night: dark() });
        let queued = 0,
            slow = 0,
            lite = false,
            visible = false,
            running = false,
            to = 0,
            last = 0,
            clock = 0,
            idle = 0;

        // Where the building stands in the picture, and how large it is
        const fit = () => {
            const w = view.clientWidth,
                h = view.clientHeight;
            if (!w || !h) return false;
            const tall = site.o.floors * site.o.h * 0.87 + 15,
                wide = site.o.bays * site.o.bay * 0.8 + 15;
            site.size(w, h, sharp(w, h, lite ? 1e6 : 2.6e6));
            site.fit = { x: 0.52, y: 0.5 + (tall * 0.5) / (tall + 26), s: Math.min(w / (wide + 16), h / (tall + 21)) };
            return true;
        };
        const draw = () => {
            queued = 0;
            const t = performance.now();
            site.draw();
            site.arm(clock);
            if (!lite && (slow = slow * 0.7 + (performance.now() - t) * 0.3) > 11) {
                lite = true;
                fit();
                site.draw();
                site.arm(clock);
            }
        };
        const again = () => {
            if (!queued) queued = requestAnimationFrame(draw);
        };

        // The programme: five bars, a line, and the words that belong to the week
        const bars = () => {
            const p = site.p;
            line.max = p.total;
            for (const [k, a, b] of p.rows) {
                const i = $(`[data-bar="${k}"]`, board);
                i.style.left = (a / p.total) * 100 + '%';
                i.style.width = ((b - a) / p.total) * 100 + '%';
            }
        };
        const out = { week: $('[data-week]', box), what: $('[data-what]', box) };
        let at = -1;
        const week = (v, quiet) => {
            const p = site.p;
            v = clamp(v, 0, p.total);
            site.week = v;
            if (!quiet) line.value = v;
            board.style.setProperty('--w', (v / p.total) * 100 + '%');
            if (out.week) out.week.textContent = say(W.week, Math.max(1, Math.ceil(v)));
            line.setAttribute('aria-valuetext', say(W.week, Math.max(1, Math.ceil(v))));
            if (out.what) {
                const r = [...p.rows].reverse().find((x) => v >= x[1]) || p.rows[0];
                if (r[0] !== at) {
                    at = r[0];
                    out.what.textContent = $(`.sf-gantt__names span:nth-child(${p.rows.indexOf(r) + 1})`, box).textContent;
                }
            }
            again();
        };
        const state = () => {
            const end = site.week >= site.p.total - 0.01;
            box.classList.toggle('is-running', running);
            box.classList.toggle('is-done', !running && end);
            play.setAttribute('aria-label', running ? W.hold : end ? W.again : W.play);
        };
        const run = (until) => {
                to = until;
                running = true;
                last = 0;
                state();
                beat();
            },
            stop = () => {
                running = false;
                state();
            };

        // One clock for the run and for the crane
        let ticking = 0;
        const beat = () => {
            if (!ticking && visible && !document.hidden && (running || (idle > 0 && !lite && !still))) ticking = requestAnimationFrame(tick);
        };
        const tick = (now) => {
            ticking = 0;
            if (!last) last = now;
            const dt = now - last;
            if (dt >= (running ? (lite ? 66 : 32) : 50)) {
                last = now;
                clock += Math.min(dt, 120) / 1000;
                site.slew += (Math.min(dt, 120) / 1000) * (0.1 + 0.07 * Math.sin(clock * 0.2));
                if (running) {
                    const v = site.week + ((Math.min(dt, 120) / 1000) * site.p.total) / 15;
                    if (v >= to) {
                        week(to);
                        stop();
                    } else week(v);
                } else {
                    idle -= dt;
                    site.arm(clock);
                }
            }
            beat();
        };

        line.addEventListener('input', () => {
            stop();
            week(+line.value, true);
            idle = 6000;
        });
        play.addEventListener('click', () => {
            if (running) {
                stop();
                return;
            }
            if (site.week >= site.p.total - 0.01) week(0);
            run(site.p.total);
        });

        // Walk around it
        let from = null;
        const turn = (d) => {
            site.yaw = (((site.yaw + d) % (Math.PI * 2)) + Math.PI * 2) % (Math.PI * 2);
            again();
        };
        main.addEventListener('pointerdown', (e) => {
            from = e.clientX;
            main.setPointerCapture(e.pointerId);
            box.classList.add('is-held');
        });
        main.addEventListener('pointermove', (e) => {
            if (from === null) return;
            turn((e.clientX - from) * -0.0055);
            from = e.clientX;
        });
        ['pointerup', 'pointercancel'].forEach((n) =>
            main.addEventListener(n, () => {
                from = null;
                box.classList.remove('is-held');
                idle = 6000;
                beat();
            }),
        );
        main.addEventListener('keydown', (e) => {
            const d = { ArrowLeft: 0.16, ArrowRight: -0.16 }[e.key];
            if (d) {
                e.preventDefault();
                turn(d);
            }
        });

        const start = () => {
            if (!fit()) return;
            site.slew = 0.4;
            site.week = 0;
            bars();
            week(site.p.total * (O.at ?? 0.5));
            state();
            draw();
            box.classList.add('is-ready');
            seen(
                view,
                () => {
                    visible = true;
                    idle = 25000;
                    beat();
                },
                () => {
                    visible = false;
                    last = 0;
                },
            );
        };
        let wait = 0;
        new ResizeObserver(() => {
            clearTimeout(wait);
            wait = setTimeout(() => {
                if (fit()) draw();
            }, 80);
        }).observe(view);
        turned(() => {
            site.set({ night: dark() });
            again();
        });
        document.addEventListener('visibilitychange', () => {
            last = 0;
            beat();
        });
        start();
        box.sfBuilding = { site, week, run, stop };
    });
})();
