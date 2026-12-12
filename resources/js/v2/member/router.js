// v2 copy of the member app router (resources/js/spa/router/publicProfile.js).
// Same screens, unchanged; only the base path is /v2/member.
import { createRouter, createWebHistory } from 'vue-router';

import HomeView             from '../../spa/components/PublicProfileApp/HomeView.vue';
import WorkoutView          from '../../spa/components/PublicProfileApp/WorkoutView.vue';
import ProgressView         from '../../spa/components/PublicProfileApp/ProgressView.vue';
import WalletPaymentsView   from '../../spa/components/PublicProfileApp/WalletPaymentsView.vue';
import ProfileView          from '../../spa/components/PublicProfileApp/ProfileView.vue';
import EventView            from '../../spa/components/PublicProfileApp/EventView.vue';
import NotificationsView    from '../../spa/components/PublicProfileApp/NotificationsView.vue';

const routes = [
    { path: '/',              component: HomeView },
    { path: '/workout',       component: WorkoutView },
    { path: '/progress',      component: ProgressView, meta: { tab: 'attendance' } },
    { path: '/progress/body', component: ProgressView, meta: { tab: 'body' } },
    // Old tab links (bookmarks, SMS) keep working
    { path: '/measurements',  redirect: '/progress/body' },
    { path: '/calendar',      redirect: '/progress' },
    { path: '/wallet',        component: WalletPaymentsView },
    { path: '/transactions',  redirect: '/wallet' },
    { path: '/profile',       component: ProfileView },
    { path: '/notifications', component: NotificationsView },
    { path: '/event/:slug',   component: EventView, meta: { public: true } },
    { path: '/:pathMatch(.*)*', redirect: '/' },
];

export default createRouter({
    history: createWebHistory('/v2/member'),
    routes,
});
