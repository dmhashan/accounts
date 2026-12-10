// Draws a branded attendance share card on a canvas (no dependencies).
import { DAY_LETTERS, MONTHS } from './attendanceStats.js';

export const FORMATS = {
    story: { width: 1080, height: 1920, label: 'Story 9:16' },
    post:  { width: 1080, height: 1350, label: 'Post 4:5' },
};

const FONT = "-apple-system, BlinkMacSystemFont, 'SF Pro Display', system-ui, 'Segoe UI', Inter, Roboto, sans-serif";
const f = (w, px) => `${w} ${px}px ${FONT}`;

const THEMES = {
    dark:  { bg1: '#0b0b0f', bg2: '#16161c', text: '#ffffff', muted: 'rgba(255,255,255,0.58)', faint: 'rgba(255,255,255,0.08)', cellOff: 'rgba(255,255,255,0.07)', panel: 'rgba(255,255,255,0.05)', panelBorder: 'rgba(255,255,255,0.09)' },
    light: { bg1: '#fafaf9', bg2: '#f1f1ef', text: '#111114', muted: 'rgba(17,17,20,0.55)', faint: 'rgba(17,17,20,0.06)', cellOff: 'rgba(17,17,20,0.07)', panel: '#ffffff', panelBorder: 'rgba(17,17,20,0.08)' },
};

function rr(ctx, x, y, w, h, r) { ctx.beginPath(); ctx.roundRect ? ctx.roundRect(x, y, w, h, r) : ctx.rect(x, y, w, h); }
function hexA(hex, a) { const n = parseInt(hex.slice(1), 16); return `rgba(${n >> 16},${(n >> 8) & 255},${n & 255},${a})`; }
function fitText(ctx, text, maxW, weight, size, min = 20) { let s = size; ctx.font = f(weight, s); while (ctx.measureText(text).width > maxW && s > min) { s -= 2; ctx.font = f(weight, s); } return s; }
function ellipsize(ctx, text, maxW) { if (ctx.measureText(text).width <= maxW) return text; let t = text; while (t.length > 1 && ctx.measureText(t + '…').width > maxW) t = t.slice(0, -1); return t + '…'; }

const HEADLINES = {
    week:  s => s.visits >= 5 ? 'Beast mode week' : s.visits >= 3 ? 'Showing up, every week' : 'Building the habit',
    month: s => s.visits >= 16 ? 'Unstoppable month' : s.visits >= 10 ? 'Consistency pays off' : 'One visit at a time',
    year:  s => s.visits >= 150 ? 'A year of showing up' : s.visits >= 80 ? 'Committed all year' : 'My year in the gym',
};

/**
 * @param {HTMLCanvasElement} canvas
 * @param {object} o { format, theme, accent, stats, gym:{name,address,phone,website,logo:Image|null}, member:{name,since,photo:Image|null,initials}, rank?:string }
 */
