import { ClipboardList, Home, Package, Receipt, ShoppingCart, Users, Wallet, WalletCards, UserRoundPlus } from 'lucide-vue-next';
import { bootRoleApp } from '../shared/boot';
import { legacyRoutes } from '../shared/legacyPages';

const TodayPage = () => import('./pages/StaffTodayPage.vue');

bootRoleApp({
    key: 'staff',
    name: 'Staff',
    routes: [
        { path: '/', component: TodayPage, meta: { title: 'Today', screen: true } },
        ...legacyRoutes.members(),
        ...legacyRoutes.payments(),
        ...legacyRoutes.expenses(),
        ...legacyRoutes.sales(),
        ...legacyRoutes.stock(),
    ],
    nav: (ctx) => {
        const p = ctx.permissions || {};
        return [
            { label: 'Today', to: '/', icon: Home },
            p.members && { label: 'Members', to: '/members', icon: Users, match: ['/members', '/wallet-topups'] },
            (p.salesCreate || p.sales) && { label: 'Sell', to: p.salesCreate ? '/sales/new' : '/sales', icon: ShoppingCart, match: ['/sales'] },
            p.paymentsManage && { label: 'Payments', to: '/accounting/payments', icon: Wallet, match: ['/accounting/payments'] },
            p.expenses && { label: 'Expenses', to: '/accounting/expenses', icon: Receipt, match: ['/accounting/expenses'] },
            (p.inventoryStock || p.inventoryDisplay) && {
                label: 'Stock',
                to: p.inventoryStock ? '/inventory/stock' : '/inventory/display',
                icon: Package,
                match: ['/inventory'],
            },
        ].filter(Boolean);
    },
    quickActions: (ctx, router) => {
        const p = ctx.permissions || {};
        return [
            p.paymentsManage && { id: 'pay', label: 'Membership Payment', icon: WalletCards, color: 'blue', handler: () => router.push('/accounting/payments/membership') },
            p.membersCreate && { id: 'member', label: 'Add Member', icon: UserRoundPlus, color: 'green', handler: () => router.push('/members/new') },
            p.salesCreate && { id: 'sell', label: 'New Sale', icon: ShoppingCart, color: 'orange', handler: () => router.push('/sales/new') },
            p.expenses && { id: 'expense', label: 'Add Expense', icon: Receipt, color: 'red', handler: () => router.push('/accounting/expenses/new') },
            p.inventoryStock && { id: 'stock', label: 'Add Stock', icon: ClipboardList, color: 'purple', handler: () => router.push('/inventory/stock/new') },
        ].filter(Boolean);
    },
});
