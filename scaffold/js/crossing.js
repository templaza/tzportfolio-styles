/**
 * Scaffold: a bridge on a page. Lorries cross it, and the load follows the pointer.
 * The forces are worked out anew for every step, so what you see is what the bars would feel.
 */
(() => {
    'use strict';
    const { $, $$, still, clamp, say, number, seen, css, turned, sharp } = window.TpScaffold,
        { Bridge } = window.TpScaffoldBridge;
    const CAR = 1; // one lorry of forty tonnes

    $$('[data-sf-crossing]').forEach((box) => {
        const O = JSON.parse(box.dataset.sfCrossing),
            W = O.words,
            view = $('.sf-span__view', box),
            canvas = $('canvas', view);
        const bridge = new Bridge(canvas, { type: O.type, span: O.span, rise: O.rise || 0 });
        let C,
            visible = false,
            lite = false,
            cost = 0,
            ticking = 0,
            last = 0,
            hand = null,
            want = null,
            cars = [],
            next = 600,
            dirty = true,
            press = 0;

        const face = getComputedStyle(box).fontFamily || 'sans-serif',
            colours = () => {
                const v = (n, d) => css(box, n) || d;
                C = {
                    push: v('--push', '#200c08'),
                    pull: v('--pull', '#fff4ec'),
                    road: v('--push', '#200c08'),
                    bank: v('--bank', '#c23118'),
                    water: v('--water', '#cf381f'),
                    lorry: v('--pull', '#fff4ec'),
                    cab: v('--push', '#200c08'),
                    pier: v('--pier', '') || v('--push', '#200c08'),
                };
            };
        const fit = () => {
            const w = view.clientWidth,
                h = view.clientHeight;
            if (!w || !h) return false;
            bridge.size(w, h, sharp(w, h, lite ? 9e5 : 2.4e6));
            // A phone shows the main span and a little of the shores, a desk shows all of it
            const all = bridge.x1 - bridge.x0,
                wide = w < 700 ? Math.min(all, 124) : all + 8,
                up = bridge.up + 9,
                under = Math.max(-bridge.down, 10) + 9,
                s = Math.min(w / wide, h / (up + under));
            bridge.o.hair = w < 700 ? 1.2 : undefined;
            bridge.fit(s, w / 2 - 50 * s, Math.min(h - under * s, up * s + (h - (up + under) * s) * 0.6));
            return true;
        };
        // The weight in the hand of the visitor
        const weight = (x) => {
            const g = bridge.g,
                s = Math.max(5, bridge.s),
                [y] = bridge.top(x),
                X = bridge.px(x),
                q = s * 3.1;
            g.fillStyle = C.push;
            g.beginPath();
            g.moveTo(X - q, y);
            g.lineTo(X - q * 0.72, y - q * 1.25);
            g.lineTo(X + q * 0.72, y - q * 1.25);
            g.lineTo(X + q, y);
            g.fill();
            g.strokeStyle = C.push;
            g.lineWidth = q * 0.26;
            g.beginPath();
            g.arc(X, y - q * 1.55, q * 0.36, 0, 7);
            g.stroke();
            g.fillStyle = C.pull;
            g.font = `700 ${q * 0.82}px ${face}`;
            g.textAlign = 'center';
            g.fillText('80', X, y - q * 0.34);
        };
        const load = () => {
            const l = cars.map((c) => [c.x, CAR]);
            if (hand !== null) l.push([hand, 2 * press]);
            return l;
        };
        const draw = () => {
            const t = performance.now(),
                list = load();
            bridge.step(list);
            bridge.draw(C);
            cars.forEach((c) => bridge.lorry(c.x, C, 1, c.d));
            if (hand !== null) weight(hand);
            words(list);
            dirty = false;
            cost = cost * 0.8 + (performance.now() - t) * 0.2;
            if (!lite && cost > 9) {
                lite = true;
                fit();
                dirty = true;
            }
        };

        // Numbers: the forces come in lorries, the sag in units of the span
        const out = { what: $('[data-what]', box), say: $('[data-say]', box) };
        let said = 0;
        const busiest = () => {
            const f = bridge.f;
            let b = [0, 0, 0];
            f.M.forEach((m, i) => {
                if (m.kind === 'deck') return;
                const v = bridge.live[i];
                if (Math.abs(v) > Math.abs(b[0])) b = [v, i, 0];
            });
            return b;
        };
        const down = () => {
            const f = bridge.f;
            return (
                (Math.max(...f.deck.map((i) => -bridge.u[i * 3 + 1])) / f.soft) *
                { truss: 0.55, arch: 0.4, bow: 0.6, stay: 0.9, hang: 1.1 }[f.type] *
                bridge.o.span *
                0.22
            );
        };
        const words = (list) => {
            const now = performance.now();
            if (!out.what || (now - said < 160 && list.length)) return;
            said = now;
            if (!list.length) return;
            const [v] = busiest();
            if (Math.abs(v) * 40 < 1) {
                if (hand === null) return;
            }
            out.what.textContent = say(v < 0 ? W.push : W.pull, number(Math.abs(v) * 40));
            out.say.textContent = say(W.sag, number(Math.max(0, down())));
        };

        // One clock. It rests while nobody is on the bridge and nobody points at it.
        const beat = () => {
            if (!ticking && visible && !document.hidden) ticking = requestAnimationFrame(tick);
        };
        const tick = (now) => {
            ticking = 0;
            if (!last) last = now;
            const dt = Math.min(now - last, 60);
            if (now - last < (lite ? 30 : 12)) {
                beat();
                return;
            }
            last = now;
            if (O.auto && !still && hand === null) {
                next -= dt;
                if (next <= 0 && cars.length < 3) {
                    const d = cars.length && cars[0].d < 0 ? -1 : cars.length ? 1 : Math.random() < 0.5 ? -1 : 1;
                    cars.push({ d, x: d > 0 ? bridge.x0 - 12 : bridge.x1 + 12 });
                    next = 1100 + Math.random() * 2600;
                }
            }
            const v = (dt / 1000) * 26;
            if (cars.length) {
                cars.forEach((c) => {
                    c.x += c.d * v;
                });
                cars = cars.filter((c) => c.x > bridge.x0 - 14 && c.x < bridge.x1 + 14);
                dirty = true;
            }
            if (want !== null) {
                if (hand === null) hand = want;
                const d = want - hand;
                if (Math.abs(d) > 0.02 || press < 1) {
                    hand += d * Math.min(1, dt / 45);
                    press = Math.min(1, press + dt / 140);
                    dirty = true;
                }
            } else if (hand !== null) {
                press -= dt / 180;
                dirty = true;
                if (press <= 0) {
                    hand = null;
                    press = 0;
                }
            }
            if (dirty) draw();
            if (cars.length || want !== null || hand !== null || (O.auto && !still)) beat();
        };
        const wake = () => {
            dirty = true;
            last = 0;
            beat();
        };

        // The pointer is a load
        const point = (e) => {
            const r = canvas.getBoundingClientRect(),
                x = clamp(bridge.at(e.clientX - r.left), bridge.x0 + 1, bridge.x1 - 1);
            want = x;
            if (!ticking) wake();
            else dirty = true;
        };
        canvas.addEventListener('pointermove', (e) => {
            if (e.pointerType !== 'mouse' && !e.buttons) return;
            point(e);
        });
        canvas.addEventListener('pointerdown', (e) => {
            if (e.pointerType !== 'mouse') canvas.setPointerCapture(e.pointerId);
            point(e);
        });
        canvas.addEventListener('pointerleave', () => {
            want = null;
        });
        ['pointerup', 'pointercancel'].forEach((n) =>
            canvas.addEventListener(n, (e) => {
                if (e.pointerType !== 'mouse') want = null;
            }),
        );
        canvas.addEventListener('keydown', (e) => {
            const d = { ArrowLeft: -3, ArrowRight: 3 }[e.key];
            if (!d) return;
            e.preventDefault();
            want = clamp((want ?? 50) + d, bridge.x0 + 1, bridge.x1 - 1);
            wake();
        });
        canvas.addEventListener('blur', () => {
            want = null;
        });

        colours();
        if (fit()) {
            draw();
            box.classList.add('is-ready');
        }
        seen(
            view,
            () => {
                visible = true;
                wake();
            },
            () => {
                visible = false;
                last = 0;
            },
        );
        let wait = 0;
        new ResizeObserver(() => {
            clearTimeout(wait);
            wait = setTimeout(() => {
                if (fit()) draw();
            }, 60);
        }).observe(view);
        turned(() => {
            colours();
            draw();
        });
        document.addEventListener('visibilitychange', () => {
            last = 0;
            beat();
        });
        box.sfCrossing = bridge;
    });
})();