export function drawAttendanceCard(canvas, o) {
    const { width: W, height: H } = FORMATS[o.format];
    const story = o.format === 'story';
    canvas.width = W; canvas.height = H;
    const ctx = canvas.getContext('2d');
    const t = THEMES[o.theme || 'dark']; const A = o.accent || '#ef4444';
    const s = o.stats; const P = 80; // side padding

    // background + accent glow
    const g = ctx.createLinearGradient(0, 0, 0, H); g.addColorStop(0, t.bg1); g.addColorStop(1, t.bg2);
    ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    const rg = ctx.createRadialGradient(W * 0.9, H * 0.08, 10, W * 0.9, H * 0.08, W * 0.9);
    rg.addColorStop(0, hexA(A, o.theme === 'light' ? 0.16 : 0.32)); rg.addColorStop(1, hexA(A, 0));
    ctx.fillStyle = rg; ctx.fillRect(0, 0, W, H);

    // ── header: gym brand
    let y = story ? 120 : 80;
    const logo = 112;
    rr(ctx, P, y, logo, logo, 28); ctx.fillStyle = o.theme === 'light' ? '#fff' : '#ffffff'; ctx.fill();
    if (o.gym.logo) {
        ctx.save(); rr(ctx, P, y, logo, logo, 28); ctx.clip();
        const im = o.gym.logo, sc = Math.min((logo - 16) / im.width, (logo - 16) / im.height);
        ctx.drawImage(im, P + (logo - im.width * sc) / 2, y + (logo - im.height * sc) / 2, im.width * sc, im.height * sc);
        ctx.restore();
    } else {
        ctx.fillStyle = A; ctx.font = f(900, 48); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText((o.gym.name || 'G').slice(0, 2).toUpperCase(), P + logo / 2, y + logo / 2 + 2); ctx.textAlign = 'left';
    }
    ctx.textBaseline = 'alphabetic'; ctx.fillStyle = t.text;
    const nameMax = W - P * 2 - logo - 32 - (story ? 0 : 330);
    fitText(ctx, o.gym.name, nameMax, 800, 46);
    ctx.fillText(ellipsize(ctx, o.gym.name, nameMax), P + logo + 32, y + 56);
    ctx.fillStyle = t.muted; ctx.font = f(600, 26);
    ctx.fillText('MEMBER PROGRESS', P + logo + 32, y + 96);

    // ── period + headline
    y += logo + (story ? 130 : 70);
    ctx.fillStyle = A; ctx.font = f(800, 30);
    const kicker = { week: 'THIS WEEK', month: 'THIS MONTH', year: 'THIS YEAR' }[s.period] + '  ·  ' + s.label.toUpperCase();
    ctx.fillText(kicker, P, y);
    y += story ? 230 : 170;
    ctx.fillStyle = t.text; ctx.font = f(900, story ? 260 : 190);
    const big = String(s.visits); ctx.fillText(big, P - 8, y);
    const bw = ctx.measureText(big).width;
    ctx.font = f(800, story ? 56 : 48); ctx.fillText(s.visits === 1 ? 'gym visit' : 'gym visits', P + bw + 24, y - (story ? 30 : 24));
    if (story) {
        y += 90; ctx.font = f(700, 50); ctx.fillStyle = t.text;
        ctx.fillText(HEADLINES[s.period](s), P, y);
    }

    const topEnd = y;
    // ── bottom-up: band, member row, rank, chips
    const bandH = story ? 300 : 232;
    const by = H - bandH;
    const av = story ? 96 : 80;
    const my = story ? by - 70 - av : 80 + (112 - av) / 2;
    const ch = story ? 150 : 126;
    const chipsBase = story ? my - 60 : by - 44;
    let cy = chipsBase - ch;
    let rankY = null;
    if (o.rank && story) { rankY = chipsBase - 68; cy = rankY - 24 - ch; }

    // ── visual fills what is left between the headline and the chips
    const vTop = topEnd + (story ? 70 : 44), vBottom = cy - (story ? 70 : 44);
    drawVisual(ctx, o, t, A, P, vTop, W - P * 2, vBottom - vTop, story);

    // ── stat chips
    const chips = [];
    if (s.period === 'week') { chips.push(['Week streak', `${s.weekStreak} wk`]); chips.push(['This week', `${s.visits}/7 days`]); }
    if (s.period === 'month') { chips.push(['Per week', `${s.perWeek}`]); chips.push(['Week streak', `${s.weekStreak} wk`]); chips.push(['Active weeks', `${s.activeWeeks}/${s.totalWeeks}`]); }
    if (s.period === 'year') { chips.push(['Active weeks', `${s.activeWeeks}/${s.totalWeeks}`]); chips.push(['Best month', `${s.bestMonth.name.slice(0, 3)} · ${s.bestMonth.visits}`]); chips.push(['Per week', `${s.perWeek}`]); }
    const cw = (W - P * 2 - (chips.length - 1) * 20) / chips.length;
    chips.forEach(([lab, val], i) => {
        const x = P + i * (cw + 20);
        rr(ctx, x, cy, cw, ch, 28); ctx.fillStyle = t.panel; ctx.fill(); ctx.strokeStyle = t.panelBorder; ctx.lineWidth = 2; ctx.stroke();
        ctx.fillStyle = t.muted; ctx.font = f(700, 24); ctx.fillText(lab.toUpperCase(), x + 28, cy + 48);
        ctx.fillStyle = t.text; fitText(ctx, val, cw - 56, 900, story ? 54 : 46); ctx.fillText(val, x + 28, cy + ch - 32);
    });

    if (rankY !== null) {
        ctx.font = f(800, 30); const rw = ctx.measureText(o.rank).width + 96;
        rr(ctx, P, rankY, rw, 68, 34); ctx.fillStyle = hexA(A, 0.16); ctx.fill();
        ctx.fillStyle = A; ctx.beginPath(); ctx.arc(P + 40, rankY + 34, 9, 0, Math.PI * 2); ctx.fill();
        ctx.fillText(o.rank, P + 64, rankY + 45);
    }

    // ── footer: member + gym promo band
    const ax = story ? P : W - P - av;
    ctx.save(); ctx.beginPath(); ctx.arc(ax + av / 2, my + av / 2, av / 2, 0, Math.PI * 2); ctx.closePath();
    if (o.member.photo) { ctx.clip(); ctx.drawImage(o.member.photo, ax, my, av, av); }
    else { ctx.fillStyle = A; ctx.fill(); ctx.fillStyle = '#fff'; ctx.font = f(800, av * 0.38); ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(o.member.initials || '', ax + av / 2, my + av / 2 + 2); }
    ctx.restore(); ctx.textAlign = 'left'; ctx.textBaseline = 'alphabetic';
    ctx.fillStyle = t.text; ctx.font = f(800, story ? 40 : 36); const tx = story ? P + av + 28 : ax - 24; ctx.textAlign = story ? 'left' : 'right';
    ctx.fillText(ellipsize(ctx, o.member.name, story ? W - P * 2 - av - 30 : 300), tx, my + av / 2 - 2);
    ctx.fillStyle = t.muted; ctx.font = f(600, story ? 28 : 26); ctx.fillText(o.member.since ? `Member since ${o.member.since}` : 'Proud member', tx, my + av / 2 + 36); ctx.textAlign = 'left';

    ctx.fillStyle = A; ctx.fillRect(0, by, W, bandH);
    ctx.fillStyle = '#ffffff';
    ctx.font = f(600, 26); ctx.globalAlpha = 0.85; ctx.fillText('TRAIN WITH ME AT', P, by + (story ? 72 : 60)); ctx.globalAlpha = 1;
    fitText(ctx, o.gym.name, W - P * 2, 900, story ? 60 : 52); ctx.fillText(ellipsize(ctx, o.gym.name, W - P * 2), P, by + (story ? 138 : 118));
    ctx.font = f(600, story ? 30 : 27); let ly = by + (story ? 196 : 166);
    const lines = [o.gym.address, [o.gym.phone, o.gym.website].filter(Boolean).join('   ·   ')].filter(Boolean);
    for (const line of lines) { ctx.fillText(ellipsize(ctx, line, W - P * 2), P, ly); ly += story ? 46 : 40; }
    return canvas;
}

