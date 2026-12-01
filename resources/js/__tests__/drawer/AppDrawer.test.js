import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import AppDrawer from '../../spa/components/AppDrawer.vue';

function mountDrawer() {
    return mount(AppDrawer, {
        props: { open: true },
        slots: { default: '<form><input name="amount" /></form>' },
        attachTo: document.body,
    });
}

describe('AppDrawer', () => {
    it('closes straight away when nothing was edited', async () => {
        const wrapper = mountDrawer();
        await nextTick();
        document.querySelector('.app-drawer-backdrop').click();
        expect(wrapper.emitted('close')).toHaveLength(1);
        wrapper.unmount();
    });

    it('asks before discarding edits', async () => {
        const wrapper = mountDrawer();
        await nextTick();
        const input = document.querySelector('.app-drawer-panel input');
        input.value = '2500';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        document.querySelector('.app-drawer-backdrop').click();
        await nextTick();
        expect(wrapper.emitted('close')).toBeUndefined();
        expect(document.body.textContent).toContain('Discard changes?');
        wrapper.unmount();
    });
});
