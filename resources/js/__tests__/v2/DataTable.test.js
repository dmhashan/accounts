import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import DataTable from '../../v2/common/components/DataTable.vue';

const push = vi.fn();
const resolve = vi.fn((to) => ({ href: `/v2/staff${to}` }));

vi.mock('vue-router', () => ({
    useRouter: () => ({ push, resolve }),
}));

const RouterLinkStub = { props: ['to'], template: '<a :href="to" v-bind="$attrs"><slot /></a>' };

const columns = [
    { key: 'name', label: 'Member' },
    { key: 'plan', label: 'Plan', hide: 'sm' },
    { key: 'phone', label: 'Phone', hide: 'md' },
    { key: 'due', label: 'Due', align: 'end' },
];

const rows = [
    { id: 1, name: 'Amaya Perera', plan: 'Gold', phone: '0771234567', due: 'Rs 4,500' },
    { id: 2, name: 'Kasun Silva', plan: '', phone: null, due: '—' },
];

function mountTable(props = {}, slots = {}) {
    return mount(DataTable, {
        props: { columns, rows, rowLink: (row) => `/members/${row.id}`, ...props },
        slots,
        global: { stubs: { RouterLink: RouterLinkStub } },
    });
}

describe('v2 DataTable', () => {
    beforeEach(() => {
        push.mockClear();
        resolve.mockClear();
    });

    it('puts a real link in the first cell of each row and a chevron at the end', () => {
        const wrapper = mountTable();
        const links = wrapper.findAll('tbody a.v2-row-link');
        expect(links).toHaveLength(2);
        expect(links[0].attributes('href')).toBe('/members/1');
        expect(wrapper.findAll('tbody td.v2-dtable-chev svg')).toHaveLength(2);
    });

    it('lets columns step aside on phones and tablets', () => {
        const wrapper = mountTable();
        const heads = wrapper.findAll('thead th');
        expect(heads[1].classes()).toContain('v2-hide-sm');
        expect(heads[2].classes()).toContain('v2-hide-md');
        expect(heads[3].classes()).toContain('num');
    });

    it('shows a dash for empty cells', () => {
        const wrapper = mountTable();
        const second = wrapper.findAll('tbody tr')[1].findAll('td');
        expect(second[1].text()).toBe('—');
        expect(second[2].text()).toBe('—');
    });

    it('opens the row from a click anywhere on it', async () => {
        const wrapper = mountTable();
        await wrapper.findAll('tbody tr')[0].findAll('td')[3].trigger('click');
        expect(push).toHaveBeenCalledWith('/members/1');
    });

    it('opens a new tab on Ctrl click or middle click', async () => {
        const open = vi.spyOn(window, 'open').mockImplementation(() => null);
        const wrapper = mountTable();
        const cell = wrapper.findAll('tbody tr')[0].findAll('td')[3];
        await cell.trigger('click', { ctrlKey: true });
        await cell.trigger('auxclick', { button: 1 });
        expect(open).toHaveBeenCalledTimes(2);
        expect(open).toHaveBeenCalledWith('/v2/staff/members/1', '_blank', 'noopener');
        expect(push).not.toHaveBeenCalled();
        open.mockRestore();
    });

    it('leaves buttons inside a row alone', async () => {
        const wrapper = mountTable({}, {
            'cell-due': '<button type="button" class="renew">Renew</button>',
        });
        await wrapper.find('button.renew').trigger('click');
        expect(push).not.toHaveBeenCalled();
    });

    it('runs rowButton for rows that open a panel on the page', async () => {
        const toggle = vi.fn();
        const wrapper = mountTable({ rowLink: null, rowButton: toggle, rowExpanded: (row) => row.id === 2 });
        const buttons = wrapper.findAll('tbody button.v2-row-link');
        expect(buttons).toHaveLength(2);
        expect(buttons[1].attributes('aria-expanded')).toBe('true');
        await wrapper.findAll('tbody tr')[0].findAll('td')[3].trigger('click');
        expect(toggle).toHaveBeenCalledWith(rows[0]);
        expect(push).not.toHaveBeenCalled();
    });

    it('shows the empty text when there are no rows', () => {
        const wrapper = mountTable({ rows: [], empty: 'No members in this list.' });
        expect(wrapper.find('td.v2-empty').text()).toBe('No members in this list.');
        expect(wrapper.find('td.v2-empty').attributes('colspan')).toBe('5');
    });
});
