import { inject } from 'vue';
import { useRouter } from 'vue-router';

export const FORM_DRAWER_KEY = Symbol('formDrawer');

/**
 * Lets a form page know whether it is shown inside the route drawer.
 *
 * `finish(path)` is what a form calls after a successful save: inside a drawer it
 * closes the drawer and returns to the page underneath (which reloads its data);
 * as a full page it navigates to `path` as before.
 */
export function useFormDrawer() {
    const drawer = inject(FORM_DRAWER_KEY, null);
    const router = useRouter();

    return {
        inDrawer: Boolean(drawer),
        close: () => drawer?.close(),
        /** Cancel button: close the drawer (asking first if edited), or go to `path`. */
        cancel(path) {
            if (drawer) {
                drawer.close();
                return;
            }
            if (path) router.push(path);
        },
        finish(path) {
            if (drawer) {
                drawer.close({ saved: true });
                return;
            }
            if (path) router.push(path);
        },
    };
}
