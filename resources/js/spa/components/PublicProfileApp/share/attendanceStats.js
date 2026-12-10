// Attendance stats for the member portal: visits per period and week streaks.
// Weeks start on Monday. Dates are 'YYYY-MM-DD' strings (gym-local days).

export const MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
export const DAY_LETTERS = ['M','T','W','T','F','S','S'];

export function parseDate(s) { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); }
export function dateKey(d) { return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; }
export function addDays(d, n) { const x = new Date(d); x.setDate(x.getDate() + n); return x; }
export function weekStart(d) { const x = new Date(d.getFullYear(), d.getMonth(), d.getDate()); return addDays(x, -((x.getDay() + 6) % 7)); }

export function periodRange(period, anchor) {
    const a = new Date(anchor.getFullYear(), anchor.getMonth(), anchor.getDate());
    if (period === 'week')  { const s = weekStart(a); return { start: s, end: addDays(s, 6) }; }
    if (period === 'month') return { start: new Date(a.getFullYear(), a.getMonth(), 1), end: new Date(a.getFullYear(), a.getMonth() + 1, 0) };
    return { start: new Date(a.getFullYear(), 0, 1), end: new Date(a.getFullYear(), 11, 31) };
}

export function periodLabel(period, anchor) {
    const { start, end } = periodRange(period, anchor);
    if (period === 'week') {
        const sm = MONTHS[start.getMonth()].slice(0, 3), em = MONTHS[end.getMonth()].slice(0, 3);
        return `${sm} ${start.getDate()} – ${sm === em ? '' : em + ' '}${end.getDate()}, ${end.getFullYear()}`;
    }
    if (period === 'month') return `${MONTHS[start.getMonth()]} ${start.getFullYear()}`;
    return `${start.getFullYear()}`;
}

/** Week streak: consecutive weeks (ending with the period's last week, or the week before if that one is still empty) with at least one visit. */
export function weekStreak(set, upTo) {
    let ws = weekStart(upTo); let streak = 0; let first = true;
    for (;;) {
        let hit = false;
        for (let i = 0; i < 7; i++) if (set.has(dateKey(addDays(ws, i)))) { hit = true; break; }
        if (!hit) { if (first) { first = false; ws = addDays(ws, -7); continue; } break; }
        first = false; streak++; ws = addDays(ws, -7);
    }
    return streak;
}

export function computeStats(dates, period, anchor, today = new Date()) {
    const set = new Set(dates);
    const { start, end } = periodRange(period, anchor);
    const days = [];
    for (let d = new Date(start); d <= end; d = addDays(d, 1)) days.push({ date: dateKey(d), dow: (d.getDay() + 6) % 7, day: d.getDate(), month: d.getMonth(), attended: set.has(dateKey(d)), future: d > today });
    const visits = days.filter(d => d.attended).length;
    const elapsedDays = days.filter(d => !d.future).length || 1;
    // weeks touched by the period
    const weeks = new Map();
    for (const d of days) { const wk = dateKey(weekStart(parseDate(d.date))); if (!weeks.has(wk)) weeks.set(wk, 0); if (d.attended) weeks.set(wk, weeks.get(wk) + 1); }
    const activeWeeks = [...weeks.values()].filter(v => v > 0).length;
    const byMonth = Array(12).fill(0); days.forEach(d => { if (d.attended) byMonth[d.month]++; });
    const bestMonthIdx = byMonth.indexOf(Math.max(...byMonth));
    const lastDay = end < today ? end : today;
    return {
        period, start: dateKey(start), end: dateKey(end), days, visits,
        perWeek: Math.round((visits / Math.max(1, elapsedDays / 7)) * 10) / 10,
        activeWeeks, totalWeeks: weeks.size,
        weekStreak: weekStreak(set, lastDay),
        bestMonth: { name: MONTHS[bestMonthIdx], visits: byMonth[bestMonthIdx] },
        label: periodLabel(period, anchor),
    };
}


/** Move an anchor date one period back (-1) or forward (+1). */
export function shiftAnchor(period, anchor, step) {
    const a = new Date(anchor.getFullYear(), anchor.getMonth(), anchor.getDate());
    if (period === 'week') return addDays(a, 7 * step);
    if (period === 'month') return new Date(a.getFullYear(), a.getMonth() + step, 1);
    return new Date(a.getFullYear() + step, 0, 1);
}

/** Today's date in the browser's local time zone, as YYYY-MM-DD. */
export function todayKey(now = new Date()) {
    return dateKey(now);
}
