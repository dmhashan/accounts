import { describe, it, expect } from 'vitest';
import {
    computeStats, periodRange, periodLabel, shiftAnchor, weekStreak, dateKey,
} from '../../spa/components/PublicProfileApp/share/attendanceStats.js';

const today = new Date(2026, 11, 10, 12); // Thu Dec 10 2026

describe('periodRange', () => {
    it('starts weeks on Monday', () => {
        const { start, end } = periodRange('week', today);
        expect(dateKey(start)).toBe('2026-12-07');
        expect(dateKey(end)).toBe('2026-12-13');
    });
    it('covers whole months and years', () => {
        expect(dateKey(periodRange('month', today).end)).toBe('2026-12-31');
        expect(dateKey(periodRange('year', today).start)).toBe('2026-01-01');
    });
});

describe('computeStats', () => {
    const dates = ['2026-12-07', '2026-12-10', '2026-12-01', '2026-11-30', '2026-11-25', '2026-11-16', '2026-06-01'];

    it('counts visits in the week and marks days', () => {
        const s = computeStats(dates, 'week', today, today);
        expect(s.visits).toBe(2);
        expect(s.days.map(d => d.attended)).toEqual([true, false, false, true, false, false, false]);
        expect(s.days[4].future).toBe(true);
        expect(s.days[3].future).toBe(false);
    });

    it('counts month visits and active weeks', () => {
        const s = computeStats(dates, 'month', today, today);
        expect(s.visits).toBe(3);
        // Dec 2026 touches 5 Mon-Sun weeks; visits fall in two of them
        expect(s.totalWeeks).toBe(5);
        expect(s.activeWeeks).toBe(2);
        expect(s.label).toBe('December 2026');
    });

    it('finds the best month in a year', () => {
        const s = computeStats(dates, 'year', today, today);
        expect(s.visits).toBe(7);
        expect(s.bestMonth).toEqual({ name: 'November', visits: 3 });
    });

    it('computes a week streak of consecutive weeks with a visit', () => {
        // weeks of Dec 7, Nov 30, Nov 23, Nov 16 all have visits; Nov 9 has none
        expect(computeStats(dates, 'week', today, today).weekStreak).toBe(4);
    });
});

describe('weekStreak', () => {
    it('does not break when the current week has no visit yet', () => {
        const set = new Set(['2026-12-02', '2026-11-25']);
        expect(weekStreak(set, today)).toBe(2);
    });
    it('is zero without recent visits', () => {
        expect(weekStreak(new Set(['2026-01-01']), today)).toBe(0);
    });
});

describe('navigation helpers', () => {
    it('shifts periods', () => {
        expect(dateKey(shiftAnchor('week', today, -1))).toBe('2026-12-03');
        expect(dateKey(shiftAnchor('month', today, -1))).toBe('2026-11-01');
        expect(dateKey(shiftAnchor('year', today, -1))).toBe('2025-01-01');
    });
    it('labels periods', () => {
        expect(periodLabel('week', today)).toBe('Dec 7 – 13, 2026');
        expect(periodLabel('year', today)).toBe('2026');
    });
});
