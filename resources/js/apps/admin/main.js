import { BadgeDollarSign, BarChart3, Boxes, Home, Settings, Users, WalletCards } from 'lucide-vue-next';
import { bootRoleApp } from '../shared/boot';
import { legacyRoutes } from '../shared/legacyPages';

const HomePage = () => import('./pages/AdminHomePage.vue');
const PayrollPage = () => import('./pages/AdminPayrollPage.vue');
const AppAccessPage = () => import('./pages/AdminAppAccessPage.vue');

bootRoleApp({
    key: 'admin',
    name: 'Admin',
    routes: [
        { path: '/', component: HomePage, meta: { title: 'Dashboard', screen: true } },
        { path: '/payroll', component: PayrollPage, meta: { title: 'Payroll', screen: true } },
        { path: '/app-access', component: AppAccessPage, meta: { title: 'App access', screen: true } },
        ...legacyRoutes.employees(),
        ...legacyRoutes.money(),
        ...legacyRoutes.payments(),
        ...legacyRoutes.expenses(),
        ...legacyRoutes.products(),
        ...legacyRoutes.stock(),
        ...legacyRoutes.reports(),
        ...legacyRoutes.settings(),
        ...legacyRoutes.members(),
        ...legacyRoutes.sales(),
    ],
    nav: (ctx) => {
        const p = ctx.permissions || {};
        return [
            { label: 'Dashboard', to: '/', icon: Home },
            p.employeesManage && { label: 'People', to: '/employees', icon: Users, match: ['/employees'] },
            p.employeePaySheetsManage && { label: 'Payroll', to: '/payroll', icon: BadgeDollarSign, match: ['/payroll'] },
            p.accounts && { label: 'Money', to: '/accounting/transactions', icon: WalletCards, match: ['/accounting', '/settings/accounts'] },
            p.inventoryProducts && { label: 'Products', to: '/inventory', icon: Boxes, match: ['/inventory'] },
            p.reports && { label: 'Reports', to: '/reports', icon: BarChart3, match: ['/reports', '/stats', '/activity'] },
            (p.settings || p.users || p.roles) && { label: 'Settings', to: '/settings', icon: Settings, match: ['/settings', '/users', '/roles', '/app-access'] },
        ].filter(Boolean);
    },
});
