import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const route = { params: { id: '7' }, query: {} };
const replace = vi.fn(() => Promise.resolve());

vi.mock('vue-router', () => ({
    useRoute: () => route,
    useRouter: () => ({ replace }),
}));

const member = {
    id: 7,
    name: 'Amaya Perera',
    phone_number: '0771234567',
    whatsapp_number: '0771234567',
    is_active: true,
    current_balance: 0,
};

vi.mock('../../spa/composables/useApiClient', () => ({
    apiRequest: vi.fn((url) => (url.includes('payment-info')
        ? Promise.resolve({})
        : Promise.resolve({ data: { ...member }, permissions: { edit: true } }))),
}));

vi.mock('../../spa/composables/useAppContext', () => ({
    useAppContext: () => ({ permissions: { paymentsManage: true, salesCreate: true } }),
}));

// The reused tab parts of the current app are not under test here.
const stubTab = { template: '<div />' };
for (const name of ['Payments', 'Attendance', 'Wallet', 'Sales', 'Workouts', 'BodyMeasurements', 'Documents', 'Biometric']) {
    vi.doMock(`../../spa/components/member/Member${name}Tab.vue`, () => ({ default: stubTab }));
}

const RouterLinkStub = { props: ['to'], template: '<a v-bind="$attrs"><slot /></a>' };

async function mountPage(props = {}) {
    const { default: MemberProfilePage } = await import('../../v2/common/pages/MemberProfilePage.vue');
    const wrapper = mount(MemberProfilePage, {
        props,
        global: { stubs: { RouterLink: RouterLinkStub }, provide: { v2PageHead: () => () => {} } },
    });
    await flushPromises();
    return wrapper;
}

describe('v2 member profile has no repeats', () => {
    beforeEach(() => {
        route.query = {};
    });

    it('puts every tab in the one tab row and adds no tab buttons under Overview', async () => {
        const wrapper = await mountPage();
        const tabs = wrapper.findAll('.v2-tabline button').map((b) => b.text());
        expect(tabs).toEqual(['Overview', 'Payments', 'Attendance', 'Wallet', 'Sales', 'Workouts', 'Body', 'Documents', 'Biometric']);
        const buttons = wrapper.findAll('button').map((b) => b.text());
        expect(buttons.filter((t) => t === 'Sales')).toHaveLength(1);
        expect(buttons.filter((t) => t === 'Documents')).toHaveLength(1);
    });

    it('shows Sell once, next to Renew and Edit', async () => {
        const wrapper = await mountPage();
        const sells = wrapper.findAll('a').filter((a) => a.text() === 'Sell');
        expect(sells).toHaveLength(1);
        expect(sells[0].element.parentElement.textContent).toContain('Renew');
    });

    it('shows the phone number once and hides WhatsApp when it is the same number', async () => {
        const wrapper = await mountPage();
        const labels = wrapper.findAll('.v2-kvr span').map((s) => s.text());
        expect(labels).not.toContain('Phone');
        expect(labels).not.toContain('WhatsApp');
    });

    it('keeps the front desk to its own tabs', async () => {
        const wrapper = await mountPage({ tabs: ['overview', 'payments', 'attendance', 'wallet', 'biometric'] });
        const tabs = wrapper.findAll('.v2-tabline button').map((b) => b.text());
        expect(tabs).toEqual(['Overview', 'Payments', 'Attendance', 'Wallet', 'Biometric']);
    });
});
