// v2 front desk app at /v2/staff. New screens set meta.screen; everything else
// is the current app's page at the same path, so no flow is lost.
import { House, LayoutGrid, PackagePlus, Receipt, Search, ShoppingCart, UserRoundPlus, Users, WalletCards } from 'lucide-vue-next';
import { bootV2App } from '../common/boot';
import { legacyRoutes, only, without } from '../common/legacyPages';

const TodayPage = () => import('./pages/TodayPage.vue');
const MorePage = () => import('./pages/MorePage.vue');
const MembersPage = () => import('../common/pages/MembersPage.vue');
const MemberPage = () => import('../common/pages/MemberProfilePage.vue');
const MoneyPage = () => import('../common/pages/MoneyPage.vue');

const FRONT_DESK_TABS = ['overview', 'payments', 'attendance', 'wallet', 'biometric'];

bootV2App({
    key: 'staff',
    name: 'Front desk',
    routes: [
        { path: '/', component: TodayPage, meta: { title: 'Today', screen: true } },
        { path: '/members', component: MembersPage, props: { layout: 'list' }, meta: { title: 'Members', screen: true } },
        { path: '/members/:id(\\d+)', name: 'members.view', component: MemberPage, props: { tabs: FRONT_DESK_TABS }, meta: { title: 'Member', screen: true } },
        { path: '/money', component: MoneyPage, meta: { title: 'Money', screen: true } },
        { path: '/more', component: MorePage, meta: { title: 'More', screen: true } },
        ...without(legacyRoutes.members(), ['/members', '/members/:id']),
        ...legacyRoutes.payments(),
        ...legacyRoutes.expenses(),
        ...legacyRoutes.sales(),
        ...legacyRoutes.stock(),
        ...only(legacyRoutes.products(), ['/inventory', '/inventory/audit', '/inventory/products/:id']),
        ...only(legacyRoutes.reports(), ['/reports/daily-summary', '/reports/daily-summary/history']),
    ],
    nav: (ctx) => {
        const p = ctx.permissions || {};
        return [
            // Tab order from the v2 design: Today, Members, Sell, Money, More.
            { label: 'Today', to: '/', icon: House },
            (p.members || p.membersList) && { label: 'Members', to: '/members', icon: Users, match: ['/members', '/wallet-topups'] },
            // On phones Sell sits in the + button of the tab bar.
            (p.sales || p.salesCreate) && { label: 'Sell', to: '/sales/new', icon: ShoppingCart, match: ['/sales'], desktopOnly: true },
            (p.payments || p.paymentsManage || p.expenses) && { label: 'Money', to: '/money', icon: WalletCards, match: ['/money', '/accounting'] },
            { label: 'More', to: '/more', icon: LayoutGrid, match: ['/more', '/inventory', '/reports'] },
        ].filter(Boolean);
    },
    quickActions: (ctx, router) => {
        const p = ctx.permissions || {};
        return [
            // Design order: New member, Payment, Sell, Expense, then the rest.
            p.membersCreate && { id: 'member', label: 'New member', icon: UserRoundPlus, tone: 'ok', handler: () => router.push('/members/new') },
            p.paymentsManage && { id: 'payment', label: 'Payment', icon: WalletCards, tone: 'ac', handler: () => router.push('/accounting/payments/membership') },
            p.salesCreate && { id: 'sale', label: 'Sell', icon: ShoppingCart, tone: 'ac', handler: () => router.push('/sales/new') },
            p.expenses && { id: 'expense', label: 'Expense', icon: Receipt, tone: 'warn', handler: () => router.push('/accounting/expenses/new') },
            p.inventoryStock && { id: 'stock', label: 'Add stock', icon: PackagePlus, tone: 'new', handler: () => router.push('/inventory/stock/new') },
            (p.members || p.membersList) && { id: 'find', label: 'Find member', icon: Search, handler: () => router.push({ path: '/members', query: { focus: 'search', open: Date.now() } }) },
        ].filter(Boolean);
    },
    quickExtras: { doors: true, calculator: true },
});
