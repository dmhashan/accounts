import { describe, it, expect } from 'vitest';
import { membershipEndDate, parseMoney, planTitle } from '../../spa/components/PublicProfileApp/portalFormat.js';

describe('planTitle', () => {
    it('keeps a real title', () => {
        expect(planTitle({ title: 'Upper Lower Split' })).toBe('Upper Lower Split');
    });
    it('replaces camera file names with a readable title', () => {
        expect(planTitle({ title: 'IMG_20260907_182140.jpg', type: 'file', effective_date: '2026-09-09' })).toBe('Coach plan · Sep 9');
        expect(planTitle({ title: 'diet.pdf', type: 'file', file_name: 'diet.pdf' })).toBe('Coach plan (PDF)');
    });
});

describe('parseMoney', () => {
    it('reads formatted amounts with thousands separators', () => {
        expect(parseMoney('4,890.00')).toBe(4890);
        expect(parseMoney(null)).toBe(0);
    });
});

describe('membershipEndDate', () => {
    it('returns the latest membership end date', () => {
        expect(membershipEndDate([
            { type: 'membership', end_date: '2026-11-30' },
            { type: 'membership', end_date: '2026-12-31' },
            { type: 'other', end_date: '2027-05-01' },
        ])).toBe('2026-12-31');
        expect(membershipEndDate([])).toBeNull();
    });
});
