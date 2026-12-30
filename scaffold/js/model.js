/**
 * Scaffold: a building site as an axonometric drawing, week by week. Plain canvas, no library, no WebGL.
 * The site is drawn again only when the week or the angle changes. The arm of the crane has a small canvas of its own.
 */
(() => {
    'use strict';
    const TAU = Math.PI * 2,
        clamp = (v, a = 0, b = 1) => Math.max(a, Math.min(b, v)),
        lerp = (a, b, t) => a + (b - a) * t,
        un = (a, b, v) => clamp((v - a) / (b - a)),
        st = (a, b, v) => {
            v = un(a, b, v);
            return v * v * (3 - 2 * v);
        };
    const rnd = (n) => {
        const x = Math.sin(n * 127.1 + 31.7) * 43758.5453;
        return x - Math.floor(x);
    };
    const rgb = {},
        hex = (c) => rgb[c] || (rgb[c] = [1, 3, 5].map((i) => parseInt(c.slice(i, i + 2), 16)));
    const memo = new Map();
    /** Colour c, mixed with m by t, then made lighter (k > 1) or darker (k < 1) */
    const tint = (c, k = 1, m = '#ffffff', t = 0) => {
        const id = c + ((k * 100) | 0) + m + ((t * 50) | 0);
        let r = memo.get(id);
        if (r) return r;
        const a = hex(c),
            b = hex(m);
        r =
            'rgb(' +
            a
                .map((v, i) => {
                    v = lerp(v, b[i], ((t * 50) | 0) / 50);
                    return Math.round(k > 1 ? lerp(v, 255, k - 1) : v * k + [18, 66, 104][i] * (1 - k) * 0.55);
                })
                .join() +
            ')';
        if (memo.size > 4000) memo.clear();
        memo.set(id, r);
        return r;
    };

    const DAY = {
        line: '#17303f',
        soft: '#7f98a6',
        road: '#c3d3dc',
        kerb: '#9db3bf',
        walk: '#e6eef2',
        house: '#f3f8fa',
        earth: '#c79b66',
        pit: '#a87443',
        grass: '#8dbb6a',
        leaf: '#4f9457',
        trunk: '#6b4a34',
        concrete: '#c4c9c8',
        form: '#b8672f',
        prop: '#f5b400',
        rebar: '#8e3f22',
        glass: '#4f7f9c',
        frame: '#22343f',
        net: '#1f62c9',
        crane: '#ffc400',
        steel: '#c8452c',
        wood: '#dba769',
        insul: '#f2d98a',
        hut: ['#2f6fb5', '#f3f8fa', '#e2562f'],
        gravel: '#a9b4b8',
        panel: '#1d3a5c',
        lit: '#4f7f9c',
        shadow: 'rgba(16,48,66,.15)',
        skin: '#e6b48e',
    };
    const NIGHT = {
        ...DAY,
        line: '#050d13',
        soft: '#36505f',
        road: '#14252f',
        kerb: '#2a414e',
        walk: '#1c313d',
        house: '#24394a',
        earth: '#5d4733',
        pit: '#453322',
        grass: '#2c4a35',
        leaf: '#28533c',
        trunk: '#2c211a',
        concrete: '#75828a',
        form: '#7d4a28',
        glass: '#1a2d3b',
        frame: '#0c161d',
        net: '#1c4c9c',
        gravel: '#4b5a63',
        panel: '#122338',
        lit: '#ffc963',
        hut: ['#244f80', '#8499a5', '#a8401f'],
        shadow: 'rgba(0,0,0,.32)',
        wood: '#a47a4b',
    };
    const SKIN = { brick: ['#b84a32', '#8f3524'], render: ['#f4f0e6', '#cfc8b8'], timber: ['#c98a4b', '#8d5b2c'], tile: ['#1f7a63', '#125140'] };

    /** When what happens, in weeks. Out of the number of storeys and what the frame is made of. */
    const programme = (o) => {
        const F = o.floors,
            df = { concrete: 3.1, timber: 1.5, steel: 2 }[o.frame] || 3.1,
            big = Math.sqrt((o.bays * o.deep) / 32),
            dig = [0, 3 + 2 * big],
            raft = [dig[1], dig[1] + 3],
            f0 = raft[1] + 2,
            d = df * lerp(0.75, 1, big),
            top = f0 + F * d;
        const skin = { brick: 3.6, render: 2.8, timber: 2.4, tile: 3.4 }[o.skin] || 3,
            lag = o.frame === 'concrete' ? 4 : 2,
            win = (i) => f0 + (i + 1) * d + lag,
            clad = (i) => win(i) + 2.5,
            closed = clad(F - 1) + skin,
            down = [closed + 1, closed + 3 + F * 0.3],
            total = Math.round(closed + 12 + F * 1.45);
        return {
            F,
            f0,
            d,
            top,
            dig,
            raft,
            win,
            clad,
            skin,
            closed,
            down,
            total,
            crane: [dig[1] + 1, dig[1] + 3, top + 4, top + 6],
            roof: [top, top + 4],
            land: [total - 11, total - 1],
            rows: [
                ['ground', 0, f0],
                ['frame', f0, top],
                ['skin', win(0), closed],
                ['inside', win(1) + 3, total - 2],
                ['garden', total - 11, total],
            ],
        };
    };

    class Site {
        constructor(canvas, over, o) {
            this.c = canvas;
            this.g = canvas.getContext('2d');
            this.oc = over;
            this.og = over ? over.getContext('2d') : null;
            this.week = 0;
            this.yaw = 0.66;
            this.slew = 0;
            this.o = {};
            this.fit = { x: 0.5, y: 0.5, s: 1 };
            this.set(o);
        }
        set(o) {
            this.o = {
                floors: 7,
                bays: 8,
                deep: 4,
                frame: 'concrete',
                skin: 'brick',
                roof: 'garden',
                balcony: true,
                night: false,
                context: true,
                sign: '',
                start: 2,
                bay: 3.6,
                h: 3.1,
                ...this.o,
                ...o,
            };
            this.p = programme(this.o);
            this.W = this.o.bays * this.o.bay;
            this.D = this.o.deep * this.o.bay;
            this.k = this.o.night ? NIGHT : DAY;
            return this;
        }
        size(w, h, dpr) {
            this.w = w;
            this.hh = h;
            this.r = dpr;
            for (const c of [this.c, this.oc])
                if (c) {
                    c.width = Math.round(w * dpr);
                    c.height = Math.round(h * dpr);
                }
        }
        /** scale: metres on the short side; x, y: where the middle of the building stands, 0 to 1 */
        view() {
            const s = this.fit.s,
                a = this.yaw;
            this.s = s;
            this.ca = Math.cos(a);
            this.sa = Math.sin(a);
            this.sp = 0.5;
            this.cp = 0.866;
            this.ox = this.w * this.fit.x;
            this.oy = this.hh * this.fit.y;
        }
        X(x, y) {
            return this.ox + (x * this.ca - y * this.sa) * this.s;
        }
        Y(x, y, z) {
            return this.oy + ((x * this.sa + y * this.ca) * this.sp - z * this.cp) * this.s;
        }
        near(x, y) {
            return x * this.sa + y * this.ca;
        }
        light(nx, ny) {
            return 0.86 - 0.15 * (nx * this.ca - ny * this.sa) + 0.03 * (nx * this.sa + ny * this.ca);
        }

        /* ---------- pens ---------- */
        poly(pts, fill, line, w = 1) {
            const g = this.q;
            g.beginPath();
            for (let i = 0; i < pts.length; i++) {
                const p = pts[i],
                    x = this.X(p[0], p[1]),
                    y = this.Y(p[0], p[1], p[2] || 0);
                i ? g.lineTo(x, y) : g.moveTo(x, y);
            }
            g.closePath();
            if (fill) {
                g.fillStyle = fill;
                g.fill();
            }
            if (line) {
                g.strokeStyle = line;
                g.lineWidth = w;
                g.stroke();
            }
        }
        lines(l, color, w = 1) {
            const g = this.q;
            g.beginPath();
            for (const [a, b] of l) {
                g.moveTo(this.X(a[0], a[1]), this.Y(a[0], a[1], a[2]));
                g.lineTo(this.X(b[0], b[1]), this.Y(b[0], b[1], b[2]));
            }
            g.strokeStyle = color;
            g.lineWidth = w;
            g.stroke();
        }
        box(x0, y0, z0, x1, y1, z1, color, line = this.k.line, o = {}) {
            const t = (c, k) => tint(c, k),
                L = line,
                w = o.w || 0.8,
                sx = this.sa > 0 ? x1 : x0,
                sy = this.ca > 0 ? y1 : y0;
            this.poly(
                [
                    [sx, y0, z0],
                    [sx, y1, z0],
                    [sx, y1, z1],
                    [sx, y0, z1],
                ],
                t(color, this.light(this.sa > 0 ? 1 : -1, 0)),
                L,
                w,
            );
            this.poly(
                [
                    [x0, sy, z0],
                    [x1, sy, z0],
                    [x1, sy, z1],
                    [x0, sy, z1],
                ],
                t(color, this.light(0, this.ca > 0 ? 1 : -1)),
                L,
                w,
            );
            if (!o.open)
                this.poly(
                    [
                        [x0, y0, z1],
                        [x1, y0, z1],
                        [x1, y1, z1],
                        [x0, y1, z1],
                    ],
                    tint(o.top || color, 1.05, '#ffffff', o.warm ? 0 : this.snow * 0.9),
                    L,
                    w,
                );
        }
        dot(x, y, z, r, color, line) {
            const g = this.q;
            g.beginPath();
            g.arc(this.X(x, y), this.Y(x, y, z), r * this.s, 0, TAU);
            g.fillStyle = color;
            g.fill();
            if (line) {
                g.strokeStyle = line;
                g.lineWidth = 0.8;
                g.stroke();
            }
        }
        disc(x, y, z, r, color) {
            const g = this.q;
            g.beginPath();
            g.ellipse(this.X(x, y), this.Y(x, y, z), r * this.s, r * this.s * this.sp, 0, 0, TAU);
            g.fillStyle = color;
            g.fill();
        }
        shade(x0, y0, x1, y1, h) {
            // what a box throws on the ground: always to the right and away
            const l = h * 0.55,
                dx = (this.ca * 1 + this.sa * -0.45) * l,
                dy = (-this.sa * 1 + this.ca * -0.45) * l,
                P = [
                    [x0, y0],
                    [x1, y0],
                    [x1, y1],
                    [x0, y1],
                ],
                Q = [...P, ...P.map(([x, y]) => [x + dx, y + dy])].sort((a, b) => a[0] - b[0] || a[1] - b[1]);
            const cr = (o, a, b) => (a[0] - o[0]) * (b[1] - o[1]) - (a[1] - o[1]) * (b[0] - o[0]),
                half = (l) => {
                    const r = [];
                    for (const p of l) {
                        while (r.length > 1 && cr(r[r.length - 2], r[r.length - 1], p) <= 0) r.pop();
                        r.push(p);
                    }
                    r.pop();
                    return r;
                };
            this.poly([...half(Q), ...half(Q.reverse())], this.k.shadow);
        }

        /* ---------- small things ---------- */
        man(x, y, z, shirt = '#ff7a1a', hat = '#ffd21f') {
            const g = this.q,
                s = this.s,
                X = this.X(x, y),
                Y = this.Y(x, y, z);
            if (s < 4) return;
            g.lineCap = 'round';
            g.strokeStyle = this.o.night ? '#0d1a23' : '#22303a';
            g.lineWidth = s * 0.34;
            g.beginPath();
            g.moveTo(X, Y - s * 0.12);
            g.lineTo(X, Y - s * 0.7);
            g.stroke();
            g.strokeStyle = shirt;
            g.lineWidth = s * 0.5;
            g.beginPath();
            g.moveTo(X, Y - s * 0.82);
            g.lineTo(X, Y - s * 1.12);
            g.stroke();
            g.fillStyle = this.k.skin;
            g.beginPath();
            g.arc(X, Y - s * 1.5, s * 0.2, 0, TAU);
            g.fill();
            if (hat) {
                g.fillStyle = hat;
                g.beginPath();
                g.arc(X, Y - s * 1.55, s * 0.23, Math.PI, 0);
                g.fill();
            }
            g.lineCap = 'butt';
        }
        tree(x, y, r = 2.2, grow = 1) {
            const m = this.month,
                bare = clamp(m > 9.6 || m < 2.4 ? 1 : m > 8.6 ? m - 8.6 : m < 3.6 ? (3.6 - m) / 1.2 : 0),
                aut = st(7.6, 9.2, m) * (m < 11.5 ? 1 : 0),
                h = r * 2.1 * grow;
            r *= grow;
            if (r < 0.3) return;
            this.lines(
                [
                    [
                        [x, y, 0],
                        [x, y, h * 0.8],
                    ],
                ],
                this.k.trunk,
                Math.max(1, this.s * 0.16),
            );
            if (bare > 0.3) {
                const g = this.q,
                    X = this.X(x, y),
                    s = this.s;
                g.strokeStyle = this.k.trunk;
                g.lineWidth = Math.max(0.7, s * 0.06);
                g.beginPath();
                for (let i = 0; i < 9; i++) {
                    const y0 = this.Y(x, y, h * (0.45 + i * 0.05)),
                        a = -Math.PI / 2 + (i % 2 ? 1 : -1) * (0.35 + ((0.09 * i) % 0.5)),
                        l = r * s * (1.05 - i * 0.04);
                    g.moveTo(X, y0);
                    g.lineTo(X + Math.cos(a) * l, y0 + Math.sin(a) * l);
                }
                g.stroke();
            }
            const c = tint(this.k.leaf, 1, '#d98a2b', aut * 0.8),
                k = 1 - bare;
            if (k > 0.08) {
                const z = h * 0.95;
                this.dot(x, y, z, r * (0.55 + 0.45 * k), tint(c.length ? this.k.leaf : c, 0.86, '#e0862a', aut * 0.8), this.k.line);
                const g = this.q,
                    X = this.X(x, y),
                    Y = this.Y(x, y, z),
                    R = r * this.s * (0.55 + 0.45 * k);
                g.fillStyle = tint(this.k.leaf, 1.12, '#f3ab3c', aut * 0.8);
                g.beginPath();
                g.arc(X - R * 0.2, Y - R * 0.24, R * 0.68, 0, TAU);
                g.fill();
            }
        }
        car(x, y, color, along = true) {
            const a = along ? [4.2, 1.8] : [1.8, 4.2],
                [l, w] = a;
            this.wheels(x, y, l, w, along, 0.34);
            this.box(x - l / 2, y - w / 2, 0.35, x + l / 2, y + w / 2, 0.95, color);
            const i = along ? [0.9, 0.18] : [0.18, 0.9];
            this.box(x - l / 2 + i[0], y - w / 2 + i[1], 0.95, x + l / 2 - i[0], y + w / 2 - i[1], 1.5, this.k.glass, this.k.line, { top: color });
        }
        wheels(x, y, l, w, along, r, n = 2) {
            const f = along ? (this.ca > 0 ? w / 2 : -w / 2) : this.sa > 0 ? l / 2 : -l / 2;
            for (let i = 0; i < n; i++) {
                const t = lerp(-0.33, 0.33, i / (n - 1));
                along ? this.dot(x + t * l, y + f, r, r, '#1c262c') : this.dot(x + f, y + t * w, r, r, '#1c262c');
            }
        }
        lorry(x, y, kind, turn = 0) {
            // along x, the cab in front at +x
            const b = this.sa > 0,
                cab = () => {
                    this.box(x + 2.3, y - 1.2, 0.6, x + 4.1, y + 1.2, 3, '#e9eef0');
                    const g = 1;
                    this.poly(
                        [
                            [x + 4.12, y - 1, 1.9],
                            [x + 4.12, y + 1, 1.9],
                            [x + 4.12, y + 1, 2.8],
                            [x + 4.12, y - 1, 2.8],
                        ],
                        this.sa > 0 ? this.k.glass : null,
                    );
                },
                body = () => {
                    this.box(x - 4, y - 1.2, 0.8, x + 2.2, y + 1.2, 1.15, '#4a5961');
                    if (kind === 'mixer') {
                        const g = this.q,
                            s = this.s,
                            X0 = this.X(x - 3.2, y),
                            Y0 = this.Y(x - 3.2, y, 2.7),
                            X1 = this.X(x + 1.6, y),
                            Y1 = this.Y(x + 1.6, y, 2.1),
                            an = Math.atan2(Y1 - Y0, X1 - X0),
                            L = Math.hypot(X1 - X0, Y1 - Y0);
                        g.save();
                        g.translate(X0, Y0);
                        g.rotate(an);
                        g.beginPath();
                        g.moveTo(0, -s * 0.55);
                        g.lineTo(L * 0.55, -s * 1.25);
                        g.lineTo(L, -s * 0.8);
                        g.lineTo(L, s * 0.8);
                        g.lineTo(L * 0.55, s * 1.25);
                        g.lineTo(0, s * 0.55);
                        g.closePath();
                        g.fillStyle = tint(this.k.crane, 0.97);
                        g.fill();
                        g.strokeStyle = this.k.line;
                        g.lineWidth = 0.9;
                        g.stroke();
                        g.clip();
                        g.lineWidth = s * 0.28;
                        g.strokeStyle = this.k.net;
                        for (let i = -1; i < 5; i++) {
                            const t = ((i + (turn % 1)) * L) / 4;
                            g.beginPath();
                            g.moveTo(t, -s * 1.4);
                            g.quadraticCurveTo(t + L * 0.16, 0, t, s * 1.4);
                            g.stroke();
                        }
                        g.restore();
                    } else {
                        this.box(x - 4, y - 1.2, 1.15, x + 2, y + 1.2, 2.5, this.k.crane, this.k.line, { top: this.k.earth, warm: 1 });
                    }
                };
            this.wheels(x, y, 8, 2.4, true, 0.5, 4);
            b ? (body(), cab()) : (cab(), body());
        }
        digger(x, y, z, swing, reach) {
            const k = this.k;
            this.box(x - 1.8, y - 1.3, z, x + 1.8, y + 1.3, z + 0.8, '#38454c');
            this.box(x - 1.4, y - 1.1, z + 0.8, x + 1.2, y + 1.1, z + 2, k.crane);
            this.box(x - 0.2, y - 1, z + 2, x + 1.1, y + 0.3, z + 3, k.glass, k.line, { top: k.crane });
            const c = Math.cos(swing),
                s = Math.sin(swing),
                e = [x + c * 3.4, y + s * 3.4, z + 4.6],
                t = [x + c * (5 + reach), y + s * (5 + reach), z + 1.6 - reach];
            this.lines(
                [
                    [[x + c, y + s, z + 1.6], e],
                    [e, t],
                ],
                k.line,
                this.s * 0.62,
            );
            this.lines(
                [
                    [[x + c, y + s, z + 1.6], e],
                    [e, t],
                ],
                k.crane,
                this.s * 0.44,
            );
            this.dot(t[0], t[1], t[2], 0.55, '#38454c', k.line);
        }
        hut(x, y, i, z = 0) {
            const w = 6,
                d = 2.5,
                h = 2.7;
            this.box(x - w / 2, y - d / 2, z, x + w / 2, y + d / 2, z + h, this.k.hut[i % 3]);
            const f = this.ca > 0 ? y + d / 2 + 0.02 : y - d / 2 - 0.02;
            for (const u of [-1.9, 0.1, 1.9])
                this.poly(
                    [
                        [x + u - 0.6, f, z + 1.1],
                        [x + u + 0.6, f, z + 1.1],
                        [x + u + 0.6, f, z + 2.1],
                        [x + u - 0.6, f, z + 2.1],
                    ],
                    this.k.lit,
                    this.k.line,
                    0.7,
                );
        }

        /* ---------- the town around it: white, and cut low where it would stand in the way ---------- */
        town() {
            const k = this.k,
                l = [],
                W = this.W / 2,
                D = this.D / 2,
                A = [
                    // x, y, w, d, h
                    [-W - 40, -D - 32, 17, 13, 12],
                    [-W - 19, -D - 32, 15, 13, 16],
                    [-3, -D - 32, 20, 13, 13],
                    [W + 9, -D - 32, 14, 13, 17],
                    [W + 30, -D - 32, 18, 13, 11],
                    [W + 31, -D - 8, 12, 16, 14],
                    [W + 31, D + 12, 12, 17, 10],
                    [-W - 41, -D - 9, 13, 14, 9],
                    [-W - 41, D + 11, 13, 16, 13],
                    [-W - 20, D + 33, 16, 12, 9],
                    [1, D + 33, 22, 12, 12],
                    [W + 22, D + 33, 15, 12, 10],
                ];
            for (const [x, y, w, d, h] of A) {
                const n = this.near(x, y) / 40,
                    cut = st(-0.05, 0.45, n),
                    H = lerp(h, 0.9, cut);
                l.push({
                    x0: x - w / 2,
                    x1: x + w / 2,
                    y0: y - d / 2,
                    y1: y + d / 2,
                    draw: () => {
                        this.box(x - w / 2, y - d / 2, 0, x + w / 2, y + d / 2, H, k.house, k.soft);
                        if (H > 5) {
                            const f = Math.floor(H / 3),
                                sy = this.ca > 0 ? y + d / 2 : y - d / 2,
                                sx = this.sa > 0 ? x + w / 2 : x - w / 2,
                                a = [],
                                b = [];
                            for (let i = 0; i < f; i++) {
                                for (let u = -w / 2 + 1.3; u < w / 2 - 1; u += 2.7) a.push([u, i * 3 + 0.9]);
                                for (let u = -d / 2 + 1.3; u < d / 2 - 1; u += 2.7) b.push([u, i * 3 + 0.9]);
                            }
                            const lit = (i) => (k.lit !== k.glass && rnd(i + x) > 0.62 ? k.lit : tint(k.house, 0.84));
                            a.forEach(([u, z], i) =>
                                this.poly(
                                    [
                                        [x + u, sy, z],
                                        [x + u + 1.2, sy, z],
                                        [x + u + 1.2, sy, z + 1.5],
                                        [x + u, sy, z + 1.5],
                                    ],
                                    lit(i),
                                ),
                            );
                            b.forEach(([u, z], i) =>
                                this.poly(
                                    [
                                        [sx, y + u, z],
                                        [sx, y + u + 1.2, z],
                                        [sx, y + u + 1.2, z + 1.5],
                                        [sx, y + u, z + 1.5],
                                    ],
                                    lit(i + 40),
                                ),
                            );
                        }
                    },
                    sh: [x - w / 2, y - d / 2, x + w / 2, y + d / 2, H],
                });
            }
            return l;
        }

        /* ---------- the building ---------- */
        sides() {
            const W = this.W / 2,
                D = this.D / 2;
            return [
                { n: [1, 0], len: this.D, at: (u, z, o = 0) => [W + o, -u, z] },
                { n: [-1, 0], len: this.D, at: (u, z, o = 0) => [-W - o, u, z] },
                { n: [0, 1], len: this.W, at: (u, z, o = 0) => [u, D + o, z] },
                { n: [0, -1], len: this.W, at: (u, z, o = 0) => [-u, -D - o, z] },
            ].map((s, i) => ({
                ...s,
                i,
                front: s.n[0] * this.sa + s.n[1] * this.ca > 0,
                k: this.light(...s.n),
                bays: Math.round(s.len / this.o.bay),
            }));
        }
        pane(s, u0, z0, u1, z1, o, fill, line, w) {
            this.poly([s.at(u0, z0, o), s.at(u1, z0, o), s.at(u1, z1, o), s.at(u0, z1, o)], fill, line, w);
        }
        skin(s, i, wq, cq) {
            // one storey of one side
            const k = this.k,
                o = this.o,
                b = o.bay,
                h = o.h,
                z = i * h,
                [c1, c2] = SKIN[o.skin] || SKIN.brick,
                night = o.night,
                dim = night ? 0.5 : 1,
                ground = i === 0;
            for (let j = 0; j < s.bays; j++) {
                const u = -s.len / 2 + j * b,
                    w = un((j / s.bays) * 0.7, (j / s.bays) * 0.7 + 0.3, wq),
                    c = un((j / s.bays) * 0.7, (j / s.bays) * 0.7 + 0.3, cq);
                if (w <= 0) continue;
                const long = s.len > this.D + 1 || this.W === this.D,
                    bal = o.balcony && long && !ground && (j + i * 2) % 4 < 2,
                    tall = ground || bal,
                    w0 = u + b * (tall ? 0.12 : 0.24),
                    w1 = u + b * (tall ? 0.88 : 0.76),
                    z0 = z + (tall ? 0.15 : 1),
                    z1 = z + h - 0.45;
                this.pane(s, u, z, u + b, z + h, 0, tint(k.insul, s.k * dim), tint(k.insul, s.k * dim * 0.8), 0.6);
                if (c > 0) {
                    const t = z + h * c;
                    this.pane(s, u, z, u + b, t, 0.12, tint(ground ? c2 : c1, s.k * dim), c < 1 ? tint(c2, s.k * dim) : null, 0.8);
                    if (this.s > 8) {
                        const g = this.q,
                            l = [];
                        if (o.skin === 'timber') for (let v = 0.3; v < b; v += 0.3) l.push([s.at(u + v, z, 0.12), s.at(u + v, t, 0.12)]);
                        else if (o.skin !== 'render')
                            for (let v = z + (o.skin === 'tile' ? 0.6 : 0.31); v < t; v += o.skin === 'tile' ? 0.6 : 0.31)
                                l.push([s.at(u, v, 0.12), s.at(u + b, v, 0.12)]);
                        if (l.length) {
                            g.globalAlpha = 0.34;
                            this.lines(l, tint(c2, s.k * dim * 0.9), 0.6);
                            g.globalAlpha = 1;
                        }
                    }
                }
                const on = night && rnd(i * 17 + j * 5 + s.i * 71) < (this.week > this.p.total - 6 ? 0.62 : 0.12),
                    gl = on ? k.lit : k.glass;
                this.pane(s, w0 - 0.1, z0 - 0.1, w1 + 0.1, z1 + 0.1, 0.05, tint('#f6f8f8', s.k * dim));
                this.pane(s, w0, z0, w1, z1, 0.06, tint(gl, on ? 1 : s.k), k.frame, 1);
                const mid = (w0 + w1) / 2;
                this.lines([[s.at(mid, z0, 0.06), s.at(mid, z1, 0.06)]], k.frame, 1);
                if (!on && this.s > 8)
                    this.poly(
                        [
                            s.at(w0 + 0.15, z0 + 0.1, 0.06),
                            s.at(w0 + 0.6, z0 + 0.1, 0.06),
                            s.at(mid - 0.05, z1 - 0.1, 0.06),
                            s.at(mid - 0.5, z1 - 0.1, 0.06),
                        ],
                        night ? 'rgba(160,200,225,.12)' : 'rgba(255,255,255,.3)',
                    );
                if (bal && c > 0.9) {
                    const a = u + 0.15,
                        e = u + b - 0.15,
                        P = 1.35;
                    const q = (z2, z3, col) => {
                        this.poly(
                            [s.at(a, z3, 0.1), s.at(e, z3, 0.1), s.at(e, z3, P), s.at(a, z3, P)],
                            tint(col, 1.02 * dim, '#ffffff', this.snow * 0.8),
                            k.line,
                            0.8,
                        );
                        this.pane(s, a, z2, e, z3, P, tint(col, s.k * dim), k.line, 0.8);
                        const r = [s.at(a, z2, 0.1), s.at(a, z2, P), s.at(a, z3, P), s.at(a, z3, 0.1)],
                            l = [s.at(e, z2, 0.1), s.at(e, z2, P), s.at(e, z3, P), s.at(e, z3, 0.1)],
                            t = -s.n[1],
                            v = s.n[0],
                            sideNear = this.near(...s.at(e, 0, 0).slice(0, 2)) > this.near(...s.at(a, 0, 0).slice(0, 2));
                        this.poly(sideNear ? l : r, tint(col, dim * 0.74), k.line, 0.8);
                    };
                    q(z - 0.16, z, '#dfe4e3');
                    this.rail(s, a, e, z, P);
                    if ((i * 7 + j * 3 + s.i) % 5 === 0) {
                        const p = s.at((a + e) / 2, z, 0.8);
                        this.dot(p[0], p[1], z + 0.7, 0.38, tint(k.leaf, 1.05), k.line);
                    }
                    if ((i * 5 + j) % 7 === 3 && this.week > this.p.total - 4) {
                        const p = s.at(a + 0.8, z, 0.75);
                        this.man(p[0], p[1], z, ['#e2562f', '#1f62c9', '#ffffff', '#f5b400'][(i + j) % 4], '');
                    }
                }
            }
        }
        rail(s, a, e, z, P) {
            const l = [],
                h = 1;
            for (let u = a; u <= e + 0.01; u += 0.42) l.push([s.at(u, z, P), s.at(u, z + h, P)]);
            l.push([s.at(a, z + h, P), s.at(e, z + h, P)], [s.at(a, z + h, 0.1), s.at(a, z + h, P)], [s.at(e, z + h, 0.1), s.at(e, z + h, P)]);
            this.lines(l, this.k.frame, Math.max(0.8, this.s * 0.07));
        }
        storey(i, S) {
            const k = this.k,
                o = this.o,
                W = this.W / 2,
                D = this.D / 2,
                h = o.h,
                b = o.bay,
                z = i * h,
                p = this.p,
                w = this.week,
                q = un(p.f0 + i * p.d, p.f0 + (i + 1) * p.d, w);
            if (q <= 0) return;
            const mat = { concrete: k.concrete, timber: k.wood, steel: k.steel }[o.frame],
                wq = un(p.win(i), p.win(i) + 2.5, w),
                cq = un(p.clad(i), p.clad(i) + p.skin, w),
                last = i === p.F - 1,
                shut = wq >= 1;
            if (shut && last === false && q >= 1) {
                for (const s of S) if (s.front) this.skin(s, i, wq, cq);
                return;
            }
            // floor to stand on, then what stands on it, from the back to the front
            this.poly(
                [
                    [-W, -D, z],
                    [W, -D, z],
                    [W, D, z],
                    [-W, D, z],
                ],
                tint(o.frame === 'timber' ? k.wood : k.concrete, o.night ? 0.8 : 0.98, '#ffffff', last || q < 1 ? this.snow * 0.5 : 0),
                k.line,
                0.8,
            );
            for (const s of S)
                if (!s.front && wq > 0)
                    for (let j = 0; j < s.bays * wq; j++) {
                        const u = -s.len / 2 + j * b;
                        this.pane(s, u, z, u + b, z + h, 0, tint(k.insul, 0.72 * (o.night ? 0.5 : 1)), k.line, 0.5);
                        this.pane(s, u + b * 0.24, z + 1, u + b * 0.76, z + h - 0.45, 0, tint(k.glass, 1.2));
                    }
            const up = st(0, 0.4, q),
                H = (h - 0.3) * up,
                t = o.frame === 'steel' ? 0.16 : 0.24,
                things = [],
                C = [-b * 1, -b * 0.9, b * 1, b * 0.9];
            for (let x = 0; x <= o.bays; x++)
                for (let y = 0; y <= o.deep; y++) {
                    if (y > 0 && y < o.deep && y !== o.deep / 2) continue;
                    const X = clamp(-W + x * b, -W + t, W - t),
                        Y = clamp(-D + y * b, -D + t, D - t);
                    if (X > C[0] - 0.2 && X < C[2] + 0.2 && Y > C[1] - 0.2 && Y < C[3] + 0.2) continue;
                    things.push([
                        this.near(X, Y),
                        () => {
                            if (up < 1 && o.frame === 'concrete')
                                this.lines(
                                    [-0.12, 0.12].map((v) => [
                                        [X + v, Y, z],
                                        [X + v, Y, z + h * st(0, 0.25, q)],
                                    ]),
                                    k.rebar,
                                    0.9,
                                );
                            if (H > 0.1) this.box(X - t, Y - t, z, X + t, Y + t, z + H, mat, k.line, { w: 0.6, open: up >= 1 });
                        },
                    ]);
                }
            const props = o.frame === 'concrete' && q > 0.3 && w < p.f0 + (i + 2.2) * p.d;
            if (props)
                for (let x = 0.5; x < o.bays; x++)
                    for (let y = 0.5; y < o.deep; y++) {
                        const X = -W + x * b,
                            Y = -D + y * b;
                        if (X > C[0] && X < C[2] && Y > C[1] && Y < C[3]) continue;
                        things.push([
                            this.near(X, Y),
                            () =>
                                this.lines(
                                    [
                                        [
                                            [X, Y, z],
                                            [X, Y, z + h - 0.3],
                                        ],
                                    ],
                                    k.prop,
                                    Math.max(1.1, this.s * 0.13),
                                ),
                        ]);
                    }
            const ch = Math.min(1, st(0, 0.3, q)) * h;
            things.push([
                this.near(0, 0),
                () => this.box(C[0], C[1], z, C[2], C[3], z + ch, o.frame === 'timber' ? k.wood : k.concrete, k.line, { open: up >= 1 && !last }),
            ]);
            things.sort((a, c) => a[0] - c[0]).forEach((t) => t[1]());
            // deck of plywood, then concrete
            const n = o.bays,
                dk = un(0.35, 0.7, q),
                cc = un(0.72, 1, q),
                zt = z + h;
            if (o.frame === 'steel' && q > 0.3) {
                const l = [];
                for (let x = 0; x <= n; x++)
                    l.push([
                        [-W + x * b, -D, zt - 0.3],
                        [-W + x * b, D, zt - 0.3],
                    ]);
                for (let y = 0; y <= o.deep; y++)
                    l.push([
                        [-W, -D + y * b, zt - 0.3],
                        [W, -D + y * b, zt - 0.3],
                    ]);
                this.lines(l, k.line, this.s * 0.3);
                this.lines(l, k.steel, this.s * 0.2);
            }
            if (cc < 1)
                for (let x = 0; x < n * dk; x++)
                    for (let y = 0; y < o.deep; y++)
                        if (x < Math.floor(n * dk) || y < ((n * dk) % 1) * o.deep) {
                            const X = -W + x * b,
                                Y = -D + y * b;
                            if (o.frame === 'concrete') {
                                this.box(X, Y, zt - 0.32, X + b, Y + b, zt - 0.2, k.form, k.line, { w: 0.5 });
                                this.lines(
                                    [
                                        [
                                            [X + b * 0.33, Y, zt - 0.2],
                                            [X + b * 0.33, Y + b, zt - 0.2],
                                        ],
                                        [
                                            [X + b * 0.66, Y, zt - 0.2],
                                            [X + b * 0.66, Y + b, zt - 0.2],
                                        ],
                                        [
                                            [X, Y + b * 0.5, zt - 0.2],
                                            [X + b, Y + b * 0.5, zt - 0.2],
                                        ],
                                    ],
                                    tint(k.rebar, 0.9),
                                    0.6,
                                );
                            } else this.box(X, Y, zt - 0.28, X + b, Y + b, zt, o.frame === 'timber' ? k.wood : '#aab6ba', k.line, { w: 0.6 });
                        }
            if (cc > 0) {
                const xe = lerp(-W, W, cc);
                this.box(-W, -D, zt - 0.3, xe, D, zt, o.frame === 'timber' ? k.wood : k.concrete, k.line);
                if (o.frame === 'concrete') {
                    const l = [];
                    for (let x = 1; x < n; x++)
                        if (-W + x * b < xe)
                            l.push([
                                [-W + x * b, -D, zt],
                                [-W + x * b, D, zt],
                            ]);
                    this.lines(l, tint(k.concrete, 0.9, '#ffffff', this.snow * 0.8), 0.7);
                }
            }
            if (wq > 0) for (const s of S) if (s.front) this.skin(s, i, wq, cq);
            if (q > 0.3 && q < 1 && o.frame === 'concrete')
                [
                    [-0.3, 0.2],
                    [0.22, -0.25],
                    [0.38, 0.3],
                    [-0.05, 0.36],
                    [-0.4, -0.3],
                ].forEach(([a, c], j) => this.man(a * this.W, c * this.D, zt, j % 2 ? '#ff7a1a' : '#e8f04a', j === 1 ? '#ffffff' : '#ffd21f'));
            else if (q > 0.2 && q < 1)
                [
                    [-0.3, 0.2],
                    [0.25, -0.2],
                ].forEach(([a, c]) => this.man(a * this.W, c * this.D, q > 0.5 ? zt : z));
        }
        scaffold(i, s, S) {
            const p = this.p,
                h = this.o.h,
                up = un(p.f0 + i * p.d + 0.5 * p.d, p.f0 + (i + 1.2) * p.d, this.week),
                gone = un(
                    p.down[0] + ((p.F - 1 - i) / p.F) * (p.down[1] - p.down[0]),
                    p.down[0] + ((p.F - i) / p.F) * (p.down[1] - p.down[0]),
                    this.week,
                ),
                v = up * (1 - gone);
            if (v <= 0) return;
            const k = this.k,
                z = i * h,
                z1 = z + (h + (i === p.F - 1 ? 1.1 : 0)) * v,
                L = s.len / 2 + 0.9,
                a = 1,
                b = 1.9,
                l = [],
                n = Math.round(s.len / 2.4),
                st1 = (2 * L) / n;
            this.poly(
                [s.at(-L, z + 0.1, a), s.at(L, z + 0.1, a), s.at(L, z + 0.1, b), s.at(-L, z + 0.1, b)],
                tint(k.wood, 1, '#ffffff', this.snow * 0.6),
                k.line,
                0.6,
            );
            for (let j = 0; j <= n; j++) {
                const u = -L + j * st1;
                l.push([s.at(u, z, b), s.at(u, z1, b)], [s.at(u, z, a), s.at(u, z1, a)]);
            }
            for (const f of [0.36, 0.7]) if (v > f) l.push([s.at(-L, z + h * f, b), s.at(L, z + h * f, b)]);
            if ((i + s.i) % 2) l.push([s.at(-L, z, b), s.at(-L + st1, z1, b)], [s.at(L, z, b), s.at(L - st1, z1, b)]);
            this.lines(l, tint('#5d717c', this.o.night ? 0.7 : 1), Math.max(0.8, this.s * 0.075));
            if (v > 0.5 && i > 0) {
                const g = this.q;
                g.globalAlpha = this.o.night ? 0.62 : 0.58;
                for (let j = 0; j < n; j++) {
                    if (rnd(i * 3 + j * 7 + s.i) < 0.1) continue;
                    const u = -L + j * st1;
                    this.pane(s, u, z, u + st1, z1, b, tint(k.net, s.k * 1.12));
                }
                g.globalAlpha = 1;
            }
        }
        sign(s) {
            const t = this.o.sign,
                p = this.p;
            if (!t || p.F < 3) return;
            const vis = un(p.f0 + 2.6 * p.d, p.f0 + 3.4 * p.d, this.week) * (1 - un(p.down[0] + 1, p.down[0] + 2.2, this.week));
            if (vis <= 0.02) return;
            const g = this.q,
                h = this.o.h,
                u = s.len,
                a = s.at(-u / 2, h * 2.62, 1.95),
                b = s.at(u / 2, h * 2.62, 1.95),
                c = s.at(-u / 2, h * 2.62 - 1, 1.95),
                X = this.X(a[0], a[1]),
                Y = this.Y(...a),
                dx = (this.X(b[0], b[1]) - X) / u,
                dy = (this.Y(...b) - Y) / u,
                ex = 0,
                ey = this.Y(...c) - Y;
            g.save();
            g.globalAlpha = vis;
            g.transform(dx, dy, ex, ey, X, Y);
            g.fillStyle = '#ffffff';
            g.font = `800 ${h * 1.9}px "Big Shoulders", "Arial Narrow", sans-serif`;
            g.textBaseline = 'alphabetic';
            const w = g.measureText(t).width,
                m = Math.min(1, (u * 0.92) / w);
            g.translate(u * 0.04, h * 0.55);
            g.scale(m, m);
            g.fillText(t, 0, 0);
            g.restore();
        }
        top(S) {
            const p = this.p,
                o = this.o,
                k = this.k,
                w = this.week,
                q = un(...p.roof, w);
            if (q <= 0) return;
            const W = this.W / 2,
                D = this.D / 2,
                z = p.F * o.h,
                [c1, c2] = SKIN[o.skin] || SKIN.brick,
                dim = o.night ? 0.5 : 1,
                pa = 0.75 * st(0, 0.35, q);
            if (o.roof === 'gable') {
                const H = this.D * 0.42 * st(0, 0.8, q),
                    r = [
                        [-W - 0.4, 0, z + H],
                        [W + 0.4, 0, z + H],
                    ],
                    e = 0.45,
                    sN = this.ca > 0 ? 1 : -1,
                    slope = (y, f) => {
                        this.poly(
                            [[-W - 0.4, y * (D + e), z - 0.15], [W + 0.4, y * (D + e), z - 0.15], r[1], r[0]],
                            tint(c2, f * dim * 1.05, '#ffffff', this.snow * 0.85),
                            k.line,
                        );
                        const l = [];
                        for (let x = -W; x <= W; x += 1.2)
                            l.push([
                                [x, y * (D + e), z - 0.15],
                                [x, 0, z + H],
                            ]);
                        this.q.globalAlpha = 0.3;
                        this.lines(l, k.line, 0.7);
                        this.q.globalAlpha = 1;
                    },
                    gx = this.sa > 0 ? W : -W;
                slope(-sN, 0.9);
                this.poly(
                    [
                        [gx, -D, z],
                        [gx, D, z],
                        [gx, 0, z + H],
                    ],
                    tint(c1, this.light(this.sa > 0 ? 1 : -1, 0) * dim),
                    k.line,
                );
                slope(sN, this.light(0, sN) * 1.05);
                if (q > 0.8)
                    for (let j = 1; j < o.bays - 1; j += 2) {
                        const x = -W + (j + 0.5) * o.bay,
                            at = (u, t) => [x + u, sN * (D + e) * (1 - t), z - 0.15 + (H + 0.15) * t + 0.05];
                        this.poly([at(-0.8, 0.35), at(0.8, 0.35), at(0.8, 0.68), at(-0.8, 0.68)], o.night ? k.lit : k.glass, k.line, 1.2);
                    }
                return;
            }
            this.poly(
                [
                    [-W, -D, z],
                    [W, -D, z],
                    [W, D, z],
                    [-W, D, z],
                ],
                tint(k.gravel, 1, '#ffffff', this.snow * 0.9),
                k.line,
                0.8,
            );
            for (const s of S) if (!s.front) this.pane(s, -s.len / 2, z, s.len / 2, z + pa, 0, tint(c1, 0.7 * dim), k.line, 0.7);
            const g1 = un(0.35, 0.7, q),
                g2 = un(0.6, 1, q),
                items = [];
            if (o.roof === 'garden' && g1 > 0) {
                const x1 = W - 1,
                    x0 = o.bay * 1.4;
                this.poly(
                    [
                        [x0, -D + 1, z + 0.02],
                        [lerp(x0, x1, g1), -D + 1, z + 0.02],
                        [lerp(x0, x1, g1), D - 1, z + 0.02],
                        [x0, D - 1, z + 0.02],
                    ],
                    tint(k.grass, 1, '#ffffff', this.snow * 0.85),
                    k.line,
                    0.7,
                );
                if (g2 > 0.5)
                    for (let j = 0; j < 9; j++) {
                        const x = lerp(x0 + 0.8, x1 - 0.8, rnd(j + 3)),
                            y = lerp(-D + 1.8, D - 1.8, rnd(j + 40));
                        items.push([
                            this.near(x, y),
                            () =>
                                this.dot(
                                    x,
                                    y,
                                    z + 0.5,
                                    0.32 + rnd(j) * 0.5,
                                    tint(k.leaf, 0.95 + rnd(j + 9) * 0.25, '#d98a2b', st(7.6, 9.2, this.month) * 0.7),
                                    k.line,
                                ),
                        ]);
                    }
            }
            items.push([this.near(0, 0), () => this.box(-o.bay, -o.bay * 0.9, z, o.bay, o.bay * 0.9, z + 2.3 * st(0, 0.4, q), k.concrete)]);
            if (o.roof !== 'plain' && g2 > 0) {
                const cols = Math.floor((W - o.bay * 1.6) / 2.1),
                    all = cols * 4;
                for (let j = 0; j < all * g2; j++) {
                    const x = -W + 1.4 + (j % cols) * 2.1,
                        y = -D + 1.6 + Math.floor(j / cols) * ((this.D - 3) / 4);
                    items.push([
                        this.near(x, y),
                        () => {
                            this.poly(
                                [
                                    [x, y + 1.7, z + 0.15],
                                    [x + 1.8, y + 1.7, z + 0.15],
                                    [x + 1.8, y, z + 0.95],
                                    [x, y, z + 0.95],
                                ],
                                tint(k.panel, 1.1, '#ffffff', this.snow * 0.5),
                                k.line,
                                0.8,
                            );
                            if (this.ca < 0)
                                this.lines(
                                    [
                                        [
                                            [x, y, z],
                                            [x, y, z + 0.95],
                                        ],
                                        [
                                            [x + 1.8, y, z],
                                            [x + 1.8, y, z + 0.95],
                                        ],
                                    ],
                                    k.line,
                                    1,
                                );
                        },
                    ]);
                }
            }
            if (o.roof === 'plain' && g2 > 0)
                items.push([this.near(W * 0.55, 0), () => this.box(W * 0.4, -1.5, z, W * 0.4 + 3, 1.5, z + 1.6, '#d5dde0')]);
            items.sort((a, b) => a[0] - b[0]).forEach((i) => i[1]());
            for (const s of S) if (s.front) this.pane(s, -s.len / 2, z, s.len / 2, z + pa, 0.12, tint(c1, s.k * dim), k.line, 0.8);
        }
        pit() {
            const p = this.p,
                k = this.k,
                w = this.week,
                d = 3.6 * un(p.dig[0] + 0.6, p.dig[1], w);
            if (d <= 0.05 || w > p.f0 + 0.6) return;
            const W = this.W / 2 + 1.6,
                D = this.D / 2 + 1.6,
                m = d * 0.45,
                B = [
                    [-W + m, -D + m, -d],
                    [W - m, -D + m, -d],
                    [W - m, D - m, -d],
                    [-W + m, D - m, -d],
                ],
                T = [
                    [-W, -D, 0],
                    [W, -D, 0],
                    [W, D, 0],
                    [-W, D, 0],
                ],
                g = this.q;
            g.save();
            g.beginPath();
            T.forEach((a, i) => {
                const x = this.X(a[0], a[1]),
                    y = this.Y(a[0], a[1], 0);
                i ? g.lineTo(x, y) : g.moveTo(x, y);
            });
            g.closePath();
            g.clip();
            this.poly(B, tint(k.pit, 1.12), k.line, 0.8);
            const wall = (i, j, n) => {
                if (n[0] * this.sa + n[1] * this.ca < 0) this.poly([T[i], T[j], B[j], B[i]], tint(k.pit, 0.72 + 0.2 * Math.abs(n[0])), k.line, 0.8);
            };
            wall(0, 1, [0, -1]);
            wall(1, 2, [1, 0]);
            wall(2, 3, [0, 1]);
            wall(3, 0, [-1, 0]);
            const r = un(...p.raft, w);
            if (r > 0) {
                const x0 = -this.W / 2,
                    x1 = this.W / 2,
                    y1 = this.D / 2,
                    l = [];
                for (let x = x0; x <= x1; x += 1.4)
                    l.push([
                        [x, -y1, -d + 0.3],
                        [x, y1, -d + 0.3],
                    ]);
                for (let y = -y1; y <= y1; y += 1.4)
                    l.push([
                        [x0, y, -d + 0.3],
                        [x1, y, -d + 0.3],
                    ]);
                this.lines(l, k.rebar, 1);
                if (r > 0.4) this.box(x0, -y1, -d, lerp(x0, x1, un(0.4, 1, r)), y1, -d + 0.5, k.concrete);
            }
            const bs = un(p.raft[1] - 0.4, p.f0, w);
            if (bs > 0) {
                const x0 = -this.W / 2,
                    x1 = this.W / 2,
                    y1 = this.D / 2,
                    z = lerp(-d + 0.5, 0, bs),
                    t = 0.35,
                    W2 = (a, b, c, e) => this.box(a, b, -d + 0.4, c, e, z, k.concrete);
                const L = [
                    [x0, -y1, x1, -y1 + t],
                    [x0, -y1, x0 + t, y1],
                    [x1 - t, -y1, x1, y1],
                    [x0, y1 - t, x1, y1],
                    [-t / 2, -y1, t / 2, y1],
                ];
                L.sort((a, b) => this.near((a[0] + a[2]) / 2, (a[1] + a[3]) / 2) - this.near((b[0] + b[2]) / 2, (b[1] + b[3]) / 2)).forEach((a) =>
                    W2(...a),
                );
            }
            if (w < p.dig[1]) {
                this.digger(lerp(W * 0.5, -W * 0.55, un(...p.dig, w)), D * 0.1, -d, w * 5.5 + 0.6, 0.5 + 0.5 * Math.sin(w * 9));
            } else if (w < p.f0 - 0.8)
                [
                    [-0.3, 0.2],
                    [0.1, -0.2],
                    [0.32, 0.25],
                    [-0.12, 0.3],
                ].forEach(([a, b], i) => this.man(a * this.W, b * this.D, -d + 0.5 * (r > 0.7), i % 2 ? '#ff7a1a' : '#e8f04a'));
            g.restore();
        }

        /* ---------- crane ---------- */
        craneAt() {
            const p = this.p,
                c = p.crane,
                w = this.week,
                up = un(c[0], c[1], w) * (1 - un(c[2], c[3], w));
            return { up, x: -this.W / 2 - 4.6, y: -this.D * 0.12, h: Math.min(p.F, 12) * this.o.h + 13 };
        }
        mast() {
            const c = this.craneAt();
            if (c.up <= 0) return;
            const k = this.k,
                t = 0.85,
                H = c.h * c.up,
                l = [],
                n = Math.ceil(H / 2.2),
                f = [
                    [c.x - t, c.y - t],
                    [c.x + t, c.y - t],
                    [c.x + t, c.y + t],
                    [c.x - t, c.y + t],
                ];
            this.box(c.x - 2.4, c.y - 2.4, 0, c.x + 2.4, c.y + 2.4, 1, k.concrete);
            for (const [x, y] of f)
                l.push([
                    [x, y, 1],
                    [x, y, H],
                ]);
            for (let i = 0; i < n; i++) {
                const z0 = 1 + i * 2.2,
                    z1 = Math.min(H, z0 + 2.2);
                if (z0 >= H) break;
                for (let j = 0; j < 4; j++) {
                    const a = f[j],
                        b = f[(j + 1) % 4];
                    l.push(
                        [
                            [...a, z0],
                            [...b, z0],
                        ],
                        i % 2
                            ? [
                                  [...a, z0],
                                  [...b, z1],
                              ]
                            : [
                                  [...b, z0],
                                  [...a, z1],
                              ],
                    );
                }
            }
            this.lines(l, k.line, Math.max(1.6, this.s * 0.2));
            this.lines(l, k.crane, Math.max(1, this.s * 0.13));
        }
        /** The arm: its own canvas, so that only this moves while nobody touches the page */
        arm(time) {
            const g = this.og;
            if (!g) return;
            this.view();
            this.q = g;
            g.setTransform(this.r, 0, 0, this.r, 0, 0);
            g.clearRect(0, 0, this.w, this.hh);
            const c = this.craneAt();
            if (c.up < 1) return;
            const k = this.k,
                a = this.slew,
                H = c.h,
                cs = Math.cos(a),
                sn = Math.sin(a),
                at = (r, o, z) => [c.x + cs * r - sn * o, c.y + sn * r + cs * o, z],
                J = Math.min(38, this.W + 7),
                B = 11,
                l = [],
                pen = (m, w) => {
                    this.lines(m, k.line, Math.max(1.6, this.s * (w + 0.07)));
                    this.lines(m, k.crane, Math.max(1, this.s * w));
                };
            const mech = () => {
                this.box(c.x - 1, c.y - 1, H, c.x + 1, c.y + 1, H + 0.9, '#4a5961');
            };
            mech();
            const bj = () => {
                pen(
                    [
                        [at(0, -0.6, H + 1), at(-B, -0.6, H + 1)],
                        [at(0, 0.6, H + 1), at(-B, 0.6, H + 1)],
                        [at(-B, -0.6, H + 1), at(-B, 0.6, H + 1)],
                        [at(-5, -0.6, H + 1), at(-5, 0.6, H + 1)],
                    ],
                    0.13,
                );
                const p = at(-B + 1.3, 0, 0);
                this.box(p[0] - 1.1, p[1] - 1.1, H - 1.4, p[0] + 1.1, p[1] + 1.1, H + 1.2, k.concrete);
            };
            const jib = () => {
                const n = Math.round(J / 2.2),
                    s = J / n;
                l.push(
                    [at(0, -0.55, H + 1), at(J, -0.55, H + 1)],
                    [at(0, 0.55, H + 1), at(J, 0.55, H + 1)],
                    [at(1, 0, H + 2.2), at(J - 1, 0, H + 2.2)],
                );
                for (let i = 0; i < n; i++) {
                    const r = i * s;
                    l.push(
                        [at(r, -0.55, H + 1), at(r + s / 2, 0, H + 2.2)],
                        [at(r + s / 2, 0, H + 2.2), at(r + s, -0.55, H + 1)],
                        [at(r, 0.55, H + 1), at(r + s / 2, 0, H + 2.2)],
                        [at(r + s / 2, 0, H + 2.2), at(r + s, 0.55, H + 1)],
                    );
                }
                pen(l, 0.1);
                const cab = at(1.6, 1.5, 0);
                this.box(cab[0] - 0.8, cab[1] - 0.8, H - 1.2, cab[0] + 0.8, cab[1] + 0.8, H + 0.9, k.glass, k.line, { top: k.crane });
                const R = lerp(9, J - 3, 0.5 + 0.5 * Math.sin((time || 0) * 0.13 + 1)),
                    top = (this.p ? Math.min(this.p.F, Math.max(0, (this.week - this.p.f0) / this.p.d)) * this.o.h : 0) + 3.6,
                    z = lerp(H - 4, top, 0.5 + 0.5 * Math.sin((time || 0) * 0.21)),
                    h = at(R, 0, z),
                    t = at(R, 0, H + 0.8);
                this.lines([[t, h]], k.line, 1.1);
                this.dot(t[0], t[1], t[2], 0.4, '#38454c');
                const u = 2.1;
                this.lines(
                    [
                        [h, at(R - u, 0, z - 1.3)],
                        [h, at(R + u, 0, z - 1.3)],
                    ],
                    k.line,
                    0.9,
                );
                const m = at(R, 0, 0),
                    w = this.week,
                    load = w < this.p.top ? [k.form, 0.3] : [k.glass, 1.4];
                const e = [at(R - u, -0.9, z - 1.3), at(R + u, -0.9, z - 1.3), at(R + u, 0.9, z - 1.3), at(R - u, 0.9, z - 1.3)];
                this.poly(
                    e.map(([x, y, q]) => [x, y, q - load[1]]),
                    tint(load[0], 0.7),
                    k.line,
                    0.8,
                );
                for (let i = 0; i < 4; i++) {
                    const A = e[i],
                        C = e[(i + 1) % 4];
                    this.poly([A, C, [C[0], C[1], C[2] - load[1]], [A[0], A[1], A[2] - load[1]]], tint(load[0], 0.85), k.line, 0.8);
                }
                this.poly(e, tint(load[0], 1.1), k.line, 0.8);
            };
            const apex = at(-0.2, 0, H + 6.2),
                aframe = () => {
                    pen(
                        [
                            [at(-0.9, -0.5, H + 1), apex],
                            [at(0.7, -0.5, H + 1), apex],
                            [at(-0.9, 0.5, H + 1), apex],
                            [at(0.7, 0.5, H + 1), apex],
                        ],
                        0.13,
                    );
                    this.lines(
                        [
                            [apex, at(J * 0.42, 0, H + 2.2)],
                            [apex, at(J * 0.8, 0, H + 2.2)],
                            [apex, at(-B + 0.6, 0, H + 1.1)],
                        ],
                        k.line,
                        1,
                    );
                    if (this.o.night) this.dot(apex[0], apex[1], apex[2], 0.3, '#ff4a3a');
                };
            if (cs * this.sa + sn * this.ca > 0) {
                bj();
                aframe();
                jib();
            } else {
                jib();
                aframe();
                bj();
            }
        }

        /* ---------- all of it ---------- */
        draw() {
            this.view();
            const g = (this.q = this.g),
                o = this.o,
                p = this.p,
                k = this.k,
                w = this.week,
                W = this.W / 2,
                D = this.D / 2;
            g.setTransform(this.r, 0, 0, this.r, 0, 0);
            g.clearRect(0, 0, this.w, this.hh);
            g.lineJoin = 'round';
            this.month = (o.start + w / 4.345) % 12;
            const m = this.month;
            this.snow = Math.max(st(10.9, 11.5, m) * (m > 6 ? 1 : 0), (1 - st(0.9, 1.9, m)) * (m < 6 ? 1 : 0)) * (o.snow === false ? 0 : 1);
            const sn = (c, t = 0.85) => tint(c, 1, '#ffffff', this.snow * t * (o.night ? 0.35 : 1)),
                S = this.sides(),
                done = un(...p.land, w);
            if (o.context) {
                const R = 160,
                    road = (a) => this.poly(a, sn(k.road, 0.35));
                road([
                    [-R, D + 13, 0],
                    [R, D + 13, 0],
                    [R, D + 22, 0],
                    [-R, D + 22, 0],
                ]);
                road([
                    [W + 13, -R, 0],
                    [W + 22, -R, 0],
                    [W + 22, R, 0],
                    [W + 13, R, 0],
                ]);
                road([
                    [-W - 31, -R, 0],
                    [-W - 24, -R, 0],
                    [-W - 24, R, 0],
                    [-W - 31, R, 0],
                ]);
                road([
                    [-R, -D - 22, 0],
                    [R, -D - 22, 0],
                    [R, -D - 15, 0],
                    [-R, -D - 15, 0],
                ]);
                const d = [];
                for (let x = -R; x < R; x += 5)
                    if (Math.abs(x - W - 17) > 7 && Math.abs(x + W + 27) > 6)
                        d.push([
                            [x, D + 17.5, 0],
                            [x + 2.4, D + 17.5, 0],
                        ]);
                for (let y = -R; y < R; y += 5)
                    if (Math.abs(y - D - 17) > 7 && Math.abs(y + D + 18) > 6)
                        d.push([
                            [W + 17.5, y, 0],
                            [W + 17.5, y + 2.4, 0],
                        ]);
                this.lines(d, k.walk, 1.6);
                for (let i = 0; i < 7; i++)
                    this.poly(
                        [
                            [W + 10.2 - 0.2, D + 13.4 + i * 1.25, 0],
                            [W + 12.6, D + 13.4 + i * 1.25, 0],
                            [W + 12.6, D + 14.05 + i * 1.25, 0],
                            [W + 10, D + 14.05 + i * 1.25, 0],
                        ],
                        k.walk,
                    );
            }
            // the lot: earth, then paving and grass
            const lot = [
                [-W - 13, -D - 11, 0],
                [W + 11, -D - 11, 0],
                [W + 11, D + 11, 0],
                [-W - 13, D + 11, 0],
            ];
            this.poly(lot, sn(tint2(k.earth, k.walk, done), 0.7), k.kerb, 1.2);
            if (done > 0) {
                this.poly(
                    [
                        [-W - 12, -D - 10, 0],
                        [lerp(-W - 12, W + 10, done), -D - 10, 0],
                        [lerp(-W - 12, W + 10, done), -D - 3, 0],
                        [-W - 12, -D - 3, 0],
                    ],
                    sn(k.grass),
                    k.kerb,
                );
                this.poly(
                    [
                        [-W - 12, D + 4.5, 0],
                        [lerp(-W - 12, W - 6, done), D + 4.5, 0],
                        [lerp(-W - 12, W - 6, done), D + 10, 0],
                        [-W - 12, D + 10, 0],
                    ],
                    sn(k.grass),
                    k.kerb,
                );
                this.poly(
                    [
                        [-W - 12, -D - 3, 0],
                        [-W - 4, -D - 3, 0],
                        [-W - 4, lerp(-D - 3, D + 4.5, done), 0],
                        [-W - 12, lerp(-D - 3, D + 4.5, done), 0],
                    ],
                    sn(k.grass),
                );
            }
            const L = o.context ? this.town() : [],
                add = (x0, y0, x1, y1, h, draw) => L.push({ x0, y0, x1, y1, sh: h ? [x0, y0, x1, y1, h] : null, draw }),
                tall = clamp((w - p.f0) / p.d, 0, p.F) * o.h;
            // big thing in the middle
            L.push({
                x0: -W - 2,
                x1: W + 2,
                y0: -D - 2,
                y1: D + 2,
                sh: tall > 0 ? [-W, -D, W, D, tall] : null,
                draw: () => {
                    if (w < p.f0 + 0.6) this.pit();
                    if (w >= p.f0 - 0.05) {
                        const F = S.filter((s) => s.front).sort((a, b) => this.near(...a.n) - this.near(...b.n));
                        this.box(-W, -D, -0.2, W, D, 0, k.concrete);
                        for (let i = 0; i < p.F; i++) {
                            this.storey(i, S);
                            if (i === p.F - 1) this.top(S);
                            for (const s of F) this.scaffold(i, s, S);
                        }
                        const long = F.find((s) => s.len >= this.W - 0.1);
                        if (long) this.sign(long);
                    }
                },
            });
            const c = this.craneAt();
            if (c.up > 0) add(c.x - 1, c.y - 1, c.x + 1, c.y + 1, 0, () => this.mast());
            const open = w < p.land[0] + 2;
            if (open) {
                // huts, heaps, lorries
                if (w > 0.5) {
                    add(W + 3.6, D + 5, W + 9.6, D + 10, 5.4, () => {
                        this.hut(W + 6.6, D + 6.3, 0);
                        this.hut(W + 6.6, D + 8.8, 1);
                        if (w > p.f0) {
                            this.hut(W + 6.6, D + 6.3, 1, 2.7);
                            this.hut(W + 6.6, D + 8.8, 2, 2.7);
                        }
                    });
                }
                if (w > 1 && w < p.f0 + 4) {
                    const h = 3.2 * un(1, p.dig[1], w) * (1 - un(p.f0, p.f0 + 4, w));
                    add(-W - 11, D + 3.5, -W + 1, D + 10, h, () => {
                        const x = -W - 5,
                            y = D + 7,
                            R = 5.4,
                            G = this.q,
                            X = this.X(x, y),
                            Y = this.Y(x, y, 0),
                            r = R * this.s,
                            H = h * this.s;
                        G.beginPath();
                        G.ellipse(X, Y, r, r * 0.5, 0, 0, Math.PI);
                        G.quadraticCurveTo(X - r * 0.55, Y - H * 0.9, X - r * 0.1, Y - H);
                        G.quadraticCurveTo(X + r * 0.5, Y - H * 0.95, X + r, Y);
                        G.fillStyle = sn(tint2(k.earth, k.pit, 0.8), 0.6);
                        G.fill();
                        G.strokeStyle = k.line;
                        G.lineWidth = 0.9;
                        G.stroke();
                    });
                }
                const lx = un(0, 1, (w * 0.9) % 1),
                    L1 = w < p.dig[1] ? 'tip' : w < p.top ? 'mixer' : 'tip';
                if (w < p.closed)
                    add(-6 - 4, D + 5.6, -6 + 4.4, D + 8, 3, () => this.lorry(-6 + (w < p.dig[1] ? 1.5 * Math.sin(w * 2) : 0), D + 6.8, L1, w * 3));
                if (w > p.f0) {
                    add(W + 4, -D - 8, W + 9, -D - 4.6, 1.6, () => {
                        for (let i = 0; i < 3; i++)
                            this.box(
                                W + 4,
                                -D - 8 + i * 1.2,
                                0,
                                W + 9,
                                -D - 7 + i * 1.2,
                                0.5 + 0.5 * ((i + Math.floor(w / 3)) % 3),
                                [k.wood, k.form, k.insul][i],
                            );
                    });
                    add(W + 4, -D + 1, W + 9, -D + 4, 1.4, () => {
                        this.box(W + 4.4, -D + 1, 0, W + 8.6, -D + 1.7, 0.3, k.wood);
                        const l = [];
                        for (let i = 0; i < 7; i++)
                            l.push([
                                [W + 4, -D + 1.2 + i * 0.3, 0.5],
                                [W + 9, -D + 1.2 + i * 0.3, 0.5],
                            ]);
                        this.lines(l, k.rebar, Math.max(1.4, this.s * 0.16));
                    });
                }
                add(1, D + 3.5, 1.6, D + 4, 0, () => this.man(1.3, D + 3.8, 0, '#e8f04a', '#ffffff'));
                add(W + 3, 0, W + 3.6, 0.6, 0, () => this.man(W + 3.3, 0.3, 0));
                // fence
                const fe = (x0, y0, x1, y1) => {
                    const n = Math.round(Math.hypot(x1 - x0, y1 - y0) / 3.4),
                        l = [];
                    for (let i = 0; i <= n; i++) {
                        const x = lerp(x0, x1, i / n),
                            y = lerp(y0, y1, i / n);
                        l.push([
                            [x, y, 0],
                            [x, y, 1.9],
                        ]);
                    }
                    l.push(
                        [
                            [x0, y0, 1.8],
                            [x1, y1, 1.8],
                        ],
                        [
                            [x0, y0, 0.3],
                            [x1, y1, 0.3],
                        ],
                    );
                    add(Math.min(x0, x1), Math.min(y0, y1), Math.max(x0, x1) + 0.05, Math.max(y0, y1) + 0.05, 0, () => {
                        this.q.globalAlpha = 0.3;
                        this.poly(
                            [
                                [x0, y0, 0.3],
                                [x1, y1, 0.3],
                                [x1, y1, 1.8],
                                [x0, y0, 1.8],
                            ],
                            tint(k.house, 0.95),
                        );
                        this.q.globalAlpha = 1;
                        this.lines(l, k.soft, 1);
                    });
                };
                fe(-W - 13, -D - 11, W + 11, -D - 11);
                fe(-W - 13, -D - 11, -W - 13, D + 11);
                fe(W + 11, -D - 11, W + 11, D + 11);
                fe(-W - 13, D + 11, -14, D + 11);
                fe(0, D + 11, W + 11, D + 11);
            }
            if (done > 0.3) {
                const gr = st(0.3, 1, done),
                    tr = (x, y, r) => add(x - 0.4, y - 0.4, x + 0.4, y + 0.4, 0, () => this.tree(x, y, r, gr));
                tr(-W - 8, -D + 1, 2.3);
                tr(-W - 9, D + 1.5, 1.8);
                tr(-W * 0.55, D + 7.2, 2.1);
                tr(-W * 0.1, D + 7.6, 1.8);
                tr(-W * 0.8, -D - 6.6, 2.2);
                tr(W * 0.1, -D - 6.4, 2);
                tr(W * 0.8, -D - 6.8, 2.4);
                if (done > 0.75) {
                    [
                        [W + 4, D + 3, '#1f62c9'],
                        [W + 5.4, D + 2.4, '#e2562f'],
                        [-3, D + 3, '#ffffff'],
                        [W + 7, -3, '#f5b400'],
                        [W * 0.5, D + 5.4, '#e2562f'],
                        [-W * 0.35, D + 5.2, '#ffffff'],
                    ].forEach(([x, y, c]) => add(x - 0.2, y - 0.2, x + 0.2, y + 0.2, 0, () => this.man(x, y, 0, c, '')));
                    add(W + 6, D + 6, W + 10, D + 10, 0, () => {
                        for (let i = 0; i < 4; i++) this.bike(W + 6.4 + i * 0.9, D + 7.6);
                    });
                }
            }
            if (o.context) {
                [
                    [-W - 20, D + 11.8],
                    [-W - 6, D + 24],
                    [6, D + 24],
                    [W + 24, D + 24],
                    [W + 24.5, -4],
                    [W + 24.5, D + 1],
                    [-W - 22, -D - 2],
                    [-W - 22, D + 4],
                    [-10, -D - 13.4],
                    [12, -D - 13.4],
                    [W + 24.5, -D - 22],
                ].forEach(([x, y], i) => add(x - 0.5, y - 0.5, x + 0.5, y + 0.5, 0, () => this.tree(x, y, 1.9 + rnd(i) * 0.7)));
                [
                    [-24, D + 15.2, '#e2562f', 1],
                    [15, D + 19.8, '#ffffff', 1],
                    [W + 15.2, -9, '#1f62c9', 0],
                    [W + 19.8, 26, '#f5b400', 0],
                    [-W - 27, -8, '#ffffff', 0],
                    [24, -D - 18.5, '#1f62c9', 1],
                ].forEach(([x, y, c, a]) => add(x - 2.1, y - 1, x + 2.1, y + 1, 0, () => this.car(x, y, c, !!a)));
            }
            for (const i of L) if (i.sh && i.sh[4] > 0.6) this.shade(...i.sh);
            order(L, this).forEach((i) => i.draw());
        }
        bike(x, y) {
            const l = [
                [
                    [x, y - 0.5, 0.35],
                    [x, y, 0.9],
                ],
                [
                    [x, y, 0.9],
                    [x, y + 0.5, 0.35],
                ],
                [
                    [x, y - 0.1, 0.35],
                    [x, y - 0.4, 0.95],
                ],
            ];
            this.lines(l, '#e2562f', 1);
            this.dot(x, y - 0.5, 0.35, 0.22, 'rgba(23,48,63,.7)');
            this.dot(x, y + 0.5, 0.35, 0.22, 'rgba(23,48,63,.7)');
        }
    }
    const tint2 = (a, b, t) => {
        const x = hex(a),
            y = hex(b);
        return (
            '#' +
            x
                .map((v, i) =>
                    Math.round(lerp(v, y[i], Math.round(t * 20) / 20))
                        .toString(16)
                        .padStart(2, '0'),
                )
                .join('')
        );
    };
    /** What stands behind comes first: two things beside each other are told apart by the gap between them */
    const order = (L, v) => {
        const n = L.length,
            behind = (a, b) => {
                const e = 0.01,
                    vx = v.sa,
                    vy = v.ca;
                if (a.x1 <= b.x0 + e)
                    return vx > 0
                        ? a.y1 <= b.y0 + e
                            ? vy > -vx * 0 && vy > 0
                                ? 1
                                : 0
                            : a.y0 >= b.y1 - e
                              ? vy > 0
                                  ? 0
                                  : 1
                              : 1
                        : a.y1 <= b.y0 + e
                          ? vy > 0
                              ? 0
                              : -1
                          : a.y0 >= b.y1 - e
                            ? vy > 0
                                ? -1
                                : 0
                            : -1;
                if (b.x1 <= a.x0 + e) return -behind(b, a);
                if (a.y1 <= b.y0 + e) return vy > 0 ? 1 : -1;
                if (b.y1 <= a.y0 + e) return vy > 0 ? -1 : 1;
                return 0;
            },
            out = [],
            seen = new Uint8Array(n);
        L.sort((a, b) => v.near((a.x0 + a.x1) / 2, (a.y0 + a.y1) / 2) - v.near((b.x0 + b.x1) / 2, (b.y0 + b.y1) / 2));
        const go = (i) => {
            if (seen[i]) return;
            seen[i] = 1;
            for (let j = 0; j < n; j++) if (!seen[j] && behind(L[j], L[i]) > 0) go(j);
            out.push(L[i]);
        };
        for (let i = 0; i < n; i++) go(i);
        return out;
    };

    window.TpScaffoldModel = { Site, programme, SKIN };
})();
