// v2 admin app at /v2/admin. New screens set meta.screen; everything else is the
// current app's page at the same path, so no flow is lost.
import { BadgeDollarSign, BarChart3, Boxes, Home, Settings, Sparkles, Users, UsersRound, WalletCards } from 'lucide-vue-next';
import { bootV2App } from '../common/boot';
import { assistantRoutes, legacyRoutes, without } from '../common/legacyPages';

const HomePage = () => import('./pages/AdminHomePage.vue');
const PayrollPage = () => import('./pages/AdminPayrollPage.vue');
const AppAccessPage = () => import('./pages/AdminAppAccessPage.vue');
const PeoplePage = () => import('./pages/PeoplePage.vue');
const ReportsPage = () => import('./pages/ReportsPage.vue');
const SettingsPage = () => import('./pages/SettingsPage.vue');
const MembersPage = () => import('../common/pages/MembersPage.vue');
const MemberPage = () => import('../common/pages/MemberProfilePage.vue');
const MoneyPage = () => import('../common/pages/MoneyPage.vue');

bootV2App({
    key: 'admin',
    name: 'Admin',
    routes: [
        { path: '/', component: HomePage, meta: { title: 'Home', screen: true } },
        { path: '/members', component: MembersPage, props: { layout: 'table' }, meta: { title: 'Members', screen: true } },
        { path: '/members/:id(\\d+)', name: 'members.view', component: MemberPage, meta: { title: 'Member', screen: true } },
        { path: '/money', component: MoneyPage, props: { showAccounts: true }, meta: { title: 'Money', screen: true } },
        { path: '/people', component: PeoplePage, meta: { title: 'People', screen: true } },
        { path: '/payroll', component: PayrollPage, meta: { title: 'Payroll', screen: true } },
        { path: '/app-access', component: AppAccessPage, meta: { title: 'App access', screen: true } },
        { path: '/insights', component: ReportsPage, meta: { title: 'Reports', screen: true } },
        { path: '/settings-home', component: SettingsPage, meta: { title: 'Settings', screen: true } },
        ...assistantRoutes(),
        ...without(legacyRoutes.members(), ['/members', '/members/:id']),
        ...legacyRoutes.employees(),
        ...legacyRoutes.money(),
        ...legacyRoutes.payments(),
        ...legacyRoutes.expenses(),
        ...legacyRoutes.sales(),
        ...legacyRoutes.products(),
        ...legacyRoutes.stock(),
        ...legacyRoutes.reports(),
        ...legacyRoutes.settings(),
    ],
    nav: (ctx) => {
        const p = ctx.permissions || {};
        const hasSettings = p.settings || p.users || p.roles || p.accountsManage || p.paymentPlansManage
            || p.paymentMethodsManage || p.notifications || p.events || p.vouchersManage || p.formsManage || p.campaigns;
        return [
            { label: 'Home', to: '/', icon: Home, section: 'Overview' },
            p.dashboard && { label: 'Assistant', to: '/chatbot', icon: Sparkles, section: 'Overview', desktopOnly: true },
            (p.members || p.membersList) && { label: 'Members', to: '/members', icon: UsersRound, section: 'Gym', match: ['/members', '/wallet-topups'] },
            (p.payments || p.paymentsManage || p.expenses || p.accounts) && { label: 'Money', to: '/money', icon: WalletCards, section: 'Gym', match: ['/money', '/accounting', '/sales', '/settings/accounts', '/settings/vouchers'] },
            (p.inventoryProducts || p.inventoryStock) && { label: 'Inventory', to: p.inventoryProducts ? '/inventory' : '/inventory/stock', icon: Boxes, section: 'Gym', match: ['/inventory'] },
            (p.employeesManage || p.employeePaySheetsManage) && { label: 'People', to: '/people', icon: Users, section: 'Team', match: ['/people', '/employees', '/payroll'] },
            p.employeePaySheetsManage && { label: 'Payroll', to: '/payroll', icon: BadgeDollarSign, section: 'Team', desktopOnly: true },
            (p.reports || p.stats || p.activity) && { label: 'Reports', to: '/insights', icon: BarChart3, section: 'Business', match: ['/insights', '/reports', '/stats', '/activity'] },
            hasSettings && { label: 'Settings', to: '/settings-home', icon: Settings, section: 'Business', match: ['/settings-home', '/settings', '/users', '/roles', '/app-access'] },
        ].filter(Boolean);
    },
});
