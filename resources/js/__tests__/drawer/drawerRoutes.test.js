import { describe, expect, it } from 'vitest';
import router, { drawerParentPath } from '../../spa/router';

function parentOf(path) {
    return drawerParentPath(router.resolve(path));
}

describe('form drawer routes', () => {
    it('marks add/edit forms as drawers but keeps POS and builders as pages', () => {
        expect(router.resolve('/members/new').meta.drawer).toEqual({ size: 'lg' });
        expect(router.resolve('/accounting/expenses/4/edit').meta.drawer).toEqual({ size: 'md' });
        expect(router.resolve('/accounting/payments/membership').meta.drawer).toEqual({ size: 'md' });
        expect(router.resolve('/sales/new').meta.drawer).toBeUndefined();
        expect(router.resolve('/workout/programs/new').meta.drawer).toBeUndefined();
    });

    it('opens a deep-linked drawer over the nearest list page', () => {
        expect(parentOf('/members/new')).toBe('/members');
        expect(parentOf('/members/12/edit')).toBe('/members');
        expect(parentOf('/accounting/expenses/4/edit')).toBe('/accounting/expenses');
        expect(parentOf('/accounting/payments/membership')).toBe('/accounting/payments');
        expect(parentOf('/inventory/products/new')).toBe('/inventory');
    });
});
