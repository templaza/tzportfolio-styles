/**
 * Scaffold: a bridge that carries what is on it. A plane frame is solved with the stiffness method whenever the
 * load moves, and every bar is drawn as thick as the force in it: dark where it is pushed, light where it is pulled.
 */
(() => {
    'use strict';
    const clamp = (v, a = 0, b = 1) => Math.max(a, Math.min(b, v)),
        lerp = (a, b, t) => a + (b - a) * t,
        TAU = Math.PI * 2;

    /** Nodes and bars of the five kinds. The main span is always 100 units long, the rest follows from it. */
    const build = (type, rise) => {
        const N = [],
            M = [],
            deck = [],
            node = (x, y, fix) => {
                N.push({ x, y, fix: fix || [0, 0, 0] });
                return N.length - 1;
            },
            bar = (a, b, kind, A, I, o) => {
                M.push({ a, b, kind, A, I, ...o });
            },
            on = (x) => deck.find((i) => Math.abs(N[i].x - x) < 0.01);
        const road = (x0, x1, n, sup) => {
                for (let i = 0; i <= n; i++) {
                    const x = lerp(x0, x1, i / n),
                        s = sup.find((v) => Math.abs(v[0] - x) < 0.01);
                    deck.push(node(x, 0, s ? s[1] : null));
                }
            },
            link = (A, I) => {
                for (let i = 1; i < deck.length; i++) bar(deck[i - 1], deck[i], 'deck', A, I);
            },
            V = [0, 1, 0],
            P = [1, 1, 0],
            S = 25;
        let r = rise;
        if (type === 'truss') {
            r = r || 0.13;
            const h = r * 100,
                n = Math.max(6, Math.round(100 / h / 1.05 / 2) * 2),
                k = 100 / n;
            const xs = [];
            for (let x = -S; x < -0.01; x += S / 3) xs.push(x);
            for (let i = 0; i <= n * 2; i++) xs.push((i * k) / 2);
            for (let i = 1; i <= 3; i++) xs.push(100 + (i * S) / 3);
            xs.forEach((x) => deck.push(node(x, 0, Math.abs(x) < 0.01 ? P : [100, -S, 100 + S].some((v) => Math.abs(v - x) < 0.01) ? V : null)));
            link(9e5, 7e4);
            const top = [];
            for (let i = 0; i < n; i++) top.push(node((i + 0.5) * k, h));
            for (let i = 1; i < n; i++) bar(top[i - 1], top[i], 'chord', 9e5, 300);
            for (let i = 0; i < n; i++) {
                bar(on(i * k), top[i], 'web', 5e5, 100);
                bar(top[i], on((i + 1) * k), 'web', 5e5, 100);
                bar(top[i], on((i + 0.5) * k), 'hanger', 2e5, 1);
            }
        }
        if (type === 'arch') {
            r = r || 0.24;
            const f = r * 100,
                n = 12,
                k = 100 / n,
                y = (x) => -f * (1 - 0.93 * 4 * (x / 100) * (1 - x / 100));
            road(-S, 100 + S, 18, [
                [-S, V],
                [100 + S, V],
                [0, P],
                [100, V],
            ]);
            link(7e5, 5e4);
            const a = [];
            for (let i = 0; i <= n; i++) a.push(node(i * k, y(i * k), i === 0 || i === n ? [1, 1, 0] : null));
            for (let i = 1; i <= n; i++) bar(a[i - 1], a[i], 'arch', 13e5, 5e4);
            for (let i = 1; i < n; i++) bar(a[i], on(i * k), 'post', 5e5, 200);
        }
        if (type === 'bow') {
            r = r || 0.19;
            const f = r * 100,
                n = 14,
                k = 100 / n,
                xs = [-S, -S * 0.5];
            for (let i = 0; i <= n; i++) xs.push(i * k);
            xs.push(100 + S * 0.5, 100 + S);
            xs.forEach((x) => deck.push(node(x, 0, Math.abs(x) < 0.01 ? P : [100, -S, 100 + S].some((v) => Math.abs(v - x) < 0.01) ? V : null)));
            link(9e5, 6e4);
            const a = [on(0)];
            for (let i = 1; i < n; i++) a.push(node(i * k, f * 4 * (i / n) * (1 - i / n)));
            a.push(on(100));
            for (let i = 1; i <= n; i++) bar(a[i - 1], a[i], 'arch', 13e5, 3e4);
            for (let i = 1; i < n; i++) {
                if (i > 1) bar(a[i], on((i - 1) * k), 'cable', 1.4e5, 0.5);
                if (i < n - 1) bar(a[i], on((i + 1) * k), 'cable', 1.4e5, 0.5);
                if (i === 1 || i === n - 1) bar(a[i], on(i * k), 'cable', 1.4e5, 0.5);
            }
        }
        if (type === 'stay') {
            r = r || 0.26;
            const h = r * 100,
                SS = 42,
                n = 8,
                k = 100 / (n * 2 + 1),
                sk = SS / (n + 0.15),
                xs = [];
            for (let i = n; i >= 1; i--) xs.push(-i * sk);
            xs.push(0);
            for (let i = 1; i <= n * 2; i++) xs.push(i * k);
            xs.push(100);
            for (let i = 1; i <= n; i++) xs.push(100 + i * sk);
            xs.unshift(-SS);
            xs.push(100 + SS);
            xs.forEach((x) =>
                deck.push(node(x, 0, Math.abs(Math.abs(x - 50) - 50 - SS) < 0.01 ? V : Math.abs(x) < 0.01 ? P : Math.abs(x - 100) < 0.01 ? V : null)),
            );
            link(9e5, 2.2e4);
            for (const t of [0, 100]) {
                const d = t ? -1 : 1,
                    feet = node(t, -h * 0.55, [1, 1, 1]);
                let last = feet;
                const T = [];
                for (let i = 0; i <= n; i++) {
                    const y = i ? h * (0.52 + (0.48 * i) / n) : 0,
                        m = node(t, Math.max(0.4, y));
                    bar(last, m, 'tower', 16e5, 9e5);
                    last = m;
                    T.push(m);
                }
                for (let i = 1; i <= n; i++) {
                    bar(T[i], on(t + d * i * k), 'cable', 2.6e5, 0.5);
                    const b = on(t - d * i * sk);
                    bar(T[i], b, 'cable', i === n ? 6e5 : 2.6e5, 0.5);
                    if (i === n) N[b].fix = V;
                }
            }
        }
        if (type === 'hang') {
            r = r || 0.13;
            const f = r * 100,
                SS = 30,
                n = 24,
                k = 100 / n,
                sag = f * 0.9,
                xs = [],
                ns = 7,
                sk = SS / ns;
            for (let i = ns; i > 0; i--) xs.push(-i * sk);
            for (let i = 0; i <= n; i++) xs.push(i * k);
            for (let i = 1; i <= ns; i++) xs.push(100 + i * sk);
            xs.forEach((x) => deck.push(node(x, 0, Math.abs(x) < 0.01 ? P : [100, -SS, 100 + SS].some((v) => Math.abs(v - x) < 0.01) ? V : null)));
            link(6e5, 2.6e4);
            const H = (q) => (q * 100 * 100) / 8 / sag,
                cab = { cable: 1, N0: H },
                tops = [];
            for (const t of [0, 100]) {
                const feet = node(t, -f * 1.05, [1, 1, 1]),
                    m = node(t, 0.3),
                    top = node(t, f, null);
                bar(feet, m, 'tower', 16e5, 2e5);
                bar(m, top, 'tower', 16e5, 2e5);
                tops.push(top);
            }
            let last = tops[0];
            for (let i = 1; i < n; i++) {
                const c = node(i * k, f - sag * 4 * (i / n) * (1 - i / n));
                bar(last, c, 'main', 9e5, 0.5, cab);
                bar(c, on(i * k), 'cable', 1.4e5, 0.5, { drop: k });
                last = c;
            }
            bar(last, tops[1], 'main', 9e5, 0.5, cab);
            for (const [t, d] of [
                [0, -1],
                [1, 1],
            ]) {
                let l = tops[t];
                const X = t ? 100 : 0;
                for (let i = 1; i < ns; i++) {
                    const u = i / ns,
                        c = node(X + d * i * sk, f * (1 - u) - f * 0.16 * 4 * u * (1 - u) + 0.2);
                    bar(l, c, 'main', 9e5, 0.5, cab);
                    bar(c, on(X + d * i * sk), 'cable', 1.4e5, 0.5, { drop: sk });
                    l = c;
                }
                const e = node(X + d * SS, 0.2, [1, 1, 0]);
                bar(l, e, 'main', 9e5, 0.5, cab);
            }
        }
        return { N, M, deck: deck.sort((a, b) => N[a].x - N[b].x), type, rise: r };
    };

    /** The stiffness method: K once, then one small sum for every load */
    class Frame {
        constructor(type, rise, q = 1) {
            Object.assign(this, build(type, rise));
            this.q = q;
            const n = this.N.length * 3,
                K = Array.from({ length: n }, () => new Float64Array(n));
            this.n = n;
            for (const m of this.M) {
                const a = this.N[m.a],
                    b = this.N[m.b],
                    dx = b.x - a.x,
                    dy = b.y - a.y,
                    L = (m.L = Math.hypot(dx, dy));
                m.c = dx / L;
                m.s = dy / L;
                const EA = m.A / L,
                    EI = m.I,
                    k = (12 * EI) / L ** 3,
                    h = (6 * EI) / L ** 2,
                    e = (4 * EI) / L,
                    t = m.N0 ? (m.N0(q) * 40) / L : 0,
                    { c, s } = m,
                    id = [m.a * 3, m.a * 3 + 1, m.a * 3 + 2, m.b * 3, m.b * 3 + 1, m.b * 3 + 2];
                m.id = id;
                const X = EA * c * c + (k + t) * s * s,
                    Y = EA * s * s + (k + t) * c * c,
                    Z = (EA - k - t) * c * s,
                    R = [
                        [X, Z, -h * s, -X, -Z, -h * s],
                        [Z, Y, h * c, -Z, -Y, h * c],
                        [-h * s, h * c, e, h * s, -h * c, e / 2],
                        [-X, -Z, h * s, X, Z, h * s],
                        [-Z, -Y, -h * c, Z, Y, -h * c],
                        [-h * s, h * c, e / 2, h * s, -h * c, e],
                    ];
                for (let i = 0; i < 6; i++) for (let j = 0; j < 6; j++) K[id[i]][id[j]] += R[i][j];
            }
            this.N.forEach((p, i) =>
                p.fix.forEach((f, j) => {
                    if (f) K[i * 3 + j][i * 3 + j] += 1e12;
                }),
            );
            for (let i = 0; i < n; i++) K[i][i] += 1e-6;
            for (let j = 0; j < n; j++) {
                let d = K[j][j];
                for (let k = 0; k < j; k++) d -= K[j][k] ** 2;
                d = Math.sqrt(Math.max(d, 1e-9));
                K[j][j] = d;
                for (let i = j + 1; i < n; i++) {
                    let v = K[i][j];
                    for (let k = 0; k < j; k++) v -= K[i][k] * K[j][k];
                    K[i][j] = v / d;
                }
            }
            this.K = K;
            const D = this.deck,
                w = new Float64Array(n);
            D.forEach((id, i) => {
                const l = ((D[i + 1] !== undefined ? this.N[D[i + 1]].x : this.N[id].x) - (i ? this.N[D[i - 1]].x : this.N[id].x)) / 2;
                w[id * 3 + 1] -= l;
            });
            this.dead = this.forces(this.solve(w));
            this.M.forEach((m, i) => {
                if (m.N0) this.dead[i] = m.N0(1);
                if (m.drop) this.dead[i] = m.drop;
                if (m.kind === 'tower' && type === 'hang') this.dead[i] = -100;
            });
            const f = this.solve(this.load([[50, 1]]));
            this.soft = Math.max(...D.map((i) => Math.abs(f[i * 3 + 1])));
        }
        load(list) {
            const F = new Float64Array(this.n),
                D = this.deck,
                N = this.N;
            for (const [x, p] of list) {
                if (x < N[D[0]].x || x > N[D[D.length - 1]].x) continue;
                let i = 1;
                while (i < D.length - 1 && N[D[i]].x < x) i++;
                const a = N[D[i - 1]].x,
                    b = N[D[i]].x,
                    t = (x - a) / (b - a);
                F[D[i - 1] * 3 + 1] -= p * (1 - t);
                F[D[i] * 3 + 1] -= p * t;
            }
            return F;
        }
        solve(F) {
            const n = this.n,
                K = this.K,
                u = Float64Array.from(F);
            for (let i = 0; i < n; i++) {
                const r = K[i];
                let v = u[i];
                for (let k = 0; k < i; k++) v -= r[k] * u[k];
                u[i] = v / r[i];
            }
            for (let i = n - 1; i >= 0; i--) {
                const v = (u[i] /= K[i][i]),
                    r = K[i];
                for (let k = 0; k < i; k++) u[k] -= r[k] * v;
            }
            return u;
        }
        forces(u) {
            return this.M.map((m) => {
                const d = m.id;
                return (((u[d[3]] - u[d[0]]) * m.c + (u[d[4]] - u[d[1]]) * m.s) * m.A) / m.L;
            });
        }
    }
    const store = new Map(),
        frame = (t, r) => {
            const k = t + (r || '');
            if (!store.has(k)) {
                if (store.size > 60) store.clear();
                store.set(k, new Frame(t, r));
            }
            return store.get(k);
        };

    /**
     * A first guess at the steel for a span in metres, out of the forces: two lanes full of lorries and the weight of the
     * bridge itself. Cables are of stronger wire, and a long bar that is pushed buckles, so it needs more.
     */
    const steel = (type, span, rise) => {
        const f = frame(type, rise),
            z = span / 100,
            all = span * 1.5,
            buckle = 1.25 * (1 + (span / { truss: 330, arch: 290, bow: 270, stay: 1500, hang: 1500 }[type]) ** 2),
            road = { truss: 0.95, arch: 1.15, bow: 1.05, stay: 1.15 + span / 1900, hang: 1.9 + span / 4000 }[type] * all,
            fixed = { truss: 0, arch: 45, bow: 12, stay: 120, hang: 1100 }[type];
        let t = 0,
            g = 90;
        for (let i = 0; i < 6; i++) {
            const q = (45 + g) * z;
            t = 0;
            f.M.forEach((m, j) => {
                const N = f.dead[j] * q,
                    k = m.kind === 'cable' || m.kind === 'main' ? 0.27 : m.kind === 'tower' ? 0.45 : N < 0 ? buckle : 1.1;
                t += ((Math.abs(N) * m.L * z) / 210000) * 7.85 * k;
            });
            t += road;
            g = 60 + (t * 9.81) / all;
            if (g > 3000) return Infinity;
        }
        return t + fixed;
    };

    class Bridge {
        constructor(canvas, o) {
            this.c = canvas;
            this.g = canvas.getContext('2d');
            this.o = { type: 'truss', rise: 0, span: 180, water: true, traffic: true, mirror: true };
            this.loads = [];
            this.set(o);
        }
        set(o) {
            Object.assign(this.o, o);
            this.f = frame(this.o.type, this.o.rise);
            const D = this.f.deck,
                N = this.f.N;
            this.x0 = N[D[0]].x;
            this.x1 = N[D[D.length - 1]].x;
            this.up = Math.max(...N.map((n) => n.y));
            this.down = Math.min(...N.map((n) => n.y));
            return this;
        }
        size(w, h, r) {
            this.w = w;
            this.h = h;
            this.r = r;
            this.c.width = Math.round(w * r);
            this.c.height = Math.round(h * r);
        }
        /** where: pixels of one unit, left end of the main span, height of the road */
        fit(s, x, y) {
            this.s = s;
            this.x = x;
            this.y = y;
            return this;
        }
        px(x) {
            return this.x + x * this.s;
        }
        py(y) {
            return this.y - y * this.s;
        }
        at(px) {
            return (px - this.x) / this.s;
        }
        /** loads: [[x in units, weight in lorries]] */
        step(list) {
            const f = this.f,
                sum = list.reduce((a, b) => a + b[1], 0);
            this.u = f.solve(f.load(list));
            this.live = f.forces(this.u);
            const q = this.o.dead ?? 0.055;
            this.N = this.live.map((v, i) => v + f.dead[i] * q);
            this.sum = sum;
            return this;
        }
        draw(C) {
            const g = this.g,
                f = this.f,
                N = f.N,
                u = this.u,
                s = this.s,
                big = (this.o.sag ?? { truss: 2.4, arch: 1.15, bow: 1.9, stay: 2.2, hang: 2.1 }[f.type]) / f.soft,
                X = (i) => this.px(N[i].x + u[i * 3] * big),
                Y = (i) => this.py(N[i].y + u[i * 3 + 1] * big),
                wide = this.o.wide ?? 7.5,
                unit = this.o.hair ?? Math.max(1, s * 0.1);
            this.X = X;
            this.Y = Y;
            g.setTransform(this.r, 0, 0, this.r, 0, 0);
            g.clearRect(0, 0, this.w, this.h);
            const paint = () => {
                g.lineCap = 'butt';
                const L = f.M.map((m, i) => [m, this.N[i]]).sort(
                    (a, b) => (a[0].kind === 'deck') - (b[0].kind === 'deck') || Math.abs(a[1]) - Math.abs(b[1]),
                );
                for (const [m, F] of L) {
                    if (m.kind === 'tower' && m.kind !== 'deck') {
                        g.strokeStyle = C.push;
                        g.lineWidth = Math.max(3, s * 0.95 + Math.min(1, Math.abs(F) / 9) * s * 0.9);
                        g.lineCap = 'butt';
                        g.beginPath();
                        g.moveTo(X(m.a), Y(m.a));
                        g.lineTo(X(m.b), Y(m.b));
                        g.stroke();
                        continue;
                    }
                    const w = unit + Math.min(1.35, (Math.abs(F) / wide) * (m.kind === 'main' ? 0.5 : 1)) * s * 1.7;
                    g.lineCap = m.kind === 'cable' || m.kind === 'hanger' ? 'butt' : 'round';
                    g.strokeStyle = Math.abs(F) < 0.02 ? C.idle || C.push : F < 0 ? C.push : C.pull;
                    g.lineWidth = m.kind === 'cable' || m.kind === 'hanger' ? Math.max(this.o.hair ?? 1, w * 0.8) : w;
                    g.beginPath();
                    g.moveTo(X(m.a), Y(m.a));
                    g.lineTo(X(m.b), Y(m.b));
                    g.stroke();
                }
                g.strokeStyle = C.road;
                g.lineWidth = Math.max(1.6, s * 0.42);
                g.lineCap = 'butt';
                g.beginPath();
                f.deck.forEach((i, n) => (n ? g.lineTo(X(i), Y(i) - s * 0.28) : g.moveTo(X(i), Y(i) - s * 0.28)));
                g.stroke();
            };
            const ground = this.o.base ?? this.py(Math.min(this.down, -100 * 0.1) - 2);
            if (this.o.bank !== false) {
                g.fillStyle = C.bank;
                const e = this.y - s * 0.5,
                    L = this.px(this.x0),
                    R = this.px(this.x1),
                    a = s * 3;
                g.beginPath();
                g.moveTo(-9, e);
                g.lineTo(L + a * 0.4, e);
                g.lineTo(L + a, e + s * 2);
                g.lineTo(L + a * 2.2, this.h + 9);
                g.lineTo(-9, this.h + 9);
                g.fill();
                g.beginPath();
                g.moveTo(this.w + 9, e);
                g.lineTo(R - a * 0.4, e);
                g.lineTo(R - a, e + s * 2);
                g.lineTo(R - a * 2.2, this.h + 9);
                g.lineTo(this.w + 9, this.h + 9);
                g.fill();
                g.strokeStyle = C.road;
                g.lineWidth = Math.max(1.6, s * 0.42);
                g.beginPath();
                g.moveTo(-9, this.y - s * 0.28);
                g.lineTo(L, this.y - s * 0.28);
                g.moveTo(R, this.y - s * 0.28);
                g.lineTo(this.w + 9, this.y - s * 0.28);
                g.stroke();
            }
            // piers
            g.fillStyle = C.pier || C.push;
            const pier = (x, y, w) => {
                g.beginPath();
                g.moveTo(this.px(x) - w * s, this.py(y));
                g.lineTo(this.px(x) + w * s, this.py(y));
                g.lineTo(this.px(x) + w * 1.35 * s, ground);
                g.lineTo(this.px(x) - w * 1.35 * s, ground);
                g.fill();
            };
            if (f.type === 'truss' || f.type === 'bow') [0, 100].forEach((x) => pier(x, -0.9, 1.1));
            if (f.type === 'arch') {
                [0, 100].forEach((x) => {
                    pier(x, this.down + 1.2, 2.2);
                    pier(x, -0.5, 0.5);
                });
            }
            if (f.type === 'stay' || f.type === 'hang') [0, 100].forEach((x) => pier(x, this.down + 0.4, 2));
            paint();
            if (this.o.water) {
                g.save();
                g.beginPath();
                g.rect(0, ground, this.w, this.h - ground);
                g.clip();
                g.clearRect(0, ground, this.w, this.h);
                g.fillStyle = C.water;
                g.fillRect(0, ground, this.w, this.h - ground);
                if (this.o.mirror) {
                    g.save();
                    g.globalAlpha = 0.26;
                    g.translate(0, ground * 1.5);
                    g.scale(1, -0.5);
                    paint();
                    g.restore();
                    g.globalAlpha = 1;
                }
                g.fillStyle = C.water;
                let y = ground + 3,
                    d = 2;
                while (y < this.h) {
                    g.fillRect(0, y, this.w, d);
                    y += d + 5 + (y - ground) * 0.05;
                    d += 0.55;
                }
                g.restore();
            }
            this.ground = ground;
        }
        /** height of the road in pixels under a load at x */
        top(x) {
            const D = this.f.deck,
                N = this.f.N;
            let i = 1;
            while (i < D.length - 1 && N[D[i]].x < x) i++;
            if (x <= this.x0 || x >= this.x1) return [this.y - this.s * 0.5, 0];
            const a = D[i - 1],
                b = D[i],
                t = (x - N[a].x) / (N[b].x - N[a].x);
            return [lerp(this.Y(a), this.Y(b), t) - this.s * 0.5, Math.atan2(this.Y(b) - this.Y(a), this.X(b) - this.X(a))];
        }
        lorry(x, C, k = 1, dir = 1) {
            const g = this.g,
                m = ((this.s * 100) / this.o.span) * k,
                [y, a] = this.top(x);
            g.save();
            g.translate(this.px(x), y);
            g.rotate(a);
            g.scale(dir * m, m);
            g.fillStyle = C.lorry;
            g.fillRect(-7, -4, 10, 3.1);
            g.fillStyle = C.cab;
            g.beginPath();
            g.moveTo(3.4, -0.8);
            g.lineTo(3.4, -3.7);
            g.lineTo(5.4, -3.7);
            g.lineTo(6.6, -2.1);
            g.lineTo(6.6, -0.8);
            g.fill();
            g.fillStyle = C.wheel || C.cab;
            for (const w of [-5.6, -4.2, -2.8, 1.4, 5]) {
                g.beginPath();
                g.arc(w, -0.55, 0.62, 0, TAU);
                g.fill();
            }
            g.restore();
        }
    }
    window.TpScaffoldBridge = { Bridge, Frame, frame, steel, TYPES: ['truss', 'arch', 'bow', 'stay', 'hang'] };
})();
