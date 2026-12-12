import { describe, expect, it } from 'vitest';
import { expiryLabel, expiryTone, plural } from '../../v2/common/format';
import { filtersFor, MEMBER_FILTERS } from '../../v2/common/members';
import { only, without } from '../../v2/common/legacyPages';

describe('v2 format helpers', () => {
    it('words days left on a membership', () => {
        expect(expiryLabel(null)).toBe('No plan yet');
        expect(expiryLabel(-1)).toBe('Ended 1 day ago');
        expect(expiryLabel(-3)).toBe('Ended 3 days ago');
        expect(expiryLabel(0)).toBe('Ends today');
        expect(expiryLabel(5)).toBe('5 days left');
    });

    it('picks a badge tone for days left', () => {
        expect(expiryTone(undefined)).toBe('bad');
        expect(expiryTone(-2)).toBe('bad');
        expect(expiryTone(3)).toBe('warn');
        expect(expiryTone(30)).toBe('ok');
    });

    it('pluralises', () => {
        expect(plural(1, 'member')).toBe('1 member');
        expect(plural(2, 'member')).toBe('2 members');
    });
});

describe('v2 member filters', () => {
    it('hides the temporary filter without its permission', () => {
        expect(filtersFor({}).some((filter) => filter.key === 'temp')).toBe(false);
        expect(filtersFor({ membersTemp: true }).some((filter) => filter.key === 'temp')).toBe(true);
    });

    it('only uses query parameters the members endpoint takes', () => {
        const allowed = ['active', 'expiry_days_operator', 'expiry_days', 'outstanding', 'attendance_preset', 'is_temp'];
        MEMBER_FILTERS.forEach((filter) => {
            Object.keys(filter.params).forEach((key) => expect(allowed).toContain(key));
        });
    });
});

describe('v2 legacy route helpers', () => {
    const routes = [{ path: '/members' }, { path: '/members/new' }, { path: '/members/:id' }];

    it('drops replaced routes', () => {
        expect(without(routes, ['/members', '/members/:id']).map((r) => r.path)).toEqual(['/members/new']);
    });

    it('keeps listed routes', () => {
        expect(only(routes, ['/members/new']).map((r) => r.path)).toEqual(['/members/new']);
    });
});
