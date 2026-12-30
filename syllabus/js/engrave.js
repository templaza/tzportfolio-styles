/**
 * Syllabus: engraved line work, as on a diploma. A rosette is a bundle of closed curves that share a few whole numbers.
 * The same numbers always give the same rosette, so a programme keeps its own.
 * SyllabusEngrave.shape(text)            numbers for a name
 * SyllabusEngrave.rosette(ctx, o)        o: x, y, r, shape, turn, inks [from, to], width, lines
 * SyllabusEngrave.band(ctx, o)           o: x, y, w, h, waves, turn, inks, width, lines
 */
(() => {
    const TAU = Math.PI * 2;
    const hash = (t) => { let h = 2166136261; for (const c of String(t).toLowerCase()) { h ^= c.codePointAt(0); h = Math.imul(h, 16777619); } return h >>> 0; };
    const pick = (h, i, l) => l[(h >>> (i * 5)) % l.length];
    // n: petals, k: how tightly the outer wreath is woven, e: how deep the petals are cut, w: how wide the wreaths are, c: size of the eye
    const shape = (text) => { const h = hash(text); return { n: pick(h, 0, [6, 7, 8, 9, 10, 12]), k: pick(h, 1, [2, 3, 4, 5]), e: .035 + (h >>> 9 & 15) / 15 * .07, w: .10 + (h >>> 13 & 15) / 15 * .05, c: .26 + (h >>> 17 & 15) / 15 * .10, p: h >>> 21 & 1 }; };
    const mix = (a, b, t) => { const o = {}; for (const k in a) o[k] = a[k] + (b[k] - a[k]) * t; return o; };
    const ink = (ctx, a, b, x0, y0, x1, y1) => { const g = ctx.createLinearGradient(x0, y0, x1, y1); g.addColorStop(0, a); g.addColorStop(1, b); return g; };
    const ring = (ctx, x, y, r, f, steps) => { ctx.beginPath(); for (let i = 0; i <= steps; i++) { const a = i / steps * TAU, q = r * f(a); i ? ctx.lineTo(x + Math.cos(a) * q, y + Math.sin(a) * q) : ctx.moveTo(x + q, y); } ctx.closePath(); ctx.stroke(); };
    const rosette = (ctx, o) => {
        const s = o.shape, L = o.lines || 26, T = o.turn || 0, show = o.show == null ? 1 : o.show;
        ctx.lineWidth = o.width || .7; ctx.lineJoin = 'round'; ctx.strokeStyle = ink(ctx, o.inks[0], o.inks[1], o.x - o.r, o.y - o.r * .7, o.x + o.r, o.y + o.r * .7);
        // Between two rosettes the number of petals is not whole: both are drawn, one inside the other
        const n0 = Math.floor(s.n + 1e-6), f = Math.max(0, s.n - n0), petals = (a, q = 0) => Math.cos(n0 * a + q) * (1 - f) + Math.cos((n0 + 1) * a + q) * f;
        const k0 = Math.floor(s.k + 1e-6), g = Math.max(0, s.k - k0), weave = (a, m, q) => Math.sin(n0 * (k0 + m) * a + q) * (1 - g) + Math.sin(n0 * (k0 + 1 + m) * a + q) * g;
        const bands = [
            [.86, s.w * 1.15, 1, 0, 1, 1], // the outer wreath
            [.70, s.w * 1.25, -1, 1, -1, .9],
            [.53, s.w * 1.1, 1, 2, 1, .8],
            [.36, s.c * .34, -1, 1, -1, .7],
        ];
        bands.forEach(([R, W, side, m, dir, den], b) => {
            const N = Math.max(5, Math.round(L * den)), st = o.steps || Math.max(200, Math.round(o.r * R * 2.2));
            for (let i = 0; i < N; i++) {
                if ((b + i / N) / bands.length > show) return;
                const q = i / N * TAU;
                ring(ctx, o.x, o.y, o.r, (a) => { const pe = petals(a); return R + side * s.e * pe * R + W * (.60 + .40 * side * pe) * weave(a, m, q + dir * T); }, st);
            }
        });
        const N = Math.round(L * .5), n = n0 * 2;
        if (show >= 1) for (let i = 0; i < N; i++) { const q = i / N * TAU; ring(ctx, o.x, o.y, o.r, (a) => s.c * .52 * (.55 + .42 * Math.sin(n * a + q * (s.p > .5 ? 1 : 2) + T) * Math.cos(q)), Math.max(160, Math.round(o.r * .8))); }
    };
    const band = (ctx, o) => {
        const L = o.lines || 14, T = o.turn || 0, len = Math.max(o.w, o.h), flat = o.w >= o.h, q = (flat ? o.h : o.w) / 2, W = o.waves || Math.round(len / q / 2), st = Math.round(len / 3);
        ctx.lineWidth = o.width || .7; ctx.strokeStyle = ink(ctx, o.inks[0], o.inks[1], o.gx0 ?? o.x, o.gy0 ?? o.y, o.gx1 ?? o.x + o.w, o.gy1 ?? o.y + o.h);
        for (let i = 0; i < L; i++) { const u = i / L * TAU; ctx.beginPath(); for (let j = 0; j <= st; j++) { const t = j / st, a = t * W * TAU, v = q * (.62 * Math.sin(a / 2 + u + T) * Math.cos(a / 4 * 0 + u * .5) + .36 * Math.sin(a + u * 2 - T)), x = flat ? o.x + t * o.w : o.x + q + v, y = flat ? o.y + q + v : o.y + t * o.h; j ? ctx.lineTo(x, y) : ctx.moveTo(x, y); } ctx.stroke(); }
    };
    const fit = (canvas) => { const d = Math.min(2, devicePixelRatio || 1), w = canvas.clientWidth, h = canvas.clientHeight; if (canvas.width !== Math.round(w * d) || canvas.height !== Math.round(h * d)) { canvas.width = Math.round(w * d); canvas.height = Math.round(h * d); } const c = canvas.getContext('2d'); c.setTransform(d, 0, 0, d, 0, 0); c.clearRect(0, 0, w, h); return [c, w, h]; };
    window.SyllabusEngrave = { shape, mix, rosette, band, fit };
})();
