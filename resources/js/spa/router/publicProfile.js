import { createRouter, createWebHistory } from 'vue-router';

import HomeView             from '../components/PublicProfileApp/HomeView.vue';
import WorkoutView          from '../components/PublicProfileApp/WorkoutView.vue';
import ProgressView         from '../components/PublicProfileApp/ProgressView.vue';
import WalletPaymentsView   from '../components/PublicProfileApp/WalletPaymentsView.vue';
import ProfileView          from '../components/PublicProfileApp/ProfileView.vue';
import EventView            from '../components/PublicProfileApp/EventView.vue';
import NotificationsView    from '../components/PublicProfileApp/NotificationsView.vue';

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
    history: createWebHistory('/member'),
    routes,
});