function drawVisual(ctx, o, t, A, x, y, w, maxH, story) {
    const s = o.stats;
    if (s.period === 'week') {
        const n = 7, gap = 18;
        const size = (w - gap * (n - 1)) / n; const h = Math.min(size + 56, maxH);
        const top = y + (maxH - h) / 2;
        s.days.forEach((d, i) => {
            const cx = x + i * (size + gap);
            rr(ctx, cx, top, size, h, 30); ctx.fillStyle = d.attended ? A : t.cellOff; ctx.fill();
            ctx.fillStyle = d.attended ? '#fff' : t.muted; ctx.font = f(800, 30); ctx.textAlign = 'center';
            ctx.fillText(DAY_LETTERS[i], cx + size / 2, top + 52);
            const mid = top + h / 2 + 22;
            if (d.attended) {
                ctx.strokeStyle = '#fff'; ctx.lineWidth = 9; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.beginPath();
                const m = cx + size / 2; ctx.moveTo(m - 20, mid); ctx.lineTo(m - 5, mid + 15); ctx.lineTo(m + 22, mid - 14); ctx.stroke();
            } else { ctx.fillStyle = d.future ? t.faint : t.muted; ctx.font = f(700, 34); ctx.fillText(String(d.day), cx + size / 2, mid + 14); }
            ctx.textAlign = 'left';
        });
        return;
    }
    if (s.period === 'month') {
        const lead = s.days[0].dow, rows = Math.ceil((lead + s.days.length) / 7);
        const gap = 14, headH = 46;
        const size = Math.min((w - gap * 6) / 7, (maxH - headH - gap * (rows - 1)) / rows);
        const gw = size * 7 + gap * 6, gh = headH + rows * size + (rows - 1) * gap;
        const ox = x, oy = y + (maxH - gh) / 2;
        ctx.font = f(800, 24); ctx.textAlign = 'center'; ctx.fillStyle = t.muted;
        DAY_LETTERS.forEach((l, i) => ctx.fillText(l, ox + i * (size + gap) + size / 2, oy + 24));
        s.days.forEach((d, i) => {
            const c = (lead + i) % 7, r = Math.floor((lead + i) / 7);
            const cx = ox + c * (size + gap), cy = oy + headH + r * (size + gap);
            rr(ctx, cx, cy, size, size, size * 0.28); ctx.fillStyle = d.attended ? A : t.cellOff; ctx.fill();
            ctx.fillStyle = d.attended ? '#fff' : (d.future ? t.faint : t.muted); ctx.font = f(700, size * 0.36);
            ctx.fillText(String(d.day), cx + size / 2, cy + size / 2 + size * 0.13);
        });
        ctx.textAlign = 'left';
        if (gw < w) { /* left aligned; keeps edge with text */ }
        return;
    }
    // year: GitHub-style heatmap (7 rows × week columns) + monthly bars
    const lead = s.days[0].dow, cols = Math.ceil((lead + s.days.length) / 7);
    const gap = 5, size = (w - gap * (cols - 1)) / cols, labH = 36;
    const heatH = labH + 7 * size + 6 * gap;
    const barGap = 40, barLab = 32;
    const bh = Math.min(story ? 260 : 150, maxH - heatH - barGap - barLab);
    const showBars = bh >= 60;
    const total = heatH + (showBars ? barGap + bh + barLab : 0);
    const oy = y + Math.max(0, (maxH - total) / 2);
    ctx.font = f(700, 22);
    const per = Array(12).fill(0);
    s.days.forEach((d, i) => {
        if (d.attended) per[d.month]++;
        const c = Math.floor((lead + i) / 7), r = (lead + i) % 7;
        const cx = x + c * (size + gap), cy = oy + labH + r * (size + gap);
        if (d.day === 1) { ctx.fillStyle = t.muted; ctx.fillText(MONTHS[d.month].slice(0, 3), x + Math.ceil((lead + i) / 7) * (size + gap), oy + 22); }
        rr(ctx, cx, cy, size, size, 4); ctx.fillStyle = d.attended ? A : (d.future ? t.faint : t.cellOff); ctx.fill();
    });
    if (!showBars) return;
    const by = oy + heatH + barGap, bw = (w - 11 * 14) / 12, mx = Math.max(1, ...per);
    per.forEach((v, i) => {
        const bx = x + i * (bw + 14), hh = Math.max(6, (v / mx) * bh);
        rr(ctx, bx, by + bh - hh, bw, hh, 8); ctx.fillStyle = v === mx ? A : hexA(A, 0.45); ctx.fill();
        ctx.fillStyle = t.muted; ctx.font = f(700, 22); ctx.textAlign = 'center'; ctx.fillText(MONTHS[i][0], bx + bw / 2, by + bh + barLab); ctx.textAlign = 'left';
        if (v) { ctx.fillStyle = t.text; ctx.font = f(800, 22); ctx.textAlign = 'center'; ctx.fillText(String(v), bx + bw / 2, by + bh - hh - 10); ctx.textAlign = 'left'; }
    });
}
