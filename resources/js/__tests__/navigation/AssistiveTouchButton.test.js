import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import { Calculator } from 'lucide-vue-next';

vi.mock('vue-router', () => ({
    useRoute: () => ({ fullPath: '/sales/new' }),
}));

const { default: AssistiveTouchButton } = await import('../../spa/components/AssistiveTouchButton.vue');

const actions = [{ id: 'calc', label: 'Calculator', icon: Calculator, handler: () => {} }];

function orbPosition(wrapper) {
    const style = wrapper.find('.assistive-touch').attributes('style');
    return {
        x: Number(style.match(/left:\s*(-?\d+)px/)[1]),
        y: Number(style.match(/top:\s*(-?\d+)px/)[1]),
    };
}

describe('AssistiveTouchButton placement', () => {
    let bar;

    beforeEach(() => {
        window.innerWidth = 390;
        window.innerHeight = 844;
        window.localStorage.clear();
    });

    afterEach(() => {
        bar?.remove();
        bar = null;
    });

    it('moves above a sticky checkout bar instead of covering it', async () => {
        bar = document.createElement('div');
        bar.className = 'pos-action-bar';
        bar.getBoundingClientRect = () => ({ left: 0, right: 390, top: 540, bottom: 640, width: 390, height: 100 });
        document.body.appendChild(bar);

        const wrapper = mount(AssistiveTouchButton, { props: { actions }, attachTo: document.body });
        await nextTick();
        await nextTick();

        const { y } = orbPosition(wrapper);
        expect(y + 52).toBeLessThanOrEqual(540);
        wrapper.unmount();
    });

    it('restores the edge and height the user dragged it to', async () => {
        window.localStorage.setItem('spa:assistive-touch-position', JSON.stringify({ side: 'left', yRatio: 0.25 }));

        const wrapper = mount(AssistiveTouchButton, { props: { actions }, attachTo: document.body });
        await nextTick();

        expect(orbPosition(wrapper)).toEqual({ x: 8, y: 211 });
        wrapper.unmount();
    });
});

describe('AssistiveTouchButton hidden prop', () => {
    it('hides the orb while the navigation drawer is open', async () => {
        const wrapper = mount(AssistiveTouchButton, { props: { actions, hidden: true }, attachTo: document.body });
        await nextTick();
        expect(wrapper.find('.assistive-touch').isVisible()).toBe(false);
        await wrapper.setProps({ hidden: false });
        expect(wrapper.find('.assistive-touch').isVisible()).toBe(true);
        wrapper.unmount();
    });
});
