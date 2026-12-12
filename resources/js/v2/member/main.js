// v2 member app. The member app needs no change, so this is a copy of
// resources/js/public-profile.js that serves the same screens at /v2/member.
import { createApp } from 'vue';
import PublicProfileApp from '../../spa/pages/PublicProfilePage.vue';
import router from './router.js';

const el = document.getElementById('public-profile-app');
if (el) {
    createApp(PublicProfileApp).use(router).mount(el);
}
