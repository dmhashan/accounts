import { createApp, reactive } from 'vue';
import { createRouter, createWebHistory, loadRouteLocation } from 'vue-router';
import { apiRequest } from '../../spa/composables/useApiClient';
import { initializeTheme } from '../../spa/composables/useTheme';
import { routeLoader } from '../../spa/routeLoader';
import RoleAppShell from './RoleAppShell.vue';
import ClassicRedirect from './ClassicRedirect.vue';
import { DRAWER_ROUTES } from './legacyPages';

function parseContext(value) {
    try {
        return value ? JSON.parse(value) : {};
    } catch {
        return {};
    }
}

/**
 * The page shown under a form drawer opened directly (link or refresh): the
 * nearest parent path that is a real page, e.g. /accounting/expenses/new -> /accounting/expenses.
 */
export function drawerParentPath(router, route) {
    const segments = route.path.split('/').filter(Boolean);
    while (segments.length > 1) {
        segments.pop();
        const candidate = '/' + segments.join('/');
        const resolved = router.resolve(candidate);
        const record = resolved.matched[resolved.matched.length - 1];
        if (record?.components?.default && !record.meta?.drawer && !record.meta?.classic && !/\/:[^/]+$/.test(record.path)) {
            return candidate;
        }
    }
    return '/';
}

/**
 * Starts one role app (/staff, /admin or /coach).
 *
 * @param {object} options
 * @param {string} options.key        staff | admin | coach
 * @param {string} options.name       shown in the switcher and title
 * @param {Array}  options.routes     vue-router records; new screens set meta.screen = true
 * @param {(ctx: object) => Array} options.nav  menu items: { label, to, icon, match? }
 * @param {(ctx: object, router: object) => Array} [options.quickActions] items for the floating action button
 */
export function bootRoleApp({ key, name, routes, nav, quickActions = () => [] }) {
    const root = document.getElementById('role-app-root');
    if (!root) return;

    const initialContext = parseContext(root.dataset.context);

    routes.forEach((record) => {
        const size = DRAWER_ROUTES[record.path];
        if (size) record.meta = { ...record.meta, drawer: { size } };
    });

    // Anything this app does not have opens in the current app at the same path.
    routes.push({ path: '/:pathMatch(.*)*', component: ClassicRedirect, meta: { classic: true, title: 'Opening' } });

    const router = createRouter({
        history: createWebHistory(`/${key}/`),
        routes,
        scrollBehavior: () => ({ top: 0 }),
    });

    router.beforeEach((to, from) => {
        if (to.path !== from.path) routeLoader.loading = true;
    });
    router.beforeResolve(async (to) => {
        if (to.meta?.drawer) {
            try {
                await loadRouteLocation(router.resolve(drawerParentPath(router, to)));
            } catch {
                // The drawer still opens over the app's home page.
            }
        }
    });
    router.afterEach((to) => {
        routeLoader.loading = false;
        const title = to.meta?.title ? `${to.meta.title} · ` : '';
        document.title = `${title}${name} - ${initialContext.tenant?.name ?? ''}`;
    });

    apiRequest('/api/app/context')
        .then((apiContext) => ({ ...initialContext, ...apiContext }))
        .catch(() => initialContext)
        .then((context) => {
            initializeTheme(context);
            // The theme helper sets the tenant colour; the role app keeps its own accent.
            document.documentElement.dataset.roleApp = key;

            const app = createApp(RoleAppShell);
            app.provide('appContext', context);
            app.provide('roleApp', reactive({
                key,
                name,
                nav: nav(context),
                quickActions: quickActions(context, router),
                drawerParentPath: (route) => drawerParentPath(router, route),
            }));
            app.use(router);
            app.mount(root);
        });
}
