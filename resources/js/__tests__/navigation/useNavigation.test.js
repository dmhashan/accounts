import { describe, expect, it, vi } from 'vitest';

let permissions = {};
vi.mock('../../spa/composables/useAppContext', () => ({
    useAppContext: () => ({ permissions }),
}));

const { useNavigation } = await import('../../spa/composables/useNavigation');

function quickPaths(perms) {
    permissions = perms;
    return useNavigation().quickItems.value.map((item) => item.path);
}

describe('useNavigation quickItems (mobile bottom bar)', () => {
    it('prioritises front-desk tasks over sidebar order and skips the AI assistant', () => {
        expect(quickPaths({
            dashboard: true, members: true, membersList: true, inventory: true, inventoryProducts: true,
            sales: true, salesCreate: true, paymentsManage: true,
        })).toEqual(['/dashboard', '/members', '/sales/new', '/accounting/payments']);
    });

    it('falls back to the sales list when the user cannot create sales', () => {
        expect(quickPaths({ dashboard: true, sales: true, salesOutstanding: true })).toEqual(['/dashboard', '/sales']);
    });

    it('fills empty slots from the regular menu without duplicates', () => {
        expect(quickPaths({
            dashboard: true, inventory: true, inventoryProducts: true, reports: true, reportsStatistics: true, workout: true,
        })).toEqual(['/dashboard', '/inventory', '/reports', '/workout']);
    });
});
