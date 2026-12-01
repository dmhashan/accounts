import { describe, expect, it } from 'vitest';
import { ageFromBirthday } from '../../spa/utils/age';

describe('ageFromBirthday', () => {
    const today = new Date(2026, 11, 1); // 1 Dec 2026

    it('counts whole years and waits for the birthday', () => {
        expect(ageFromBirthday('1996-04-12', today)).toBe(30);
        expect(ageFromBirthday('1996-12-02', today)).toBe(29);
        expect(ageFromBirthday('1996-12-01', today)).toBe(30);
    });

    it('returns null when the birthday is not known', () => {
        expect(ageFromBirthday('', today)).toBeNull();
        expect(ageFromBirthday(null, today)).toBeNull();
        expect(ageFromBirthday('not-a-date', today)).toBeNull();
    });
});
