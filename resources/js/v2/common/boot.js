import { createApp, reactive } from 'vue';
import { createRouter, createWebHistory, loadRouteLocation } from 'vue-router';
import { apiRequest } from '../../spa/composables/useApiClient';
import { initializeTheme } from '../../spa/composables/useTheme';
import { routeLoader } from '../../spa/routeLoader';
import AppShell from './AppShell.vue';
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
 * Starts one v2 role app (/v2/staff, /v2/admin or /v2/coach). Copied from
 * resources/js/apps/shared/boot.js; changed: its own root and base path, the v2
 * shell, and a quick sheet in place of the floating menu.
 *
 * @param {object} options
 * @param {string} options.key        staff | admin | coach
 * @param {string} options.name       shown in the switcher and title
 * @param {Array}  options.routes     vue-router records; new screens set meta.screen = true
 * @param {(ctx: object) => Array} options.nav  menu items: { label, to, icon, match? }
 * @param {(ctx: object, router: object) => Array} [options.quickActions] items for the quick sheet (+ button)
 * @param {object} [options.quickExtras] extra parts of the quick sheet: { doors: bool, calculator: bool }
 */
export function bootV2App({ key, name, routes, nav, quickActions = () => [], quickExtras = {} }) {
    const root = document.getElementById('v2-app-root');
    if (!root) return;

    const initialContext = parseContext(root.dataset.context);

    routes.forEach((record) => {
        const size = DRAWER_ROUTES[record.path];
        if (size) record.meta = { ...record.meta, drawer: { size } };
    });

    // Anything this app does not have opens in the current app (/#/) at the same path.
    routes.push({ path: '/:pathMatch(.*)*', component: ClassicRedirect, meta: { classic: true, title: 'Opening' } });

    const router = createRouter({
        history: createWebHistory(`/v2/${key}/`),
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

            const app = createApp(AppShell);
            app.provide('appContext', context);
            app.provide('roleApp', reactive({
                key,
                name,
                nav: nav(context),
                quickActions: quickActions(context, router),
                quickExtras,
                drawerParentPath: (route) => drawerParentPath(router, route),
            }));
            app.use(router);
            app.mount(root);
        });
}
