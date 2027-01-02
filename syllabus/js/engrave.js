/**
 * Syllabus: engraved line work, as on a diploma. A rosette is a bundle of closed curves that share a few whole numbers.
 * The same numbers always give the same rosette, so a programme keeps its own.
 * SyllabusEngrave.shape(text)            numbers for a name
 * SyllabusEngrave.rosette(ctx, o)        o: x, y, r, shape, turn, inks [from, to], width, lines (at most)
 * SyllabusEngrave.band(ctx, o)           o: x, y, w, h, waves, turn, inks, width, lines
 */
(() => {
    const TAU = Math.PI * 2;
    const hash = (t) => { let h = 2166136261; for (const c of String(t).toLowerCase()) { h ^= c.codePointAt(0); h = Math.imul(h, 16777619); } return h >>> 0; };
    const pick = (h, i, l) => l[(h >>> (i * 5)) % l.length];
    // n: petals, k0 to k3: how often the lines of each wreath cross on one petal, e: how deep the petals are cut, w: how wide the wreaths are, c: size of the eye.
    // Many petals get few crossings each, so that the whole round has about the same number and the paper stays visible between the lines
    const shape = (text) => { const h = hash(text), n = pick(h, 0, [6, 7, 8, 9, 10, 12]), k = (i, all) => Math.max(1, Math.floor(all / n + (h >>> (24 + i) & 1 ? .7 : .35))); return { n, k0: k(0, 28), k1: k(1, 23), k2: k(2, 17), k3: k(3, 11), e: .035 + (h >>> 9 & 15) / 15 * .07, w: .10 + (h >>> 13 & 15) / 15 * .05, c: .26 + (h >>> 17 & 15) / 15 * .10 }; };
    const mix = (a, b, t) => { const o = {}; for (const k in a) o[k] = a[k] + (b[k] - a[k]) * t; return o; };
    const ink = (ctx, a, b, x0, y0, x1, y1) => { const g = ctx.createLinearGradient(x0, y0, x1, y1); g.addColorStop(0, a); g.addColorStop(1, b); return g; };
    // The curves of one band differ only in their phase: sin(ka + q) = sin(ka) cos q + cos(ka) sin q. So the sines are looked up once per band.
    const ring = (ctx, x, y, r, n, X, Y, B, A, S, C, q) => {
        const cq = Math.cos(q), sq = Math.sin(q);
        ctx.beginPath();
        for (let i = 0; i < n; i++) { const d = r * (B[i] + A[i] * (S[i] * cq + C[i] * sq)); i ? ctx.lineTo(x + X[i] * d, y + Y[i] * d) : ctx.moveTo(x + X[i] * d, y + Y[i] * d); }
        ctx.closePath(); ctx.stroke();
    };
    // The distance between two lines, in widths of a line
    const GAP = 3;
    const T6 = Array.from({ length: 6 }, () => new Float32Array(2048));
    const rosette = (ctx, o) => {
        const s = o.shape, L = o.lines || 26, T = o.turn || 0, show = o.show == null ? 1 : o.show, wide = o.width || .7, [X, Y, B, A, S, C] = T6;
        ctx.lineWidth = wide; ctx.lineJoin = 'round'; ctx.strokeStyle = ink(ctx, o.inks[0], o.inks[1], o.x - o.r, o.y - o.r * .7, o.x + o.r, o.y + o.r * .7);
        // Between two rosettes the number of petals is not whole: both are drawn, one inside the other
        const n0 = Math.floor(s.n + 1e-6), f = Math.max(0, s.n - n0);
        // radius, width, side of the petals, crossings on a petal, direction, crossings all round (for the distance between the lines)
        const bands = [
            [.86, s.w * 1.15, 1, s.k0, 1, 28], // the outer wreath
            [.70, s.w * 1.25, -1, s.k1, -1, 23],
            [.53, s.w * 1.1, 1, s.k2, 1, 17],
            [.36, s.c * .34, -1, s.k3, -1, 11],
        ];
        for (let b = 0; b < bands.length; b++) {
            const [R, W, side, k, dir, all] = bands[b], k0 = Math.floor(k + 1e-6), g = Math.max(0, k - k0);
            // As many lines as fit with paper between them: a small rosette gets fewer, never a grey patch
            const N = Math.max(3, Math.min(L, Math.round(1 / (wide * GAP * Math.hypot(all / (TAU * R * o.r), 1 / (TAU * .08 * o.r)))))), st = Math.min(2048, Math.max(o.steps || 0, 240, (n0 + 1) * (k0 + 1) * 12, Math.round(o.r * R * 2.2)));
            if (b / bands.length > show) return;
            for (let i = 0; i < st; i++) {
                const a = i / st * TAU, pe = Math.cos(n0 * a) * (1 - f) + (f ? Math.cos((n0 + 1) * a) * f : 0), u = n0 * k0 * a, v = u + n0 * a;
                X[i] = Math.cos(a); Y[i] = Math.sin(a); B[i] = R + side * s.e * pe * R; A[i] = W * (.60 + .40 * side * pe);
                S[i] = Math.sin(u) * (1 - g) + (g ? Math.sin(v) * g : 0); C[i] = Math.cos(u) * (1 - g) + (g ? Math.cos(v) * g : 0);
            }
            for (let i = 0; i < N; i++) { if ((b + i / N) / bands.length > show) return; ring(ctx, o.x, o.y, o.r, st, X, Y, B, A, S, C, i / N * TAU + dir * T); }
        }
        if (show < 1) return;
        // The eye
        const eye = s.c * .52, N = Math.max(2, Math.min(Math.round(L * .5), Math.round(.16 * o.r / wide / 9))), st = Math.min(2048, Math.max(240, (n0 + 1) * 24, Math.round(o.r * .8)));
        for (let i = 0; i < st; i++) { const a = i / st * TAU; X[i] = Math.cos(a); Y[i] = Math.sin(a); B[i] = eye * .6; S[i] = Math.sin(n0 * a) * (1 - f) + (f ? Math.sin((n0 + 1) * a) * f : 0); C[i] = Math.cos(n0 * a) * (1 - f) + (f ? Math.cos((n0 + 1) * a) * f : 0); }
        A.fill(eye * .34, 0, st);
        for (let i = 0; i < N; i++) ring(ctx, o.x, o.y, o.r, st, X, Y, B, A, S, C, i / N * TAU + T);
    };
    const band = (ctx, o) => {
        const L = o.lines || 14, T = o.turn || 0, len = Math.max(o.w, o.h), flat = o.w >= o.h, q = (flat ? o.h : o.w) / 2, W = o.waves || Math.round(len / q / 2), st = Math.round(len / 1.5);
        ctx.lineWidth = o.width || .7; ctx.strokeStyle = ink(ctx, o.inks[0], o.inks[1], o.gx0 ?? o.x, o.gy0 ?? o.y, o.gx1 ?? o.x + o.w, o.gy1 ?? o.y + o.h);
        for (let i = 0; i < L; i++) { const u = i / L * TAU; ctx.beginPath(); for (let j = 0; j <= st; j++) { const t = j / st, a = t * W * TAU, v = q * (.62 * Math.sin(a / 2 + u + T) * Math.cos(a / 4 * 0 + u * .5) + .36 * Math.sin(a + u * 2 - T)), x = flat ? o.x + t * o.w : o.x + q + v, y = flat ? o.y + q + v : o.y + t * o.h; j ? ctx.lineTo(x, y) : ctx.moveTo(x, y); } ctx.stroke(); }
    };
    const fit = (canvas) => { const d = Math.min(2, devicePixelRatio || 1), w = canvas.clientWidth, h = canvas.clientHeight; if (canvas.width !== Math.round(w * d) || canvas.height !== Math.round(h * d)) { canvas.width = Math.round(w * d); canvas.height = Math.round(h * d); } const c = canvas.getContext('2d'); c.setTransform(d, 0, 0, d, 0, 0); c.clearRect(0, 0, w, h); return [c, w, h]; };
    window.SyllabusEngrave = { shape, mix, rosette, band, fit };
})();
