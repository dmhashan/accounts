import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import AppSidebar from '../../spa/layout/AppSidebar.vue';

vi.mock('vue-router', () => ({
    useRoute: () => ({ path: '/members' }),
}));

vi.mock('../../spa/composables/useAppContext', () => ({
    useAppContext: () => ({
        user: { name: 'Front Desk' },
        tenant: { name: 'Gym' },
        permissions: { dashboard: true, members: true, membersList: true, membersTemp: true },
    }),
}));

vi.mock('../../spa/composables/useTheme', () => ({
    useTheme: () => ({ isDark: false, toggleTheme: vi.fn() }),
}));

const RouterLinkStub = { props: ['to'], template: '<a :href="typeof to === \'string\' ? to : \'\'" v-bind="$attrs"><slot /></a>' };

function setViewport(compact) {
    window.matchMedia = vi.fn().mockImplementation((query) => ({
        matches: compact,
        media: query,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    }));
}

function mountSidebar() {
    return mount(AppSidebar, {
        attachTo: document.body,
        global: { stubs: { RouterLink: RouterLinkStub, MemberAvatar: true, Transition: false } },
    });
}

describe('AppSidebar compact rail', () => {
    let wrapper;

    beforeEach(() => {
        window.localStorage.clear();
    });

    afterEach(() => {
        wrapper?.unmount();
        document.body.innerHTML = '';
    });

    it('starts as an icon rail on 768–1279px screens (iPad portrait and landscape) and reaches sub-pages through a flyout', async () => {
        setViewport(true);
        wrapper = mountSidebar();

        expect(wrapper.find('aside').classes()).toContain('md:w-[5.5rem]');
        expect(wrapper.text()).not.toContain('Temp Members');

        await wrapper.get('button[aria-label="Members"]').trigger('click');
        const menu = document.body.querySelector('[role="menu"]');
        expect(menu).not.toBeNull();
        expect(menu.textContent).toContain('Temp Members');
    });

    it('expands on demand and remembers the choice', async () => {
        setViewport(true);
        wrapper = mountSidebar();

        await wrapper.get('button[aria-label="Expand sidebar"]').trigger('click');
        expect(wrapper.find('aside').classes()).toContain('md:w-[19rem]');
        expect(wrapper.text()).toContain('Temp Members');
        expect(window.localStorage.getItem('spa:sidebar-collapsed')).toBe('0');
    });

    it('stays expanded on wide screens by default', () => {
        setViewport(false);
        wrapper = mountSidebar();
        expect(wrapper.find('aside').classes()).toContain('md:w-[19rem]');
        expect(wrapper.find('button[aria-label="Collapse sidebar"]').exists()).toBe(true);
    });
});
