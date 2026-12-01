import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';

const apiRequest = vi.fn();
vi.mock('../../spa/composables/useApiClient', () => ({ apiRequest: (...args) => apiRequest(...args) }));

globalThis.ResizeObserver ??= class { observe() {} disconnect() {} };

const { default: Card } = await import('../../spa/components/dashboard/DashboardMembershipTrendCard.vue');

describe('DashboardMembershipTrendCard', () => {
    it('shows year totals and draws only months that have started', async () => {
        const joins = [5, 7, 3, null, null, null, null, null, null, null, null, null];
        const payments = [40, 44, 38, null, null, null, null, null, null, null, null, null];
        apiRequest.mockResolvedValue({
            year: 2026,
            months: joins.map((j, i) => ({ month: i + 1, joins: j, membership_payments: payments[i], membership_amount: payments[i] && payments[i] * 1000 })),
            totals: { joins: 15, membership_payments: 122, membership_amount: 122000 },
        });

        const wrapper = mount(Card, { attachTo: document.body });
        Object.defineProperty(wrapper.find('.trend-plot').element, 'clientWidth', { value: 600 });
        wrapper.vm.$.setupState.width = 600;
        await flushPromises();

        expect(apiRequest).toHaveBeenCalledWith(expect.stringMatching(/^\/api\/dashboard\/membership-trend\?year=\d{4}$/));
        expect(wrapper.text()).toContain('15');
        expect(wrapper.text()).toContain('122');
        expect(wrapper.text()).toContain('Best month for joins');
        // One marker per month with data; future months are left blank.
        expect(wrapper.findAll('circle.trend-dot-joins')).toHaveLength(3);
        expect(wrapper.find('path.trend-line-joins').exists()).toBe(true);
        expect(wrapper.find('path.trend-line-payments').exists()).toBe(true);
        wrapper.unmount();
    });
});
